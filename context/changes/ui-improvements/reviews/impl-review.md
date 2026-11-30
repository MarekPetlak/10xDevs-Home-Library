<!-- IMPL-REVIEW-REPORT -->
# Implementation Review: UI improvements: add/edit form and book detail layout

- **Plan**: context/changes/ui-improvements/plan.md
- **Scope**: Full plan (phases 1-4 of 4)
- **Reviewed phases**: 1, 2, 3, 4
- **Date**: 2026-11-30
- **Verdict**: APPROVED
- **Findings**: 0 critical, 1 warning, 5 observations

## Verdicts

| Dimension | Verdict |
|-----------|---------|
| Plan Adherence | PASS |
| Scope Discipline | PASS |
| Safety & Quality | WARNING |
| Architecture | PASS |
| Pattern Consistency | PASS |
| Success Criteria | PASS |

## Evidence

- Automated criteria re-run on 2026-11-30 at HEAD 8c50c2b: `lint:twig` + `lint:yaml` OK; UI-contract scan prints nothing; `phpstan` no errors; `bin/phpunit` 417 tests / 1690 assertions OK; `npm run e2e` 40 passed (behavioural + desktop + mobile visual, list/login/error baselines unchanged).
- `git diff --name-only 2202ac6^..HEAD` shows no change to base.html.twig, list/tag/login/error views, `_read_status`, controllers, entities, services, routes; app.css token block untouched.
- Manual rows 1.6-1.8, 2.6-2.8, 3.7-3.9, 4.6-4.8 were ticked only after explicit user confirmation in the session; the 14 refreshed baselines and per-baseline deltas are recorded in change.md Notes.
- Plan-drift review: every planned item MATCH; supporting classes (`.page-title-detail`, `.detail-authors`, `.section-heading`, `.reading-text`, `--app-detail-gap`, textarea min-height, `.tag-chip:hover`) are small unplanned extras. The `row` placement on the form card is an accepted adaptation (see F5).

## Findings

### F1 — Long tag names can overflow the 390 px sidebar

- **Severity**: ⚠️ WARNING
- **Impact**: 🏃 LOW — quick decision; fix is obvious and narrowly scoped
- **Dimension**: Safety & Quality
- **Location**: assets/styles/app.css:364-376 (`.tag-chip`), templates/book/show.html.twig:63
- **Detail**: Bootstrap `.badge` sets `white-space: nowrap`, so `overflow-wrap: anywhere` on `.meta-list dd` does not apply to the chip. `Tag::name` allows 40 characters (src/Entity/Tag.php:28); at 0.9rem that is about 300 px plus chip padding, wider than the sidebar card content at 390 px. Wrapped chips also have a right margin but no row gap. Not rendered with a 40-character tag.
- **Fix**: Add `white-space: normal; margin-bottom: 0.35rem;` to `.tag-chip`.
- **Decision**: FIXED — `.tag-chip` gets `white-space: normal` and `margin-bottom: 0.35rem`; verified at 390 px with a 40-character tag; 5 detail baselines refreshed (button below the meta card moves ~6 px)

### F2 — No test for "viewer has not read, someone else rated"

- **Severity**: 💡 OBSERVATION
- **Impact**: 🏃 LOW — quick decision; fix is obvious and narrowly scoped
- **Dimension**: Safety & Quality
- **Location**: tests/Controller/BookCommentsTest.php:44-58
- **Detail**: The privacy-relevant case (another user rated, the viewer did not) asserts the comment appears but not that the viewer's private status card is absent. The template guard `app.user and readBook` is correct, so this is a test gap only.
- **Fix**: Add `assertSelectorNotExists('.status-rating')` and `assertSelectorNotExists('aside .badge.text-bg-success')` to that test.
- **Decision**: FIXED — two `assertSelectorNotExists` (`.status-rating`, `aside .badge.text-bg-success`) added to the viewer-has-not-read test; BookCommentsTest green

### F3 — Rating assertion is satisfied by the hidden text alone

- **Severity**: 💡 OBSERVATION
- **Impact**: 🏃 LOW — quick decision; fix is obvious and narrowly scoped
- **Dimension**: Safety & Quality
- **Location**: tests/Controller/ReadBookControllerTest.php (read-book status card test)
- **Detail**: `assertStringContainsString('4/5', ...filter('aside .status-rating')->text())` passes via the visually-hidden span, so it would still pass if the visible value/max markup broke.
- **Fix**: Also assert that `.status-rating-value` text is "4".
- **Decision**: FIXED — added `assertSame('4', ... .status-rating-value ...)` next to the 4/5 assertion; ReadBookControllerTest green

### F4 — Status card has no accessible name; "Przeczytana" is repeated

- **Severity**: 💡 OBSERVATION
- **Impact**: 🏃 LOW — quick decision; fix is obvious and narrowly scoped
- **Dimension**: Safety & Quality
- **Location**: templates/book/show.html.twig:29-33
- **Detail**: The old `h2` carrying the read status is gone; the `<aside>` is unlabelled and the card reads "Przeczytana" (badge) then "Przeczytana: <date>" (`reading.show.read_on`), redundant for screen readers.
- **Fix**: Add an `aria-label` to the `<aside>` (for example the book title or a "Szczegóły książki" key) or restore the label "Data przeczytania" for the date line.
- **Decision**: FIXED — `<aside>` gets `aria-label` from new key `book.show.details` ("Szczegóły książki"); the repeated "Przeczytana" stays (mockup wording); lint + controller tests green

### F5 — `attr` passed to `form()` is applied to both `<form>` and the inner div

- **Severity**: 💡 OBSERVATION
- **Impact**: 🔎 MEDIUM — real tradeoff; pause to reason through it
- **Dimension**: Architecture
- **Location**: templates/book/_form_card.html.twig:14-16; templates/book/show.html.twig:88 (`form(readForm, {attr: {class: 'form-roomy'}})`)
- **Detail**: The plan assumed a `row` class on the form element; Symfony applies `attr` to the root `<form>` and to the compound widget `div#book`, so `row` was applied twice and inputs stopped 24 px short of the card edge. It was found only at the Phase 4 visual gate and fixed with `form_start` / `form_widget`. The mark-read form still passes the class to both elements, which is harmless today because the CSS uses descendant selectors only. This is a recurring Symfony form-theme pitfall.
- **Fix**: Record a lesson: pass layout classes that must not be duplicated separately to `form_start` (form element) and `form_widget` (inner container) instead of `form(form, {attr})`.
  - Strength: The pitfall cost a phase-4 defect and a contract change; the rule is short and actionable for the next form card.
  - Tradeoff: One more entry in lessons.md to maintain.
  - Confidence: HIGH — reproduced with measured geometry (0 px vs 24 px gap) and covered by `assertSelectorNotExists('.card form.row')`.
  - Blind spot: None significant.
- **Decision**: FIXED + ACCEPTED-AS-RULE: Pass layout classes to form_start and form_widget, not to form()'s attr — lesson appended to context/foundation/lessons.md; mark-read form in show.html.twig now uses form_start / form_widget / form_end (no visual change, detail baselines still match)

### F6 — Playwright setup fails when run right after PHPUnit

- **Severity**: 💡 OBSERVATION
- **Impact**: 🔎 MEDIUM — real tradeoff; pause to reason through it
- **Dimension**: Success Criteria
- **Location**: tests/e2e/auth.setup.js:6-17; AGENTS.md "Commands"
- **Detail**: Twice in this change `npm run e2e` failed at `auth.setup.js` ("Zbyt wiele nieudanych prób logowania, spróbuj ponownie po upływie 1 minut") when started immediately after a full `bin/phpunit`, and passed unchanged after waiting about 75 s. The login throttle (`config/packages/security.yaml:33`) is evidently shared between the PHPUnit and E2E runs and the 40+ sign-ins of the visual suite; the shared cache pool was not verified as the cause. It is environmental, not a product defect, but it makes the Progress criterion "whole suite passes" look flaky.
- **Fix**: Document in AGENTS.md "Commands" that `npm run e2e` must not be started within a minute of `bin/phpunit` or of another e2e run, and why.
  - Strength: Zero code risk; saves the next agent a misleading red gate.
  - Tradeoff: Documentation only; the root cause (shared throttle state) stays unless the setup clears the limiter cache.
  - Confidence: MED — reproduced twice, mechanism inferred, not traced.
  - Blind spot: Did not verify which cache pool holds the limiter state.
- **Decision**: FIXED — AGENTS.md Commands now explains the shared login throttle and says to wait about a minute and rerun when `auth.setup.js` fails with "Zbyt wiele nieudanych prób logowania" (root cause not traced)

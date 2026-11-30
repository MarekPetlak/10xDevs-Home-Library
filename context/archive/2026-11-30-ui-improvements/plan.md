# UI improvements: add/edit form and book detail layout — Implementation Plan

## Overview

Rebuild the page layout of three views to match the supplied mockups (`context/changes/ui-improvements/Dodaj książkę.png`, `Szczegóły książki.png`, `Książka – do oznaczenia.png`): the add/edit book form, the detail page of a read book, and the detail page of an unread book (with the "Oznacz jako przeczytaną" form). Only Twig templates, `assets/styles/app.css`, translations and two form types change. Palette, fonts, the navbar, the book list and every domain rule stay as they are.

## Current State Analysis

- `templates/book/new.html.twig` and `edit.html.twig` render a bare `{{ form(form) }}` in a `col-md-8 col-lg-6` column: `h1.h3`, stacked fields, no card, ISBN and year on separate rows, lower-case help texts (`translations/messages.pl.yaml:61,67`). Both templates duplicate the duplicate-warning wiring (`templates/book/new.html.twig:10-15`, `edit.html.twig:12-17`).
- `templates/book/show.html.twig` is a single column: `h1.h3`, a `dl.row` with ISBN / year / category / tags / description / updated (`:24-50`), then a `read_state` block (a `dl.row` with badge, rating, date, comment, plus the remove button, or the mark-read form) and a `comments` block. Tags are grey `badge text-bg-secondary` links. The mark-read form is a bare `{{ form(readForm) }}` and the rating is five stacked radios (`src/Form/MarkReadType.php:24-30`).
- Theme layer: `assets/styles/app.css` maps the supplied palette onto Bootstrap variables. `.card` already uses `--app-surface`; there are no page-header, two-column, tag-chip or rating-tile styles. The UI contract in `AGENTS.md` forbids colour literals, `style=` and arbitrary values in views.
- Measured from the mockups (screenshots are 2x of a 1280 px viewport): sidebar about 300 px, gap about 48 px, text column about 720 px; add-form card about 680 px wide with about 28 px padding; controls about 48 px tall; add title about 43 px, detail title about 56 px, authors line about 20 px; body text about 17-18 px with about 1.75 line height.

## Desired End State

Opening `/books/new` shows a large serif title, the muted subtitle "Książka będzie widoczna dla wszystkich czytelników." and a card with the form, where ISBN and Rok wydania share a row. `/books/{id}/edit` uses the same card. `/books/{id}` shows the big title and authors line, then a sidebar (status card for a read book, then the meta card) and a text column (Opis, Mój komentarz when present, Komentarze czytelników); an unread book shows the "Oznacz jako przeczytaną" card with the 1-5 rating as a row of tiles instead of the status card. Below 992 px the layout stacks with the sidebar first. Verified when the three mockups and the 1280 px / 390 px screenshots agree, PHPUnit and the behavioural E2E suite pass, and only the intended baselines changed.

### Key Discoveries:

- Tests hook onto markup that must survive: `section#comments article` and "own rating never inside `#comments`" (`tests/Controller/PrivacyMatrixTest.php:158,173`), `.badge.text-bg-success` must not exist for an unread book (`tests/Controller/ReadBookControllerTest.php:246`), `form[name="mark_read"]`, `form[action$="/read/remove"]`, and `dl` containing "Zaktualizowano" (`tests/Controller/BookEditControllerTest.php:252`).
- The behavioural E2E looks up the heading "Oznacz jako przeczytaną" and the button "Usuń moje oznaczenie jako przeczytanej" (`tests/e2e/ownership.spec.js:70,86`); the visual suite uses `form[method=post]:has(button[type=submit])`.last() (`e2e/books.spec.js:35`), so the mark-read form must remain the last post form in DOM order.
- `BookController::show` already excludes the viewer's own comment from the comments list (`src/Controller/BookController.php:64`, `BookCommentsTest.php:98`), which matches the mockup (own comment under "Mój komentarz", list says "Brak komentarzy").
- Nothing extends `show.html.twig`, so its `read_state` and `comments` blocks can be reorganised across the two columns.
- `_read_status.html.twig` is shared with the list table; the status card must not change it.
- Visual baselines affected: `detail-anonymous`, `detail-read`, `detail-unread`, `detail-unread-error`, `new-default`, `new-error`, `new-duplicate`, each for desktop and mobile (14 files). List, login and error-page baselines must stay identical.

## What We're NOT Doing

- The navbar and `base.html.twig` (decision: leave as is; icons stay).
- The book list, tag page, login page, error page, `_table`, `_pager`, `_empty_state` and `_read_status`.
- New colours, fonts or token values; dark mode.
- Controllers, entities, repositories, services, routes, validation rules.
- New JavaScript or Stimulus controllers.
- Moving owner buttons (Edytuj / Usuń) into the sidebar.
- A visual baseline for the edit page (it is verified manually and by a structural test).

## Implementation Approach

Work in vertical slices, each leaving the app working: form card first (it also creates the shared page-header and roomy-card styles), then the detail page in its read state, then the unread state, then a visual gate. Reuse Bootstrap (`.card`, `.row`, `.col-md-6`, `.btn`) and express every new look as a small set of classes in one new "page layout" section of `app.css`, using only existing `--app-*` / `--bs-*` variables plus a few non-colour layout properties (`--app-sidebar-width`, `--app-reading-width`, `--app-form-width`). Keep native radios, labels and inputs so keyboard and screen-reader behaviour and the existing test hooks are unchanged. Copy follows the mockups (decision), so translation keys change in the phase that touches the view.

## Critical Implementation Details

- **Test hooks and DOM order.** Keep header, then sidebar, then text column in the DOM, so the mark-read form stays the last post form and last submit button on the page (the visual suite relies on `.last()`). The status card renders only inside the `readBook` branch, never for unread or anonymous users, and the viewer's own rating stays outside `section#comments`.
- **`row_attr` replaces the Bootstrap theme's default `mb-3`.** When `BookType` gives ISBN and year a `col-md-6` row class, include `mb-3` too, or those rows lose their bottom spacing.
- **Single `dl` on the detail page.** `BookEditControllerTest.php:252` matches the first `dl`; the meta card is the only `dl` after the restructure, and "Zaktualizowano" lives in it only when `updatedAt` is set.
- **Duplicate-warning wiring.** `{% do form.confirm_duplicate.setRendered %}` must still run when there are no duplicates, wherever the form markup moves.

## Phase 1: Form as a card (add and edit)

### Overview

Introduce the page-header and roomy-card styles and apply them to the add and edit forms through one shared partial.

### Changes Required:

#### 1. Shared form card partial

**File**: `templates/book/_form_card.html.twig` (new), `templates/book/new.html.twig`, `templates/book/edit.html.twig`

**Intent**: Move the duplicate-warning include, the `setRendered` handling and the form rendering into one partial wrapped in a roomy card, so add and edit stay identical. The page templates keep their own heading (and, for edit, the back link); only the add page gets the subtitle. Replace the `col-md-8 col-lg-6` wrapper with a centred column capped at the form width.

**Contract**: Partial inputs `form`, optional `duplicates`, optional `hint` (same meaning as today's `_duplicate_warning` inputs). The form element carries the classes that make it a Bootstrap `row` and mark it for roomy control sizing.

#### 2. ISBN and year share a row

**File**: `src/Form/BookType.php`

**Intent**: Place ISBN and Rok wydania side by side from `md` up, everything else stays full width.

**Contract**: `isbn` and `publicationYear` get `row_attr` class `mb-3 col-md-6`; other fields unchanged. No change to data mapping or validation.

#### 3. Styles

**File**: `assets/styles/app.css`

**Intent**: Add a "page layout" section with the large serif page title and muted subtitle, the form-width column, a roomy card modifier (bigger radius and padding via Bootstrap's `--bs-card-*` variables) and roomy control sizing scoped to the form (about 48 px controls, heavier labels, larger primary button, capitalised help text styling unchanged).

**Contract**: New classes `.page-title`, `.page-subtitle`, `.page-column-form`, `.card-roomy`, `.form-roomy`; new layout properties `--app-form-width` (about 42.5rem) and the title sizes; no colour literals; titles scale down on narrow screens so they wrap without horizontal scroll.

#### 4. Copy

**File**: `translations/messages.pl.yaml`

**Intent**: Add `book.new.subtitle` ("Książka będzie widoczna dla wszystkich czytelników.") and capitalise and end the help texts as in the mockup: `book.form.authors_help` "Imię i nazwisko, oddziel autorów przecinkami." and `book.form.tags_help` "Do pięciu, oddzielone przecinkami."

**Contract**: Keys added/changed only; no key removed.

#### 5. Structural tests

**File**: `tests/Controller/BookControllerTest.php`, `tests/Controller/BookEditControllerTest.php`

**Intent**: Pin the new structure so later edits cannot silently drop it: the add page shows the subtitle and the form inside a card, ISBN and year rows are half-width, the edit page uses the card but has no subtitle, and the duplicate warning and "confirm" button still appear exactly as before.

**Contract**: Add assertions next to the existing ones; do not change existing assertions.

### Success Criteria:

#### Automated Verification:

- Twig and translation lint pass: `bin/console lint:twig templates && bin/console lint:yaml translations`
- Form and controller tests pass: `bin/phpunit tests/Controller/BookControllerTest.php tests/Controller/BookEditControllerTest.php`
- Static analysis passes: `vendor/bin/phpstan analyse`
- UI-contract scan prints nothing: `grep -nE '#[0-9a-fA-F]{3,8}\b|style=|rgb\(|text-muted|class="[^"]*\[' templates/book/index.html.twig templates/book/_*.html.twig templates/book/show.html.twig templates/book/new.html.twig templates/book/edit.html.twig`
- Untouched views keep their baselines: `npx playwright test --project=desktop -g "list:|login:|error page"`

#### Manual Verification:

- `/books/new` at 1280 px matches "Dodaj książkę.png": large title, subtitle, card, ISBN and Rok wydania on one row, capitalised help texts
- `/books/{id}/edit` for an own book shows the same card without the subtitle and keeps its back link
- Duplicate warning and validation errors still show correctly with the card, and "Dodaj mimo to" still saves the book

**Implementation Note**: After completing this phase and all automated verification passes, pause here for manual confirmation from the human that the manual testing was successful before proceeding to the next phase. Phase blocks use plain bullets — the corresponding `- [ ]` checkboxes for these items live in the `## Progress` section at the bottom of the plan.

---

## Phase 2: Book detail: skeleton and read state

### Overview

Restructure `show.html.twig` into header, sidebar and text column, and render the read state (status card, remove button, "Mój komentarz") plus the shared sections for every visitor.

### Changes Required:

#### 1. Detail layout

**File**: `templates/book/show.html.twig`

**Intent**: Replace the `dl.row` and the two blocks with: back link; header row with the large title, the authors line and the owner buttons (Edytuj / Usuń) right-aligned beside the title; a two-column layout with a sidebar and a text column. Sidebar: for a read book the status card (pill "Przeczytana", star plus large "N / 5", "Przeczytana: dd.mm.yyyy") and below it the meta card (Kategoria, Rok wydania, ISBN, Tagi as chips, Zaktualizowano when set) then the full-width "Usuń oznaczenie jako przeczytanej" button; for unread and anonymous visitors only the meta card. Text column: "Opis" when a description exists, "Mój komentarz" only when the viewer's read record has a comment, then "Komentarze czytelników" for signed-in users (unchanged content and `section#comments`), with a rule between sections.

**Contract**: DOM order header, sidebar, text column. The meta card is the only `dl`; the status card markup is inline (the shared `_read_status` partial is untouched and not reused). The pill keeps the classes `badge text-bg-success` plus a rounded modifier. The big rating uses the heading font (as in the mockup), the "/ 5" part is muted. Tags stay links to `tag_show`, restyled as chips.

#### 2. Layout and component styles

**File**: `assets/styles/app.css`

**Intent**: Add the detail grid (one column; from 992 px a fixed sidebar and a capped reading column with the measured gap), the meta list (small upper-case labels over values), the tag chip (secondary background token, body text colour, rounded), the status-card rating display, section headings and rules, and reading typography for Opis and comments.

**Contract**: Classes `.detail-layout`, `.detail-aside`, `.reading-column`, `.meta-list`, `.tag-chip`, `.status-rating`; properties `--app-sidebar-width` (about 18.75rem) and `--app-reading-width` (about 45rem); keep the `a.badge:focus-visible` outline behaviour for the chips.

#### 3. Copy

**File**: `translations/messages.pl.yaml`

**Intent**: Use the mockup wording: `reading.remove.submit` "Usuń oznaczenie jako przeczytanej", `reading.show.comment` "Mój komentarz", `reading.show.read_on` "Przeczytana"; remove the now unused `reading.show.rating`.

**Contract**: The confirmation text and error keys under `reading.remove` / `reading.error` stay unchanged.

#### 4. Tests that follow the copy and structure

**File**: `tests/e2e/ownership.spec.js`, `tests/Controller/ReadBookControllerTest.php`, `tests/Controller/BookCommentsTest.php`

**Intent**: Update the one button-name lookup (`ownership.spec.js:86`) as a requirement change, and add structural assertions: status card (rating, date, pill) only for a read book, "Mój komentarz" only with a comment, exactly one `dl`, no status card or comments for anonymous.

**Contract**: Existing assertions about `#comments`, privacy and the remove flow stay as they are.

### Success Criteria:

#### Automated Verification:

- Twig and translation lint pass: `bin/console lint:twig templates && bin/console lint:yaml translations`
- Detail, privacy and edit tests pass: `bin/phpunit tests/Controller/ReadBookControllerTest.php tests/Controller/BookCommentsTest.php tests/Controller/PrivacyMatrixTest.php tests/Controller/BookEditControllerTest.php tests/Controller/DeletedBookVisibilityTest.php`
- UI-contract scan prints nothing: `grep -nE '#[0-9a-fA-F]{3,8}\b|style=|rgb\(|text-muted|class="[^"]*\[' templates/book/index.html.twig templates/book/_*.html.twig templates/book/show.html.twig templates/book/new.html.twig templates/book/edit.html.twig`
- Behavioural E2E passes with the new button text: `npx playwright test --project=chromium`
- Untouched views keep their baselines: `npx playwright test --project=desktop -g "list:|login:|error page"`

#### Manual Verification:

- A read book at 1280 px matches "Szczegóły książki.png": status card, meta card, remove button, Opis, Mój komentarz, Komentarze czytelników
- An unread book without description, an anonymous visitor and a read book without comment show no status card / no "Mój komentarz" / no comments block (anonymous) as appropriate
- The owner sees Edytuj and Usuń on the right of the title row; a non-owner does not

**Implementation Note**: After completing this phase and all automated verification passes, pause here for manual confirmation from the human that the manual testing was successful before proceeding to the next phase. Phase blocks use plain bullets — the corresponding `- [ ]` checkboxes for these items live in the `## Progress` section at the bottom of the plan.

---

## Phase 3: Book detail: unread state

### Overview

Turn the "Oznacz jako przeczytaną" form into a card with the rating shown as a row of tiles.

### Changes Required:

#### 1. Mark-read card

**File**: `templates/book/show.html.twig`

**Intent**: Wrap the heading and `{{ form(readForm) }}` in a roomy card placed under "Opis" in the text column, reusing `.card-roomy` and `.form-roomy` from phase 1. Keep the heading as an `h2` (the behavioural E2E finds it by role).

**Contract**: The form stays the last `form[method=post]` in DOM order; no change to form name, action or CSRF handling.

#### 2. Rating tiles

**File**: `src/Form/MarkReadType.php`, `assets/styles/app.css`

**Intent**: Show 1-5 as bordered tiles in one row (wrapping on narrow screens) while the controls stay native radios with their labels. The checked tile is visibly distinct, the focused tile has a visible focus ring, and validation errors still render.

**Contract**: The `rating` choice gets the container class `rating-choices` through `attr`; CSS styles `.rating-choices .form-check` as a tile using the accent tokens (`--app-accent`, `--bs-primary-bg-subtle`, focus ring from `--bs-focus-ring-color`). Field names, choices and validation are unchanged.

#### 3. Copy

**File**: `translations/messages.pl.yaml`

**Intent**: `reading.form.rating` becomes "Ocena (1–5)" (en dash, as in the mockup).

**Contract**: Single value change.

### Success Criteria:

#### Automated Verification:

- Twig and translation lint pass: `bin/console lint:twig templates && bin/console lint:yaml translations`
- Mark-read and comment tests pass (five radios, `form[name="mark_read"]`, validation): `bin/phpunit tests/Controller/ReadBookControllerTest.php tests/Controller/BookCommentsTest.php`
- Static analysis passes: `vendor/bin/phpstan analyse`
- UI-contract scan prints nothing: `grep -nE '#[0-9a-fA-F]{3,8}\b|style=|rgb\(|text-muted|class="[^"]*\[' templates/book/index.html.twig templates/book/_*.html.twig templates/book/show.html.twig templates/book/new.html.twig templates/book/edit.html.twig`
- Behavioural E2E passes: `npx playwright test --project=chromium`
- Untouched views keep their baselines: `npx playwright test --project=desktop -g "list:|login:|error page"`

#### Manual Verification:

- An unread book at 1280 px matches "Książka – do oznaczenia.png": meta card only in the sidebar, Opis, the card with tiles, date field, comment field and button, then Komentarze czytelników
- Keyboard: Tab reaches the tiles, arrow keys change the choice, the checked tile and the focused tile are clearly visible
- Submitting with an empty date shows the validation message inside the card

**Implementation Note**: After completing this phase and all automated verification passes, pause here for manual confirmation from the human that the manual testing was successful before proceeding to the next phase. Phase blocks use plain bullets — the corresponding `- [ ]` checkboxes for these items live in the `## Progress` section at the bottom of the plan.

---

## Phase 4: Visual gate and sign-off

### Overview

Check the narrow layout, refresh exactly the intended baselines with an explanation, update the UI contract for the next agent, and run everything once.

### Changes Required:

#### 1. Mobile pass

**File**: `assets/styles/app.css` (only if a defect is found)

**Intent**: At 390 px the layout stacks with the sidebar first, titles wrap without horizontal scroll, tiles wrap, owner buttons wrap under the title, card padding is smaller. No mockup exists for mobile, so the rule is "same components, one column, nothing clipped".

**Contract**: Fixes stay inside the new "page layout" section.

#### 2. Baselines

**File**: `e2e/__screenshots__/{desktop,mobile}/books.spec.js/` (`detail-*`, `new-*`)

**Intent**: Refresh only the 14 intended baselines after comparing each with its mockup, and record the visual delta per baseline in the change notes (`e2e/books.spec.js:13` forbids updating baselines just to go green). List, login and error-page baselines must be byte-for-byte untouched.

**Contract**: `git diff --name-only -- e2e/__screenshots__` lists exactly the seven names above for each of `desktop` and `mobile`.

#### 3. UI contract for the next agent

**File**: `AGENTS.md`

**Intent**: Extend the "UI contract" section with the new classes (`.page-title`, `.card-roomy`, `.form-roomy`, `.detail-layout`, `.tag-chip`, `.rating-choices`), the `_form_card` partial, the extended scan command (now including `show`, `new`, `edit`), and fix the design-tokens pointer to its archived location (`context/archive/2026-11-13-ui-books-list/design-tokens.md`).

**Contract**: Edit only that section.

### Success Criteria:

#### Automated Verification:

- Full test suite passes: `bin/phpunit`
- Static analysis and lint pass: `vendor/bin/phpstan analyse && bin/console lint:twig templates && bin/console lint:yaml translations`
- Only the intended baselines are refreshed: `npx playwright test --project=desktop --project=mobile -g "detail:|new book:" --update-snapshots` followed by `git diff --name-only -- e2e/__screenshots__` listing 14 files, none for list, login or error page
- The whole visual and behavioural suite passes on desktop and mobile: `npm run e2e`
- UI-contract scan prints nothing: `grep -nE '#[0-9a-fA-F]{3,8}\b|style=|rgb\(|text-muted|class="[^"]*\[' templates/book/index.html.twig templates/book/_*.html.twig templates/book/show.html.twig templates/book/new.html.twig templates/book/edit.html.twig`

#### Manual Verification:

- At 390 px all three views stack correctly with no horizontal scroll, wrapped tiles and readable owner buttons
- Each refreshed baseline was compared with its mockup and the delta recorded in `change.md` Notes
- `AGENTS.md` UI contract section mentions the new classes, the partial and the archived tokens path

**Implementation Note**: After completing this phase and all automated verification passes, pause here for manual confirmation from the human that the manual testing was successful before proceeding to the next phase. Phase blocks use plain bullets — the corresponding `- [ ]` checkboxes for these items live in the `## Progress` section at the bottom of the plan.

---

## Testing Strategy

### Unit Tests:

- No new unit tests: no domain logic changes.
- Form types: `BookType` field rows keep their names and validation; `MarkReadType` still has five radio choices named `mark_read[rating]`.

### Integration Tests:

- Controller tests pin structure and privacy: subtitle on add only, card on add and edit, status card only for a read book, "Mój komentarz" only with a comment, one `dl`, own rating never inside `#comments`, anonymous sees neither status card nor comments.
- Behavioural E2E (`tests/e2e/ownership.spec.js`) covers mark-read and remove with the new wording.
- Visual suite (`e2e/books.spec.js`) covers desktop and mobile for the seven changed states; list, login and error baselines act as a leak guard against CSS bleeding into other views.

### Manual Testing Steps:

1. Compare `/books/new`, a read book and an unread book at 1280 px with the three mockups.
2. Open `/books/{id}/edit` as the owner and check the card, back link and duplicate flow.
3. Tab through the rating tiles with the keyboard and submit once with an empty date.
4. Repeat the three views at 390 px.

## Performance Considerations

None: static markup and CSS only, no new requests, fonts or scripts.

## Migration Notes

None: no schema, routes or stored data change. Translation keys change in place; `reading.show.rating` is removed because nothing uses it after the restructure.

## References

- Mockups: `context/changes/ui-improvements/Dodaj książkę.png`, `Szczegóły książki.png`, `Książka – do oznaczenia.png`
- Current detail template: `templates/book/show.html.twig:24-98`
- Current form types: `src/Form/BookType.php:24-58`, `src/Form/MarkReadType.php:21-46`
- Theme layer and tokens: `assets/styles/app.css:66-142`, `context/archive/2026-11-13-ui-books-list/design-tokens.md`
- Test hooks: `tests/Controller/PrivacyMatrixTest.php:158`, `tests/Controller/ReadBookControllerTest.php:246`, `tests/Controller/BookEditControllerTest.php:252`, `tests/e2e/ownership.spec.js:70,86`, `e2e/books.spec.js:35`

## Progress

> Convention: `- [ ]` pending, `- [x]` done. Append ` — <commit sha>` when a step lands. Do not rename step titles. See `references/progress-format.md`.

### Phase 1: Form as a card (add and edit)

#### Automated

- [x] 1.1 Twig and translation lint pass — 2202ac6
- [x] 1.2 Form and controller tests pass — 2202ac6
- [x] 1.3 Static analysis passes — 2202ac6
- [x] 1.4 UI-contract scan prints nothing — 2202ac6
- [x] 1.5 Untouched views keep their baselines — 2202ac6

#### Manual

- [x] 1.6 `/books/new` at 1280 px matches "Dodaj książkę.png" — 2202ac6
- [x] 1.7 `/books/{id}/edit` for an own book shows the same card without the subtitle and keeps its back link — 2202ac6
- [x] 1.8 Duplicate warning and validation errors still show correctly with the card, and "Dodaj mimo to" still saves the book — 2202ac6

### Phase 2: Book detail: skeleton and read state

#### Automated

- [x] 2.1 Twig and translation lint pass — 4bae4f3
- [x] 2.2 Detail, privacy and edit tests pass — 4bae4f3
- [x] 2.3 UI-contract scan prints nothing — 4bae4f3
- [x] 2.4 Behavioural E2E passes with the new button text — 4bae4f3
- [x] 2.5 Untouched views keep their baselines — 4bae4f3

#### Manual

- [x] 2.6 A read book at 1280 px matches "Szczegóły książki.png" — 4bae4f3
- [x] 2.7 Unread, anonymous and no-comment variants show no status card, no "Mój komentarz" and no comments block as appropriate — 4bae4f3
- [x] 2.8 The owner sees Edytuj and Usuń on the right of the title row; a non-owner does not — 4bae4f3

### Phase 3: Book detail: unread state

#### Automated

- [x] 3.1 Twig and translation lint pass — 63ba8a1
- [x] 3.2 Mark-read and comment tests pass — 63ba8a1
- [x] 3.3 Static analysis passes — 63ba8a1
- [x] 3.4 UI-contract scan prints nothing — 63ba8a1
- [x] 3.5 Behavioural E2E passes — 63ba8a1
- [x] 3.6 Untouched views keep their baselines — 63ba8a1

#### Manual

- [x] 3.7 An unread book at 1280 px matches "Książka – do oznaczenia.png" — 63ba8a1
- [x] 3.8 Keyboard selection of rating tiles works with clearly visible checked and focused states — 63ba8a1
- [x] 3.9 Submitting with an empty date shows the validation message inside the card — 63ba8a1

### Phase 4: Visual gate and sign-off

#### Automated

- [x] 4.1 Full test suite passes — 23b4cb4
- [x] 4.2 Static analysis and lint pass — 23b4cb4
- [x] 4.3 Only the intended 14 baselines are refreshed — 23b4cb4
- [x] 4.4 The whole visual and behavioural suite passes on desktop and mobile — 23b4cb4
- [x] 4.5 UI-contract scan prints nothing — 23b4cb4

#### Manual

- [x] 4.6 At 390 px all three views stack correctly with no horizontal scroll — 23b4cb4
- [x] 4.7 Each refreshed baseline was compared with its mockup and the delta recorded in `change.md` Notes — 23b4cb4
- [x] 4.8 `AGENTS.md` UI contract section mentions the new classes, the partial and the archived tokens path — 23b4cb4

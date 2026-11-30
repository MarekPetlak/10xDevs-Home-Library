# UI improvements: add/edit form and book detail layout — Plan Brief

> Full plan: `context/changes/ui-improvements/plan.md`
> Mockups: `context/changes/ui-improvements/Dodaj książkę.png`, `Szczegóły książki.png`, `Książka – do oznaczenia.png`

## What & Why

Rebuild the layout of three views to match the supplied mockups: the add/edit book form, the detail page of a read book and the detail page of an unread book. Today they are bare stacked forms and a single-column `dl`; the mockups use large serif titles, cards, a sidebar plus text column, and a row of rating tiles.

## Starting Point

`new.html.twig` and `edit.html.twig` render `{{ form(form) }}` in a narrow column; `show.html.twig` is one column of `dl` rows with grey tag badges and stacked radios. The theme layer (`assets/styles/app.css`) has tokens and `.card` but no page-header, two-column, chip or tile styles. The navbar, list and every domain rule are fine and stay.

## Desired End State

`/books/new` and `/books/{id}/edit` show a large title (subtitle on add only) and a card with ISBN and year on one row. The detail page has a title, authors line, a sidebar (status card for a read book, meta card with tag chips) and a text column (Opis, Mój komentarz, Komentarze czytelników); an unread book shows the "Oznacz jako przeczytaną" card with rating tiles. Everything stacks on a phone.

## Key Decisions Made

| Decision | Choice | Why (1 sentence) | Source |
| --- | --- | --- | --- |
| Navbar | Unchanged (icons stay) | Keeps the diff to three views and leaves list, login and error baselines untouched. | Plan (user) |
| Wording | Adopt the mockup texts | The page should match the supplied design; `ownership.spec.js:86` is updated as a requirement change. | Plan (user) |
| Edit page | Same card as add, no subtitle | Both forms share fields, so one partial keeps them consistent. | Plan (user) |
| Owner buttons | Top right beside the title | Keeps book-level actions apart from the user's own read-state button. | Plan (user) |
| Layout mechanism | CSS grid for the detail page, Bootstrap `row`/`col-md-6` for the form | Matches the measured mockup widths with the fewest custom rules. | Plan |
| Colours and fonts | No new tokens; classes live in one new `app.css` section | Honours the UI contract (no literals or inline styles in views). | Plan |
| Rating input | Native radios styled as tiles | Keeps keyboard, screen-reader and test behaviour. | Plan |
| Baselines | Refresh only 14 (`detail-*`, `new-*`) in the last phase | List, login and error baselines double as a CSS leak guard. | Plan |

## Scope

**In scope:** add/edit form card, detail page layout (read and unread), tag chips, rating tiles, translations, structural tests, baseline refresh, `AGENTS.md` UI contract.

**Out of scope:** navbar, list/tag/login/error pages, shared partials other than a new form-card partial, colours and fonts, dark mode, controllers and domain logic, new JavaScript.

## Architecture / Approach

Templates and CSS only. One shared `_form_card` partial wraps the duplicate warning and the form in a roomy card; `show.html.twig` becomes header, sidebar, text column in that DOM order (the visual suite relies on the mark-read form being last). New styles use existing `--app-*`/`--bs-*` variables plus three layout properties (sidebar about 300 px, reading column about 720 px, form column about 680 px). `BookType` and `MarkReadType` only gain class hooks.

## Phases at a Glance

| Phase | What it delivers | Key risk |
| --- | --- | --- |
| 1. Form as a card | Shared form card, page header styles, ISBN + year row, new copy | Losing `mb-3` when setting `row_attr`; duplicate-warning wiring |
| 2. Detail: read state | Two-column detail page, status and meta cards, sections | Breaking privacy and test hooks (`#comments`, single `dl`) |
| 3. Detail: unread state | Mark-read card with rating tiles | Focus/checked visibility and validation errors in the tiles |
| 4. Visual gate | Mobile pass, 14 explained baselines, `AGENTS.md` update | CSS leaking into list/login/error |

**Prerequisites:** `docker compose up -d database` for PHPUnit and the E2E suites (see `AGENTS.md` Commands).
**Estimated effort:** about 3-4 sessions across 4 phases.

## Open Risks & Assumptions

- The mockup cards look slightly warmer than `--app-surface`; the plan keeps the existing token rather than adding a colour.
- The large "N / 5" in the mockup is serif, while `design-tokens.md` prescribes DM Mono for numeric data; the plan follows the mockup for this one display value.
- No mockup for 390 px, the edit page, error states or the duplicate warning; they are derived from the same components.

## Success Criteria (Summary)

- The three views match their mockups at 1280 px and stack cleanly at 390 px.
- PHPUnit, the behavioural E2E and the full visual suite pass; only the 14 intended baselines changed.
- Privacy and ownership behaviour is unchanged (own rating outside `#comments`, owner-only buttons).

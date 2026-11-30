---
change_id: ui-improvements
title: Ui improvements
status: archived
created: 2026-11-30
updated: 2026-11-30
archived_at: 2026-11-30T19:30:10Z
---

## Notes

### Visual baseline delta (phase 4, 2026-11-30)

Refreshed with `npx playwright test --project=desktop --project=mobile -g "detail:|new book:" --update-snapshots`; exactly these 14 files changed (7 states x `desktop`, `mobile`). List, login and error-page baselines are untouched. Each was compared with its mockup in this folder.

| Baseline | Visual delta | Reference |
| --- | --- | --- |
| `new-default` | Add form moves into a roomy card under a large serif title and the subtitle "Książka będzie widoczna dla wszystkich czytelników."; ISBN and Rok wydania share a row; ~48 px controls, bold labels, capitalised help texts. | `Dodaj książkę.png` |
| `new-error` | Same card; validation messages render under the fields inside the card. | `Dodaj książkę.png` |
| `new-duplicate` | Duplicate warning sits above the card (inside the form column); "Dodaj mimo to" stays under "Zapisz książkę" inside the card. | `Dodaj książkę.png` |
| `detail-read` | Two columns: status card (pill, star + big rating, read date), meta card (upper-case labels, tag chips), full-width "Usuń oznaczenie jako przeczytanej"; text column with Opis, Mój komentarz, Komentarze czytelników separated by rules; Edytuj/Usuń right of the title. | `Szczegóły książki.png` |
| `detail-anonymous` | Same skeleton with only the meta card and Opis; no status card, no comments block. | `Szczegóły książki.png` |
| `detail-unread` | Meta card in the sidebar; "Oznacz jako przeczytaną" card with rating tiles in one row, full-width date and comment fields. | `Książka – do oznaczenia.png` |
| `detail-unread-error` | As `detail-unread`, with the rating and date validation messages inside the card. | `Książka – do oznaczenia.png` |

Mobile variants of each state show the same components in one column (sidebar first, tiles wrapping to a second row, no horizontal scroll); there is no mobile mockup.

Defect found at the visual gate and fixed in this phase: Symfony applies `attr` passed to `form()` to both `<form>` and the inner `div#book`, so the Bootstrap `row` class was applied twice and inputs stopped 24 px short of the card edge on the right. `_form_card.html.twig` now renders `form_start` (class `form-roomy`) and `form_widget` (class `row`) separately; measured left and right gaps are 0 px at 1280 px and 390 px. The rating label "Ocena (1–5)" also got the same bold weight as the other labels.

Review fix F1 (impl-review, 2026-11-30): `.tag-chip` got `white-space: normal` and `margin-bottom: 0.35rem` so a 40-character tag wraps inside the 390 px sidebar (measured: unbroken 40 characters wrap to two lines inside the card, no page overflow). The extra bottom margin makes the meta card about 6 px taller, so the "Usuń oznaczenie jako przeczytanej" button below it moves down by the same amount. Baselines refreshed for that reason only: `desktop/detail-read`, `mobile/detail-anonymous`, `mobile/detail-read`, `mobile/detail-unread`, `mobile/detail-unread-error` (the other three `detail-*` baselines stayed within the 100 px tolerance).

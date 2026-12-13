# F14 · Public pages and landing demo

| Field | Value |
| --- | --- |
| Status | Draft (landing page already built: commit e65c7ed) |
| Priority | Must |
| Milestone | M5 |
| Solves | All (explains the product to visitors and judges) |
| Depends on | F09, F12, F15 |
| Last updated | 2026-12-13 |

## 1. Summary

Public pages explain Terumbu, let visitors try the 3D revision pin, open the
project tracker and view published studio profiles, and state how personal
data is handled.

## 2. User stories

| ID | As a… | I want to… | So that… |
| --- | --- | --- | --- |
| US-1 | visitor | understand Terumbu in one screen | I know whether it is for me |
| US-2 | visitor | try placing a pin on a 3D house | I feel the headline feature without signing up |
| US-3 | judge | find demo credentials and tracker codes fast | I can test everything in minutes |
| US-4 | client | read how my data is used | I can trust the studio's tool |

## 3. Functional requirements

| ID | Requirement | Priority |
| --- | --- | --- |
| PUB-001 | The landing page (`/`) must explain the problem with sourced figures, how Terumbu works in three numbered steps, the features, the track record idea, an FAQ and a closing call to action (DESIGN.md §7). | Must |
| PUB-002 | Every figure on the landing page must cite its source from OVERVIEW.md §4, with overseas figures framed as global patterns. | Must |
| PUB-003 | The landing page must offer `Daftarkan studio` (register) and `Lacak proyek` (tracker entry) actions. | Must |
| PUB-004 | The landing page must include an interactive 3D demo of the team-made demo house where visitors place pins with notes; pins live only in the browser and are never sent to the server. | Must |
| PUB-005 | A privacy notice page (`/privasi`) in Indonesian must cover NFR-PRIV-001 and be linked from the footer, the tracker entry, registration and every form that collects personal data. | Must |
| PUB-006 | A *Coba demo* panel must show demo login credentials and tracker codes (F15), on the landing page and the login page, in demo deployments only. | Must |
| PUB-007 | The tracker entry page (`/lacak`) follows F09. | Must |
| PUB-008 | Published studio profiles (`/studio/{slug}`) follow F12. | Should |
| PUB-009 | Public pages must have titles, descriptions and Open Graph images for WhatsApp previews. | Should |
| PUB-010 | The footer must state that Terumbu is a Techcomfest 2027 entry and that all studios and projects in the demo are fictional. | Must |

## 4. Business rules

- No promotional content for real businesses; no SARA or inappropriate content
  (competition rules).
- All images, illustrations and 3D models are team-made or properly licensed
  (DESIGN.md §12).

## 5. Acceptance criteria

**AC-F14-01 · Demo pins stay local** (PUB-004)
- *Given* the landing demo
- *When* a visitor places three pins
- *Then* the pins appear with numbers and notes and no network request carries pin data.

**AC-F14-02 · Privacy links** (PUB-005)
- *When* a visitor opens registration, tracker entry and the footer
- *Then* each links to `/privasi`.

**AC-F14-03 · Demo panel only in demo** (PUB-006)
- *Given* demo mode is off
- *Then* the *Coba demo* panel is absent.

## 6. Edge cases and errors

| Case | Expected behaviour |
| --- | --- |
| WebGL unavailable on landing | Poster image of the demo house and a short explanation. |

## 7. Activity events

None.

## 8. UI notes

- Landing motion per DESIGN.md §9; respect reduced motion.

## 9. Out of scope

- Blog, pricing page, newsletter.

## 10. Open questions

None.

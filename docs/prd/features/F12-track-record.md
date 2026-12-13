# F12 · Verified studio track record

| Field | Value |
| --- | --- |
| Status | Draft |
| Priority | Should |
| Milestone | M5 |
| Solves | P5, G5 |
| Depends on | F02, F03, F05, F13 |
| Last updated | 2026-12-13 |

## 1. Summary

A public studio profile built only from real project data in Terumbu:
projects completed, on-time rate, recorded client approvals and average
revision rounds. The studio can share it with new clients or lenders. It never
shows clients' personal details. "Verified" means computed from records the
studio cannot edit by hand, not self-reported.

## 2. User stories

| ID | As a… | I want to… | So that… |
| --- | --- | --- | --- |
| US-1 | studio owner | share a profile with real numbers | I can win bigger clients or a loan |
| US-2 | prospective client | see how a studio actually performs | I can choose with confidence |
| US-3 | past client | know my data is not on the profile | I keep my privacy |

## 3. Functional requirements

| ID | Requirement | Priority |
| --- | --- | --- |
| REP-001 | Only owners must be able to publish or unpublish the profile; it is unpublished by default (D-010). | Must |
| REP-002 | The published profile must live at `/studio/{slug}` and show: name, logo, category, city, years on Terumbu, a short headline (≤ 160 characters) and the *Hubungi studio* WhatsApp button. | Must |
| REP-003 | The profile must show these computed metrics, each with its sample size: projects completed; on-time rate (02 §4, D-009); client approvals recorded; average revision rounds used per approved design stage; share of completed projects whose target date was extended. | Must |
| REP-004 | A metric based on fewer than 3 completed projects must show `Belum cukup data` instead of a percentage or average. | Must |
| REP-005 | The profile must list completed projects as type, city and year only (e.g. `Rumah baru · Malang · 2026`); the studio may add a public title and one cover image per project. | Should |
| REP-006 | The profile must never show client names, numbers, exact addresses, payment amounts or site photos (NFR-PRIV-003). | Must |
| REP-007 | Each metric must explain how it is calculated in one sentence, and the page must state `Dihitung otomatis dari data proyek di Terumbu. Studio tidak bisa mengubah angka ini.` with the last update time. | Must |
| REP-008 | Cancelled projects must count in a visible *Proyek dibatalkan* number but not in on-time or revision averages. | Should |
| REP-009 | Profiles of demo studios must be labelled `Studio contoh` (F15). | Must |
| REP-010 | The profile must have proper page title, description and Open Graph tags so it previews well when shared on WhatsApp. | Should |

## 4. Business rules

- On-time: completion date ≤ target date in effect at completion. Every target
  change is logged with a reason and visible to the client (PRJ-012), and the
  profile shows how often targets were extended, so moving the date is never
  hidden.
- Average revision rounds counts rounds used (F05) per approved design stage;
  additional rounds count separately.

## 5. Acceptance criteria

**AC-F12-01 · Private by default** (REP-001)
- *Given* a new studio
- *When* a visitor opens `/studio/{slug}`
- *Then* the response is 404.

**AC-F12-02 · Metrics from data** (REP-003)
- *Given* 4 completed projects, 3 completed on or before their target date
- *When* the profile loads
- *Then* the on-time rate reads `75% · dari 4 proyek`.

**AC-F12-03 · No personal data** (REP-006)
- *Given* a published profile
- *When* its HTML and props are inspected
- *Then* no client name, WhatsApp number, street address, amount or site photo URL appears.

**AC-F12-04 · Small samples** (REP-004)
- *Given* 2 completed projects
- *Then* on-time rate and average revisions show `Belum cukup data`.

## 6. Edge cases and errors

| Case | Expected behaviour |
| --- | --- |
| Profile unpublished after being shared | Link returns 404 page: `Profil studio ini tidak tersedia.` |
| Studio renamed | Slug changes; old slug redirects for 90 days. (Could) |

## 7. Activity events

| Event | Client sees |
| --- | --- |
| `profile.published` / `profile.unpublished` | No (studio-level) |

## 8. UI notes

- Figures count up once on view; reef meter fills stage by stage (DESIGN.md §9).

## 9. Out of scope

- Client reviews or star ratings (open to abuse; not verified data).
- A searchable directory of studios.

## 10. Open questions

None.

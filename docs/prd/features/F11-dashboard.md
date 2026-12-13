# F11 · Studio dashboard

| Field | Value |
| --- | --- |
| Status | Draft |
| Priority | Must |
| Milestone | M5 |
| Solves | P1, P3, P4 (for the studio) |
| Depends on | F02–F08, F13 |
| Last updated | 2026-12-13 |

## 1. Summary

The studio's home screen: a short *Perlu tindakan* (needs action) list, plain
counts for the studio's health, active projects with reef meters, and recent
activity across all projects.

## 2. User stories

| ID | As a… | I want to… | So that… |
| --- | --- | --- | --- |
| US-1 | studio owner | see what needs me first | nothing slips through |
| US-2 | studio owner | see late projects and unpaid instalments in one row | I know the studio's health at a glance |
| US-3 | team member | see new client pins across projects | I answer them quickly |

## 3. Functional requirements

| ID | Requirement | Priority |
| --- | --- | --- |
| DSH-001 | The dashboard must show a *Perlu tindakan* list with these item types, newest first within each type: new client pins (open, not yet seen by a team member), pending additional-work decisions, overdue stages, overdue instalments, due instalments, construction stages without an update for 7 days. | Must |
| DSH-002 | Each item must name the project and the issue and link straight to it (`Revisi: Rumah tinggal Cempaka · pin #4 · [Buka]`). | Must |
| DSH-003 | The dashboard must show counts in one row: active projects, late projects, designs waiting for client review, open revision pins, revision rounds used vs allowed (active design stages), instalments due or overdue. | Must |
| DSH-004 | Each count must link to the filtered list behind it. | Should |
| DSH-005 | The dashboard must list active projects with title, client, small reef meter, target date and status badge, late first. | Must |
| DSH-006 | The dashboard must show the 20 latest activity events across the studio's projects. | Must |
| DSH-007 | Members see the same dashboard without money totals; owners and admins also see total due and overdue in rupiah. | Should |
| DSH-008 | An empty studio must see the empty state `Belum ada proyek. Buat proyek pertama untuk mulai melacak.` with `Buat proyek`. | Must |

## 4. Business rules

- A pin counts as "new" until any team member opens it.
- All numbers are computed live from records; nothing is typed in.

## 5. Acceptance criteria

**AC-F11-01 · Needs action** (DSH-001, DSH-002)
- *Given* a new client pin on project A and an overdue instalment on project B
- *When* the owner opens the dashboard
- *Then* both appear in *Perlu tindakan* with links to the pin and the instalment.

**AC-F11-02 · Counts** (DSH-003)
- *Given* demo data
- *When* the dashboard loads
- *Then* each count equals the number of items in its filtered list.

**AC-F11-03 · Studio isolation** (NFR-SEC-001)
- *Given* two studios
- *When* a member of studio 1 opens the dashboard
- *Then* nothing from studio 2 appears.

## 6. Edge cases and errors

| Case | Expected behaviour |
| --- | --- |
| More than 10 needs-action items | Show 10 and `Lihat semua (23)`. |

## 7. Activity events

None (reads only).

## 8. UI notes

- Layout per DESIGN.md §7 (owner dashboard), with the terms in 02 §1:
  *Proyek*, not *Pesanan*.

## 9. Out of scope

- Charts and trend reports. Could follow later.

## 10. Open questions

None.

# F02 · Projects

| Field | Value |
| --- | --- |
| Status | Draft |
| Priority | Must |
| Milestone | M1 |
| Solves | P3, G3 |
| Depends on | F01, F03 |
| Last updated | 2026-12-13 |

## 1. Summary

A project is one building job for one client. It carries the client, title,
location, type, value, dates and a readable project code, and moves through
the statuses active, on hold, completed or cancelled. Progress and lateness are
calculated, never typed in.

## 2. User stories

| ID | As a… | I want to… | So that… |
| --- | --- | --- | --- |
| US-1 | studio owner | create a project in one form | I can share it with the client the same day |
| US-2 | studio owner | see which projects are late | I can act before the client complains |
| US-3 | client | see one code that identifies my project | I can open it any time |
| US-4 | studio owner | cancel a project with a reason | the record shows why it stopped |

## 3. Functional requirements

| ID | Requirement | Priority |
| --- | --- | --- |
| PRJ-001 | Owners and admins must be able to create a project with: client (existing or new: name and WhatsApp number), title, type, address, city, project value, start date, target completion date and stage template. | Must |
| PRJ-002 | Type must be one of: new house (*Rumah baru*), renovation (*Renovasi*), interior (*Interior*), other building work (*Bangunan lain*). | Must |
| PRJ-003 | The system must generate a unique project code in the format `TRB-XXXX`, where X is drawn from `23456789ABCDEFGHJKMNPQRSTUVWXYZ` (no 0, O, 1, I, L) (D-002). | Must |
| PRJ-004 | Creating a project must copy the chosen template's stages into the project (F03) and set the project status to `active`. | Must |
| PRJ-005 | Target date must be on or after the start date; value must be a whole number from Rp1.000.000 to Rp100.000.000.000. | Must |
| PRJ-006 | When the studio enters a new client's data, it must tick a confirmation that the client agreed to be registered (NFR-PRIV-002). | Must |
| PRJ-007 | Project progress must be calculated as completed stages ÷ all stages and shown with the reef meter (02 §4, D-003). | Must |
| PRJ-008 | A project must be flagged late (*Terlambat*) when it is active or on hold and today is past the target date (D-026). | Must |
| PRJ-009 | Owners and admins must be able to put an active project on hold with a reason and resume it; while on hold, no stage can start, and the tracker shows *Ditunda* with the reason. | Must |
| PRJ-010 | Only owners must be able to cancel an active or on-hold project with a required reason; cancelled projects become read-only. | Must |
| PRJ-011 | A project must become `completed` automatically when its last stage is completed; it records the completion date. | Must |
| PRJ-012 | Changing the target date must require a reason and must be shown in the client's history (D-009). | Must |
| PRJ-013 | Changing the project value must require a reason, must be shown in the client's history and must prompt the user to rebalance the payment plan (PAY-003). | Must |
| PRJ-014 | The project list must filter by status (active, late, on hold, completed, cancelled) and search by title, client name or code. | Must |
| PRJ-015 | Owners and admins must be able to rotate the project code; the old code stops working and existing client sessions end (D-011). | Should |
| PRJ-016 | Projects must never be hard-deleted from the UI. | Must |
| PRJ-017 | The project detail page must show, in this order: status line and next action, reef meter, stages, design review, payments, costs, site updates, history. | Should |

## 4. Business rules

- Codes are unique across all studios (invariant 6). On collision, generate
  again.
- The client record is per studio and keyed by WhatsApp number; creating a
  project with a known number reuses the client (and shows their name to
  confirm).
- On hold does not change the target date; the lateness flag keeps running so
  the record stays honest.
- Completed and cancelled projects are terminal.

## 5. Acceptance criteria

**AC-F02-01 · Create** (PRJ-001, PRJ-003, PRJ-004)
- *Given* an admin and a studio template with 7 stages
- *When* they create a project with valid data
- *Then* the project is active, has a `TRB-XXXX` code using only the allowed characters, has 7 pending stages, and a `project.created` event exists.

**AC-F02-02 · Late flag** (PRJ-008)
- *Given* an active project whose target date was yesterday (WIB)
- *When* the dashboard loads
- *Then* the project shows the *Terlambat* badge and counts in *Terlambat*.

**AC-F02-03 · Auto-complete** (PRJ-011)
- *Given* a project whose stages are all completed except the last gated one
- *When* the client approves the last stage
- *Then* the project becomes `completed` with today's completion date and the reef meter shows *Proyek selesai*.

**AC-F02-04 · Cancel** (PRJ-010)
- *Given* an admin
- *When* they try to cancel a project
- *Then* the server refuses with 403; *and given* an owner who submits a reason, the project becomes cancelled and read-only.

## 6. Edge cases and errors

| Case | Expected behaviour |
| --- | --- |
| Target before start | `Target selesai harus sama atau setelah tanggal mulai.` |
| Known client number with a different name | Show the stored name: `Nomor ini sudah terdaftar atas nama Hendra Wijaya. Pakai data klien ini?` |
| Action on a cancelled project | Controls are hidden and the server refuses with 403. |

## 7. Activity events

| Event | Client sees |
| --- | --- |
| `project.created` | Yes |
| `project.target_date_changed` (old, new, reason) | Yes |
| `project.value_changed` (old, new, reason) | Yes |
| `project.put_on_hold` / `project.resumed` (reason) | Yes |
| `project.completed` | Yes |
| `project.cancelled` (reason) | Yes |
| `project.code_rotated` | No |

## 8. UI notes

- Primary action on the list: `Buat proyek`. On create: `Simpan proyek`, then
  offer `Kirim ke klien` (F10).
- Project card per DESIGN.md §8: title, client, small reef meter, target date,
  status badge.

## 9. Out of scope

- Several clients or co-owners per project (D-016).
- Project duplication. Could be added later.

## 10. Open questions

None.

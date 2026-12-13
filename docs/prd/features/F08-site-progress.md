# F08 · Site progress

| Field | Value |
| --- | --- |
| Status | Draft |
| Priority | Must |
| Milestone | M4 |
| Solves | P3, P4, G3 |
| Depends on | F03 |
| Last updated | 2026-12-13 |

## 1. Summary

During construction, team members post dated photos and notes from the site.
Updates are grouped by construction stage so the client sees verified progress
rather than a percentage someone typed in.

## 2. User stories

| ID | As a… | I want to… | So that… |
| --- | --- | --- | --- |
| US-1 | site supervisor | post photos and a note from my phone in under a minute | reporting does not slow down site work |
| US-2 | client | see dated photos per construction stage | I know the reported progress is real |

## 3. Functional requirements

| ID | Requirement | Priority |
| --- | --- | --- |
| SIT-001 | Team members must be able to post a site update on a started construction stage: date (default today, not in the future), note (≤ 2,000 characters) and 1–10 photos. | Must |
| SIT-002 | Photos must be resized and compressed on upload (NFR-PERF-005) and keep their capture date when the file provides one. | Must |
| SIT-003 | The client must see site updates grouped by construction stage, newest first, with photos that open full screen. | Must |
| SIT-004 | The poster and owners or admins must be able to edit an update's note and photos; every edit is recorded with time and editor, and the update shows `Diubah`. | Should |
| SIT-005 | Owners and admins must be able to hide an update posted by mistake with a reason; hidden updates disappear from the tracker but stay in the studio's history. | Should |
| SIT-006 | Uploads must survive a weak connection: photos upload one by one with progress, and a failed photo can be retried without losing the note. | Must |
| SIT-007 | Each construction stage should show the date of its latest update, and the dashboard flags active construction stages without an update for 7 days (F11). | Should |
| SIT-008 | Photos must have alt text derived from the update note (DESIGN.md §11). | Must |

## 4. Business rules

- Updates on non-construction stages use stage updates (STG-016); the data
  shape is the same.
- Site photos are visible only to the studio and the project's client
  (NFR-PRIV-004).

## 5. Acceptance criteria

**AC-F08-01 · Post from phone** (SIT-001, SIT-006)
- *Given* a member on a 360 px screen with a started construction stage
- *When* they add a note and 3 photos and one photo fails
- *Then* two photos are saved, the failed one offers `Coba lagi`, and the note is kept.

**AC-F08-02 · Grouped for the client** (SIT-003)
- *Given* updates on *Pekerjaan struktur* and *Pekerjaan arsitektur*
- *When* the client opens site progress
- *Then* updates appear under their stage, newest first.

**AC-F08-03 · Future date** (SIT-001)
- *When* a member picks tomorrow's date
- *Then* the save is refused with `Tanggal kabar tidak boleh setelah hari ini.`

## 6. Edge cases and errors

| Case | Expected behaviour |
| --- | --- |
| Stage not started | Post button disabled: `Mulai tahap ini dulu untuk menambah kabar lapangan.` |
| More than 10 photos | `Maksimal 10 foto per kabar.` |

## 7. Activity events

| Event | Client sees |
| --- | --- |
| `site_update.posted` | Yes |
| `site_update.edited` | Yes |
| `site_update.hidden` (reason) | No |

## 8. UI notes

- Mobile-first composer: big `Tambah foto` area, note field, `Kirim kabar`.
- After posting, offer the *Kabar lapangan* WhatsApp share (F10).

## 9. Out of scope

- Video uploads, live streams, GPS verification of photo location.
- Daily reports with labour counts and weather.

## 10. Open questions

None.

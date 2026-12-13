# F03 · Stages, templates and approvals

| Field | Value |
| --- | --- |
| Status | Draft |
| Priority | Must |
| Milestone | M1 |
| Solves | P2, P3, G2, G3, G4 |
| Depends on | F01, F02 |
| Last updated | 2026-12-13 |

## 1. Summary

Every project is an ordered list of stages copied from a studio template.
A stage can require the client's approval before later gated work starts.
Each approval is an immutable record of who approved what, when, and on which
design version. Team members post notes and photos on any stage.

## 2. User stories

| ID | As a… | I want to… | So that… |
| --- | --- | --- | --- |
| US-1 | studio owner | define my process once as a template | new projects start with the right stages |
| US-2 | studio owner | require client approval before moving on | nobody can later deny what was agreed |
| US-3 | client | approve a stage with one tap from my phone | I do not need to sign paper or write a long message |
| US-4 | team member | post a note and photos on a stage | the client sees what was done |

## 3. Functional requirements

### Templates

| ID | Requirement | Priority |
| --- | --- | --- |
| STG-001 | A new studio must receive a default template *Rumah tinggal* with: Survei lokasi, Konsep desain (design, gated), Desain 3D (design, gated, 3 revisions), Gambar kerja (gated), RAB (gated), Pekerjaan struktur (construction, gated), Pekerjaan arsitektur (construction, gated), Serah terima (gated). | Must |
| STG-002 | Owners and admins must be able to create, rename, reorder, duplicate and archive templates; each template stage has a name, kind (design, construction, other), *requires approval* flag and, for design stages, a default revision allowance (0–10). | Must |
| STG-003 | Changing a template must not change existing projects. | Must |

### Project stages

| ID | Requirement | Priority |
| --- | --- | --- |
| STG-004 | Owners and admins must be able to add, rename, reorder and remove **pending** stages of an active project; started or completed stages cannot be removed or reordered. | Must |
| STG-005 | Each stage must have an optional due date; a stage past its due date and not completed is flagged overdue. | Must |
| STG-006 | A stage must not start while any earlier approval-gated stage is not completed. Non-gated stages may run in parallel. | Must |
| STG-007 | Team members must be able to start a stage (pending → in progress), mark a non-gated stage done, and submit a gated non-design stage for approval (in progress → awaiting approval). | Must |
| STG-008 | Design stages enter *awaiting approval* by publishing a design version (F04), not by a separate submit. | Must |
| STG-009 | Any stage linked to an instalment must be approval-gated; the *requires approval* flag cannot be turned off while it is linked (D-004). | Must |
| STG-010 | A completed stage must not be reopened (D-006). | Must |

### Approvals

| ID | Requirement | Priority |
| --- | --- | --- |
| STG-011 | The client must be able to approve a stage awaiting approval from the tracker. Before confirming, the client sees a statement naming the stage (and version for design stages), e.g. `Saya menyetujui Desain 3D versi 3 untuk proyek Rumah tinggal Cempaka.` | Must |
| STG-012 | Each approval must record: stage, version (design stages), client, the exact statement shown, date and time, IP address and user agent. Approvals are immutable. | Must |
| STG-013 | The client must be able to request revision on a non-design gated stage with a required note; the stage returns to in progress. (Design stages use pins, F04.) | Must |
| STG-014 | Approving a stage must complete it, fill one reef segment, make the linked instalment due (F06) and allow later gated stages to start. | Must |
| STG-015 | Team members must never be able to approve on the client's behalf. | Must |

### Stage updates

| ID | Requirement | Priority |
| --- | --- | --- |
| STG-016 | Team members must be able to post an update on any stage: a note (≤ 2,000 characters) and up to 10 photos. Construction-stage updates are site updates (F08). | Must |
| STG-017 | Stage updates are visible to the client by default. | Must |

## 4. Business rules

- Stage kinds: `design` enables versions, pins and revision allowance (F04,
  F05); `construction` groups site updates (F08); `other` has neither.
- Completing a stage writes the completion time in WIB.
- The approval statement is stored as text, so later template or copy changes
  never alter what the client saw.

## 5. Acceptance criteria

**AC-F03-01 · Gate blocks next stage** (STG-006)
- *Given* stage 2 is gated and in progress, and stage 3 is pending
- *When* a member tries to start stage 3
- *Then* the server refuses with `Tahap ini bisa dimulai setelah "Konsep desain" disetujui klien.`

**AC-F03-02 · Approval record** (STG-011, STG-012, STG-014)
- *Given* a gated stage awaiting approval and a valid client session
- *When* the client confirms the approval statement
- *Then* one approval record with the statement, time, IP and user agent exists; the stage is completed; the linked instalment is due; a `stage.approved` event exists.

**AC-F03-03 · No approval on behalf** (STG-015)
- *Given* an owner logged in to the studio
- *When* they call the approval endpoint for their own project
- *Then* the server refuses with 403.

**AC-F03-04 · Template isolation** (STG-003)
- *Given* a project created from template T
- *When* the owner renames a stage in T
- *Then* the project's stages keep their original names.

**AC-F03-05 · Payment-linked gate** (STG-009)
- *Given* a stage linked to an instalment
- *When* an admin tries to turn off *requires approval*
- *Then* the change is refused with `Tahap ini terhubung ke termin pembayaran, jadi tetap perlu persetujuan klien.`

## 6. Edge cases and errors

| Case | Expected behaviour |
| --- | --- |
| Client approves twice (double tap, two tabs) | Second request is ignored; one approval record only. |
| Stage changed by the studio while the client has the approval screen open | Approval refused with `Tahap ini baru saja berubah. Muat ulang halaman untuk melihat versi terbaru.` |
| Project on hold | Approve and start actions are disabled with the hold reason. |

## 7. Activity events

| Event | Client sees |
| --- | --- |
| `stage.started` | Yes |
| `stage.submitted` (awaiting approval) | Yes |
| `stage.revision_requested` (note) | Yes |
| `stage.approved` (statement) | Yes |
| `stage.completed` (non-gated) | Yes |
| `stage.update_posted` | Yes |
| `stage.plan_changed` (added, removed, reordered) | Yes |

## 8. UI notes

- Stages render as the timeline step component (DESIGN.md §8).
- Client buttons: `Setujui tahap` (primary) and `Minta revisi` (outline). Toast:
  `Tahap disetujui`.
- The approval confirmation is a bottom sheet on phones showing the statement
  and `Setujui` / `Batal`.

## 9. Out of scope

- Stage weights for progress (equal weights, D-003).
- Electronic signatures with legal certification.

## 10. Open questions

None.

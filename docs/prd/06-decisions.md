# 06 · Decision log and open questions

| Field | Value |
| --- | --- |
| Status | Living document |
| Last updated | 2026-12-13 |

Each decision resolves an ambiguity or gap in OVERVIEW.md. Decisions are
proposed by default; the team marks them *Accepted* after review. Changing a
decision means adding a new one that supersedes it, not editing history.

---

## 1. Decisions

| ID | Decision | Why | Affects | Status |
| --- | --- | --- | --- | --- |
| D-001 | A studio is the existing `Team`; team roles map to owner (everything), admin (projects and money, no studio deletion or role changes), member (day-to-day work, no money). | Reuses the starter's tested teams, invitations and middleware; less code to explain. | F01, 03 | Proposed |
| D-002 | Project codes are `TRB-` plus 4 characters from a 31-character alphabet without 0, O, 1, I, L (≈ 923,000 combinations), unique across studios. | Matches DESIGN.md (`TRB-7K2M`); easy to read aloud and type; guessing is blocked by the WhatsApp-number check and rate limiting. Can grow to 5 characters later without breaking old codes. | F02, F09 | Accepted |
| D-003 | Progress = completed stages ÷ all stages, equal weight. | Matches the reef meter (`4 dari 7 tahap`); simple to explain and impossible to fudge. Weighted progress invites typed-in percentages, which is the P3 problem. | F02, F03 | Proposed |
| D-004 | Any stage that triggers an instalment must be approval-gated. | OVERVIEW says an instalment is due when its milestone is *approved by the client*; enforcing it keeps every payment request backed by a recorded approval (G4). | F03, F06 | Accepted |
| D-005 | Pins belong to the version they were placed on. On publishing a new version, done pins are linked to it as *answered in vN* and lock. | Model geometry changes between versions, so moving pins automatically would be wrong; linking keeps a clean chain from request to answer. | F04, F05 | Proposed |
| D-006 | Completed stages cannot be reopened. | Approvals and payments hang off completion; reopening would break the record. Mistakes become a new stage or a note. | F03 | Proposed |
| D-007 | A version uses one revision round when it answers at least one client pin that is not additional work. v1 never counts; versions answering no client pins are *Perbaikan dari studio* and do not count. | Puts OVERVIEW's "each new version that answers the client's pins uses one round" into a testable rule, and stops studios burning a client's rounds on their own fixes, visibly. | F05 | Accepted |
| D-008 | Flat-image review accepts JPG, PNG and WebP only. PDFs are exported to images by the studio. | Pinning on PDFs needs a PDF renderer dependency; images cover renders and floor plans. | F04 | Proposed |
| D-009 | On-time = completed on or before the target date in effect at completion. Every target change needs a reason, is visible to the client, and the profile shows the share of projects with extended targets. | Fair to legitimate extensions while keeping them transparent, so the metric cannot be quietly gamed. | F02, F12 | Proposed |
| D-010 | The studio profile is opt-in, owner-only, and shows completed projects as type, city and year only. | Clients' personal details are never shown (OVERVIEW); studios choose when to go public. | F12 | Proposed |
| D-011 | Client sessions last 30 days per device and project; rotating the code ends them. | Clients return often from WhatsApp; 30 days avoids re-entry while rotation gives the studio a kill switch. | F09 | Proposed |
| D-012 | 3D models are GLB only, ≤ 20 MB. | `<model-viewer>` loads GLB natively; one format keeps upload validation and support simple; the cap protects mid-range phones. | F04, 04 | Proposed |
| D-013 | The UI is Indonesian only; PRDs and code are in English. | Users are Indonesian UMKM and clients (DESIGN.md §10); English docs match the existing repository. | All | Proposed |
| D-014 | Cost visibility is a per-project setting (hidden, estimate only, estimate and actual), default estimate only. | Actual costs reveal margin; forcing them would stop studios using F07, which defeats its purpose. | F07 | Accepted |
| D-015 | Client pins are sent immediately; the first pin on the in-review version moves the stage back to in progress; the client may still approve, which withdraws open pins after confirmation. | No "forgot to submit" state; studio sees requests at once; client keeps final say. | F04 | Proposed |
| D-016 | One client per project in the MVP. | Keeps identity and approval rules simple; see OQ-005. | F02, F09 | Proposed |
| D-017 | Only owners and admins record, void or plan payments. | Money records need accountability; members still see them. | F06, 03 | Proposed |
| D-018 | Projects are never hard-deleted; they are cancelled with a reason. | Records of approvals and payments must survive (G2). | F02 | Proposed |
| D-019 | Charging additional work creates an instalment outside the project-value balance check, due on creation. | Keeps the agreed plan intact while making extra work visible and payable. | F05, F06 | Proposed |
| D-020 | The starter's personal team stays hidden: it never appears in the studio switcher or studio lists, and every user must create or join a separate studio before using projects. Resolves OQ-001. | Keeps studios as real businesses with their own identity; the personal team is a starter detail users should not see. | F01 | Accepted |
| D-021 | The app runs on the team's own VPS. Uploads go on the server's local disk in a private (non-public) folder, served through authorised routes. Database and uploads are backed up daily by cron. Resolves OQ-004. | Full control at low cost; no object-storage dependency. The team owns backups and uptime. | 04 (NFR-FILE, NFR-OPS), F04, F08 | Accepted |
| D-022 | Demo data is reset manually with one command that re-seeds only the demo studios; no scheduled reset. The team runs it before judging and before recording the video. Resolves OQ-003. | Simplest; no risk of data vanishing while a judge is mid-session. | F15 | Accepted |
| D-023 | UI voice: never "kamu"; phrase without a pronoun where possible, "Anda" when a sentence needs one. Studio sidebar: Beranda · Proyek · Template · Tim · Studio. Instalments are called *termin*. DESIGN.md updated to match. Resolves OQ-006. | One vocabulary across design, PRD and UI; polite for older clients; *termin* is the standard construction-contract term. | DESIGN.md, all features | Accepted |
| D-024 | One client per project stays for the MVP (D-016); a second client contact is revisited after the user interviews. Defers OQ-005. | Avoids identity and approval rules nobody has validated yet. | F02, F09 | Accepted |
| D-025 | Money is written `Rp125.000.000`, with no space after `Rp`, everywhere (UI, WhatsApp messages, history). DESIGN.md §4 updated to match. | Follows the Indonesian spelling guide (EYD) and NFR-L10N-002; one format on server and browser. | DESIGN.md, NFR-L10N-002 | Proposed |
| D-026 | An on-hold project still counts as late once its target date passes; only completed and cancelled projects are never late. Resolves OQ-008. | Putting a project on hold must not hide that it is behind schedule, so the record and the on-time rate stay honest (F02 §4). | 02 §4, F02, F11, F12 | Accepted |

## 2. Open questions

| ID | Question | Why it matters | Owner | Needed by |
| --- | --- | --- | --- | --- |
| OQ-001 | ~~Personal team~~ | Resolved by D-020. | — | — |
| OQ-002 | What are the competition dates (registration, submission, verification, final)? | Sets milestone dates in 05. | Team | Now |
| OQ-003 | ~~Demo reset mechanism~~ | Resolved by D-022. | — | — |
| OQ-004 | ~~Host and file storage~~ | Resolved by D-021. | — | — |
| OQ-005 | Should a project allow a second client contact (spouse, family member) with their own number, and can both approve? | Common in house projects; affects identity and approval rules. Deferred by D-024. | Team, validate in interviews | After MVP |
| OQ-006 | ~~DESIGN.md terms from another domain~~ | Resolved by D-023. | — | — |
| OQ-007 | Who runs the user interviews and survey (00 §9), and when? | Evidence gap noted in OVERVIEW §4; judges may ask. | Team | Before final |
| OQ-008 | ~~On-hold lateness~~ | Resolved by D-026. | — | — |

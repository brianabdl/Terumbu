# F13 · Activity history

| Field | Value |
| --- | --- |
| Status | Draft |
| Priority | Must |
| Milestone | M1 (grows with each feature) |
| Solves | P2, G2 |
| Depends on | — (every feature writes to it) |
| Last updated | 2026-12-13 |

## 1. Summary

Every important event in a project is written to an append-only history:
approvals, revision pins, new versions, payments, stage and plan changes. The
studio sees the full history; the client sees the client-visible part of their
own project. The history is the shared record that settles "what did we
agree?".

## 2. User stories

| ID | As a… | I want to… | So that… |
| --- | --- | --- | --- |
| US-1 | studio owner | point to a dated record of every decision | disputes end quickly |
| US-2 | client | see what happened in my project and when | I know nothing was changed behind my back |

## 3. Functional requirements

| ID | Requirement | Priority |
| --- | --- | --- |
| ACT-001 | The system must write an activity event for every event type listed in the feature PRDs' *Activity events* sections. | Must |
| ACT-002 | Each event must store: project, actor type (member, client, system), actor ID, event type, subject (the record it concerns), a data snapshot needed to render it later, and time (WIB). | Must |
| ACT-003 | Events must be append-only: no update or delete path exists in the application (NFR-SEC-009). | Must |
| ACT-004 | Events must render as a sentence in Indonesian from their snapshot, e.g. `Hendra menyetujui Desain 3D versi 3 · 12 Jan 2027, 14.05 WIB`, even if the subject later changes. | Must |
| ACT-005 | Each event type has a fixed client visibility (as listed per feature); the tracker shows only client-visible events of its project. | Must |
| ACT-006 | The history must show newest first, paginated by 25, with a filter by category: tahap, desain, pembayaran, lapangan, proyek. | Must |
| ACT-007 | Owners and admins should be able to export a project's history as a printable page (date, actor, event). | Could |
| ACT-008 | System events (e.g. `instalment.due`) must name *Sistem* as the actor. | Must |

## 4. Business rules

- Event type names use `noun.verb_past` (`stage.approved`). The catalogue is
  the union of the *Activity events* tables in F02–F12.
- Actor names in client-visible events show the team member's first name and
  role, never their email.

## 5. Acceptance criteria

**AC-F13-01 · Snapshot rendering** (ACT-004)
- *Given* an approval event for stage *Desain 3D*
- *When* the stage is later renamed *Desain 3D eksterior*
- *Then* the event still reads *Desain 3D*.

**AC-F13-02 · Client visibility** (ACT-005)
- *Given* events `payment.recorded` (client-visible) and `whatsapp.share_opened` (internal)
- *When* the client opens *Riwayat*
- *Then* only the payment event is in the page and its props.

**AC-F13-03 · Coverage** (ACT-001)
- *Given* the event catalogue
- *When* each action in the catalogue is performed in a feature test
- *Then* exactly one matching event is written.

## 6. Edge cases and errors

| Case | Expected behaviour |
| --- | --- |
| Actor user later removed from the studio | Event keeps the name from its snapshot. |

## 7. Activity events

Not applicable (this is the log).

## 8. UI notes

- Timeline per DESIGN.md §8 (timeline step), grouped by day.

## 9. Out of scope

- Studio-level audit log of settings changes (team changes are covered by the
  starter's invitation records).

## 10. Open questions

None.

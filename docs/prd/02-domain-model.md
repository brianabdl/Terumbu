# 02 · Domain model

| Field | Value |
| --- | --- |
| Status | Draft |
| Last updated | 2026-12-13 |

The vocabulary, entities, states and derived values every feature PRD relies
on. When a feature PRD and this page disagree, this page wins until the
conflict is resolved in [06-decisions.md](06-decisions.md).

---

## 1. Glossary

The Indonesian term is the one shown in the UI. Use it consistently, in
DESIGN.md as well as the product (D-023). Never use *pesanan*, *langkah*,
*penjual* or *pembeli*.

| English (docs, code) | Indonesian (UI) | Definition |
| --- | --- | --- |
| Studio | Studio | A business workspace: an architecture studio, interior studio or design-build contractor. Backed by the existing `Team` model. |
| Team member | Anggota tim | A registered user who belongs to a studio with a role (owner, admin, member). |
| Client | Klien | The person the project is built for. Has no account; identified by name and WhatsApp number. |
| Project | Proyek | One building job for one client, from survey to handover. |
| Project code | Kode proyek | Short, readable, unique identifier the client uses to open the tracker, e.g. `TRB-7K2M`. |
| Stage | Tahap | One step of a project (survey, concept, 3D design, construction stage, handover). |
| Stage template | Template tahap | A studio's reusable, ordered list of stages. |
| Approval-gated stage | Tahap perlu persetujuan | A stage that completes only when the client approves it. |
| Design stage | Tahap desain | A stage of kind `design`; it holds design versions and a revision allowance. |
| Design version | Versi desain | One uploaded design (3D model or image set) for a design stage, numbered v1, v2… |
| Revision pin | Pin revisi | A client's request fixed to a point on a model or image, with the camera view saved. |
| Revision round | Putaran revisi | One new version that answers client pins. Counted against the allowance. |
| Revision allowance | Jatah revisi | Agreed number of revision rounds for a design stage. |
| Additional work | Pekerjaan tambahan | A revision request made after the allowance is used up. |
| Approval | Persetujuan | The client's recorded decision to accept a stage (and, for design stages, a specific version). |
| Payment plan | Rencana pembayaran | The ordered instalments that add up to the project value. |
| Instalment | Termin | One planned payment, tied to a milestone stage or to project start. |
| Payment | Pembayaran | A recorded receipt of money against an instalment. Never deleted; voided with a reason. |
| Cost item | Item biaya | One work item of the cost estimate with estimated and actual amounts. |
| Site update | Kabar lapangan | Dated photos and a note from the site, linked to a stage. |
| Activity event | Riwayat | An append-only record of something important that happened in a project. |
| Tracker | Lacak proyek | The client's read-and-respond view of their project. |
| Track record | Rekam jejak | A studio's public profile computed from its project data. |

## 2. Entities

```mermaid
erDiagram
    STUDIO ||--o{ MEMBERSHIP : has
    USER ||--o{ MEMBERSHIP : has
    STUDIO ||--o{ STAGE_TEMPLATE : owns
    STAGE_TEMPLATE ||--|{ TEMPLATE_STAGE : lists
    STUDIO ||--o{ CLIENT : serves
    STUDIO ||--o{ PROJECT : runs
    CLIENT ||--o{ PROJECT : commissions
    PROJECT ||--|{ STAGE : has
    STAGE ||--o{ DESIGN_VERSION : "design stages only"
    DESIGN_VERSION ||--o{ REVISION_PIN : receives
    REVISION_PIN ||--o{ PIN_MESSAGE : discusses
    STAGE ||--o{ APPROVAL : records
    PROJECT ||--|{ INSTALMENT : plans
    STAGE ||--o| INSTALMENT : triggers
    INSTALMENT ||--o{ PAYMENT : receives
    PROJECT ||--o{ COST_ITEM : estimates
    STAGE ||--o{ SITE_UPDATE : collects
    PROJECT ||--o{ ACTIVITY_EVENT : logs
    STUDIO ||--o| STUDIO_PROFILE : publishes
```

| Entity | Key attributes | Notes |
| --- | --- | --- |
| Studio | name, slug, logo, category, city, WhatsApp number | Existing `Team`. Category: architecture, interior, design-build, contractor. |
| Membership | studio, user, role | Existing `team_members` with `TeamRole` (owner, admin, member). |
| Client | studio, name, WhatsApp number (E.164) | Unique per studio by WhatsApp number; reused across that studio's projects. |
| Stage template | studio, name, ordered template stages | Each template stage: name, kind, requires approval, default revision allowance. |
| Project | studio, client, code, title, type, location (address, city), value, start date, target date, status, cancel reason, cost visibility | Type: new house, renovation, interior, other. |
| Stage | project, position, name, kind, requires approval, status, due date, started at, completed at | Copied from the template at project creation; editable per project. Kind: design, construction, other. |
| Design version | stage, number, kind (model or images), files, change note, status, counts as round, published at | Model: one GLB. Images: one or more JPG/PNG/WebP. |
| Revision pin | version, author (client or member), position and normal (model) or x/y (image), camera view, note, reference photo, status, decline reason, additional-work flag and outcome | Camera view: orbit, target, field of view (model) or zoom and pan (image). |
| Pin message | pin, author, body, attachment | The discussion thread under a pin. |
| Approval | stage, version (design stages), client, statement text shown, decided at, IP, user agent | Immutable. |
| Instalment | project, position, label, amount, trigger (project start or stage), payment term days, kind (planned or additional work), cancelled at, cancel reason | |
| Payment | instalment, amount, paid on, method, reference, proof image, recorded by, voided at, voided by, void reason | Never deleted. |
| Cost item | project, category, description, estimated amount, actual amount | |
| Site update | stage, posted by, happened on, note, photos | |
| Activity event | project, actor (member, client or system), type, subject, data, occurred at | Append-only. |
| Studio profile | studio, published, public headline, public project entries | Metrics are computed, never typed in. |

## 3. State machines

### 3.1 Project

```mermaid
stateDiagram-v2
    [*] --> active : created
    active --> on_hold : put on hold (reason)
    on_hold --> active : resume
    active --> completed : last stage completed
    active --> cancelled : cancel (reason)
    on_hold --> cancelled : cancel (reason)
    completed --> [*]
    cancelled --> [*]
```

- `completed` is reached automatically when every stage is completed; it is
  never set by hand.
- `completed` and `cancelled` are terminal and read-only, except adding pin
  messages and viewing.
- **Late** is a derived flag, not a status (see §4).

### 3.2 Stage

```mermaid
stateDiagram-v2
    [*] --> pending
    pending --> in_progress : start (earlier gated stages done)
    in_progress --> awaiting_approval : submit for approval (gated) / publish version (design)
    awaiting_approval --> in_progress : client requests revision / places first pin
    awaiting_approval --> completed : client approves
    in_progress --> completed : mark done (not gated) / client approves in-review version (design)
    completed --> [*]
```

- A stage cannot start while any earlier approval-gated stage is not
  `completed` (STG-006). Non-gated stages may overlap.
- A design stage enters `awaiting_approval` when a version is published and
  returns to `in_progress` as soon as the client places the first pin on that
  version. The client can still approve the in-review version while it is
  `in_progress` (DRV-024).
- A completed stage cannot be reopened (D-006). Mistakes are handled with a new
  stage or a note.

### 3.3 Design version

```mermaid
stateDiagram-v2
    [*] --> draft : uploaded
    draft --> in_review : publish
    in_review --> superseded : newer version published
    in_review --> approved : client approves stage
    superseded --> [*]
    approved --> [*]
```

Only one version per stage can be `in_review`. Drafts are visible to the team
only.

### 3.4 Revision pin

```mermaid
stateDiagram-v2
    [*] --> open : client places pin
    open --> in_progress : studio starts
    open --> done : studio marks done
    in_progress --> done : studio marks done
    open --> declined : studio declines (reason)
    in_progress --> declined : studio declines (reason)
    done --> open : client reopens (before next version)
    declined --> open : client reopens (before next version)
    open --> withdrawn : client withdraws / approves anyway
    in_progress --> withdrawn : client approves anyway
```

- When a new version is published, every `done` pin from earlier versions is
  linked to it as *answered in vN* and can no longer be reopened (D-005).
- Approving a version while pins are still `open` or `in_progress` withdraws
  them, after the client confirms (DRV-024).
- An additional-work pin also carries an outcome: `pending`, `charged`,
  `waived` or `declined` (F05).

### 3.5 Instalment (derived, not stored)

| Status | Rule |
| --- | --- |
| `scheduled` | Trigger not reached (linked stage not completed). |
| `due` | Trigger reached, unpaid balance > 0, today ≤ due date. |
| `overdue` | Trigger reached, unpaid balance > 0, today > due date. |
| `partially_paid` | Paid > 0 and unpaid balance > 0 (shown together with due or overdue). |
| `paid` | Unpaid balance = 0. |
| `cancelled` | Cancelled with a reason (only before any valid payment). |

Due date = trigger date + payment term days (default 7). Paid = sum of
non-voided payments.

## 4. Derived values

| Value | Definition |
| --- | --- |
| Project progress | Completed stages ÷ all stages, shown as the reef meter `4 dari 7 tahap` (DESIGN.md §6). Equal weight per stage (D-003). |
| Project late | Status `active` or `on_hold` and today (WIB) > target date (D-026). |
| Stage overdue | Status not `completed`, has a due date, and today > due date. |
| Rounds used | Published versions of the stage with `counts as round = true`. |
| Rounds left | max(0, allowance − rounds used). |
| Paid / due / remaining | Paid = sum of non-voided payments. Due = unpaid balance of `due` and `overdue` instalments. Remaining = plan total − paid. |
| Plan total | Sum of non-cancelled instalments = project value + charged additional work. |
| Cost variance | Actual − estimated, per item and in total, only when actual is set. |
| On-time completion | A completed project whose completion date ≤ its target date in effect at completion (D-009). |

## 5. Invariants

These must hold at all times and are covered by tests.

1. A gated stage is `completed` only with exactly one approval record.
2. Approval, payment and activity records are never updated or deleted; they
   are only appended or voided.
3. Planned instalments add up to the project value whenever the payment plan is
   saved (PAY-003).
4. A payment never exceeds its instalment's unpaid balance.
5. Every record belongs to exactly one studio; no query returns another
   studio's data.
6. Project codes are unique across all studios.

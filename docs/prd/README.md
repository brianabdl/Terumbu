# Terumbu PRD system

This folder is the single source of truth for **what** Terumbu does and **why**.
It turns [OVERVIEW.md](../../OVERVIEW.md) (the pitch) into requirements that
can be built, tested and demoed. Visual rules live in
[DESIGN.md](../../DESIGN.md); code conventions live in `AGENTS.md` and
`.ai/rules`.

Read this page first. It explains how the documents fit together and the
conventions every document follows.

---

## 1. Document map

| # | Document | Answers |
| --- | --- | --- |
| 00 | [Product PRD](00-product.md) | Vision, problems, goals, non-goals, success metrics, scope, risks |
| 01 | [Personas and journeys](01-personas-and-journeys.md) | Who uses Terumbu and the end-to-end flows we must support |
| 02 | [Domain model](02-domain-model.md) | Glossary (English and Indonesian UI terms), entities, state machines, derived values |
| 03 | [Roles and permissions](03-roles-and-permissions.md) | Who can do what, for every role, including the client and visitors |
| 04 | [Non-functional requirements](04-non-functional.md) | Performance, security, privacy, accessibility, localisation, files, hosting |
| 05 | [Release plan and traceability](05-release-plan.md) | Milestones, MVP cut line, problem-to-feature-to-metric matrix, competition checklist |
| 06 | [Decision log and open questions](06-decisions.md) | Every product decision that resolves an ambiguity in OVERVIEW.md, plus what is still open |
| — | [Feature PRD template](_template.md) | Copy this to start a new feature PRD |

### Feature PRDs

| ID | Feature | Priority | Milestone |
| --- | --- | --- | --- |
| [F01](features/F01-studio-workspace.md) | Studio workspace and team | Must | M1 |
| [F02](features/F02-projects.md) | Projects | Must | M1 |
| [F03](features/F03-stages-and-approvals.md) | Stages, templates and approvals | Must | M1 |
| [F04](features/F04-design-review.md) | 3D design review and revision pins (headline) | Must | M3 |
| [F05](features/F05-revision-allowance.md) | Revision allowance | Must | M3 |
| [F06](features/F06-payments.md) | Payments (records only) | Must | M4 |
| [F07](features/F07-cost-estimate.md) | Cost estimate | Should | M4 |
| [F08](features/F08-site-progress.md) | Site progress | Must | M4 |
| [F09](features/F09-client-tracker.md) | Client tracker | Must | M2 |
| [F10](features/F10-whatsapp-sharing.md) | WhatsApp sharing | Must | M2 |
| [F11](features/F11-dashboard.md) | Studio dashboard | Must | M5 |
| [F12](features/F12-track-record.md) | Verified studio track record | Should | M5 |
| [F13](features/F13-activity-history.md) | Activity history | Must | M1 |
| [F14](features/F14-public-pages.md) | Public pages and landing demo | Must | M5 |
| [F15](features/F15-demo-content.md) | Demo content and judge access | Must | M5 |

---

## 2. Conventions

### 2.1 Requirement IDs

Every requirement has a stable ID: `<PREFIX>-<NNN>`. IDs are never reused or
renumbered. A removed requirement keeps its row with status `Dropped`.

| Prefix | Area | Prefix | Area |
| --- | --- | --- | --- |
| `WSP` | Studio workspace | `TRK` | Client tracker |
| `PRJ` | Projects | `WAS` | WhatsApp sharing |
| `STG` | Stages and approvals | `DSH` | Dashboard |
| `DRV` | Design review and pins | `REP` | Track record |
| `RVA` | Revision allowance | `ACT` | Activity history |
| `PAY` | Payments | `PUB` | Public pages |
| `CST` | Cost estimate | `DEM` | Demo content |
| `SIT` | Site progress | `NFR-*` | Non-functional (see 04) |

Other stable IDs: problems `P1`–`P5` and goals `G1`–`G5` (00), personas
`PER-*` (01), journeys `J1`–`J6` (01), decisions `D-NNN` and open questions
`OQ-NNN` (06), acceptance criteria `AC-<feature>-NN` inside each feature PRD.

Reference requirement IDs in commit bodies, PR descriptions and test names
(`it('blocks the next stage until approval (STG-006)')`) so behaviour can be
traced back to its requirement.

### 2.2 Priority (MoSCoW, measured against the competition MVP)

| Priority | Meaning |
| --- | --- |
| **Must** | Without it the demo fails or a stated problem goes unsolved. Ships in the MVP. |
| **Should** | Important and expected by judges, but the demo still works without it. Ships if time allows, before any Could. |
| **Could** | Nice to have. Build only after every Must and Should is done. |
| **Won't (now)** | Explicitly out of scope for this release. Listed so nobody builds it by accident. |

### 2.3 Document status

`Draft` → `In review` → `Approved` → `Built` → `Verified`.
A PRD becomes `Approved` when the team agrees on it; `Built` when every Must is
merged; `Verified` when every acceptance criterion passes in a feature test or
a recorded manual check.

### 2.4 Writing rules

- Requirements use **must** (mandatory) or **should** (preferred). Avoid "can",
  "may" and "etc." in requirements.
- One behaviour per requirement, testable on its own.
- Acceptance criteria use *Given / When / Then*.
- UI copy examples are in Indonesian, following DESIGN.md §10. Everything else
  is in English.
- Money is in rupiah, stored as whole numbers. Dates and times are in WIB
  (Asia/Jakarta).
- Describe behaviour, not implementation. Implementation notes are allowed in a
  clearly labelled *Implementation notes* section when they record a constraint
  the team has already agreed on.

---

## 3. Workflow

1. **New feature:** copy [_template.md](_template.md) to
   `features/Fxx-short-name.md`, take the next free ID, add a row to the
   feature table above and to [05-release-plan.md](05-release-plan.md).
2. **Ambiguity found while building:** do not guess in code. Add an `OQ-NNN`
   to [06-decisions.md](06-decisions.md); when it is settled, turn it into a
   `D-NNN` and update the affected requirements in the same commit.
3. **Scope change:** change the priority in the feature PRD and in the release
   plan together. Never delete a requirement; mark it `Dropped` with a reason.
4. **Before a PR:** check the PR covers the requirement IDs it claims and that
   each acceptance criterion has a test or a written manual check.
5. **Before submission:** run the competition checklist in
   [05-release-plan.md §5](05-release-plan.md#5-competition-checklist).

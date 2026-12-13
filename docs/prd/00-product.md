# 00 · Product PRD: Terumbu

| Field | Value |
| --- | --- |
| Status | Draft |
| Source | [OVERVIEW.md](../../OVERVIEW.md) |
| Last updated | 2026-12-13 |
| Release | Techcomfest 2027 MVP (Web Application category) |

---

## 1. Summary

Terumbu is a transparent project workspace for small architecture studios,
interior studios and design-build contractors in Indonesia. It follows one
building project from first sketch to handover and shares every stage, design
version, revision, approval, payment and site photo with the client in one
place.

The client needs no account. They open their project from a WhatsApp link with
a project code and their WhatsApp number, review the design on an interactive
3D model, and tap the exact spot they want changed.

**Sub-theme:** 2, Economy and Digital Empowerment (UMKM, creative economy).
**SDG:** 8, Decent Work and Economic Growth.

## 2. Vision

> Every small studio in Indonesia can show a client exactly where their project
> is, what was agreed and what was paid, and can prove its track record with
> real data.

The reef metaphor drives both product and brand: a building and a studio's
reputation grow one small, recorded step at a time.

## 3. Problems

| ID | Problem | Who feels it | Evidence (OVERVIEW §4) |
| --- | --- | --- | --- |
| P1 | **Endless, vague revisions.** Clients ask for changes like "make the front look different"; studios redo work without a record and lose margin. | Studio | Design changes caused 56.5% of cost overruns and 40% of delays at an Indonesian contractor (Ramadhan 2025); 5–40% overruns elsewhere (Yap 2017, Aslam 2019). |
| P2 | **Approvals are not recorded.** Decisions happen in chats and calls; later nobody can prove what was agreed. | Both | Slow or unrecorded drawing approvals cause disputes and claims in Indonesia (Putra 2025, Maryan 2026); 35.2% of one owner's contracts ended in dispute (Barnado 2024). |
| P3 | **Progress is not transparent.** Clients cannot see what is happening on site; reported progress does not always match reality. | Client | Cikarang house project recovered once progress was verified and documented (Ramadhansyah 2026). |
| P4 | **Payments get disputed.** Clients question instalments when they cannot see what was finished. | Studio | Small contractors are the most exposed to late payment (Peters 2019, Preisz 2025). |
| P5 | **Small studios cannot prove their track record.** | Studio | Market observation; to be validated in user research (§9). |

## 4. Goals

| ID | Goal | Solves | Primary features |
| --- | --- | --- | --- |
| G1 | Make every revision request precise, recorded and limited. | P1 | F04, F05 |
| G2 | Give every approval and payment a shared, tamper-evident record. | P2, P4 | F03, F06, F13 |
| G3 | Let the client see the project's real state at any time from a phone. | P3 | F08, F09, F10 |
| G4 | Tie money to verified milestones so instalments are not disputed. | P4 | F03, F06, F07 |
| G5 | Turn project records into a verified public track record. | P5 | F12 |

## 5. Non-goals (this release)

- **Processing real money.** Terumbu records payments; it never moves funds,
  stores card data or connects to a payment gateway.
- **CAD or BIM editing.** Studios model in their own tools and upload exports.
- **Sending WhatsApp messages automatically.** Terumbu prepares a message; a
  person sends it (no WhatsApp Business API).
- **Client accounts and passwords.** Clients use project code plus WhatsApp
  number.
- **Procurement, inventory, payroll, timesheets or accounting.**
- **Marketplace or lead generation** between studios and new clients.
- **Native mobile apps.** Mobile web only.
- **Languages other than Indonesian** in the UI.

## 6. Target users

Summary only; full personas in [01-personas-and-journeys.md](01-personas-and-journeys.md).

| Persona | Role in Terumbu | Device |
| --- | --- | --- |
| Studio owner | Runs projects, money and the studio profile | Laptop and mid-range Android |
| Studio team member | Uploads designs, answers pins, posts site updates | Android on site, laptop in studio |
| Client (homeowner) | Follows the project, reviews designs, approves stages | Phone, arrives from WhatsApp |
| Visitor (prospective studio, client or lender) | Reads the landing page, tries the 3D demo, views studio profiles | Any |
| Competition judge | Explores every feature with demo accounts in minutes | Laptop |

## 7. Success metrics

### 7.1 Product metrics (pilot with real studios)

| Metric | Definition | Target | Goal |
| --- | --- | --- | --- |
| Precise revision share | Revision requests placed as a pin (with location) ÷ all revision requests | ≥ 80% | G1 |
| Within-allowance approvals | Design stages approved without additional-work pins ÷ approved design stages | ≥ 75% | G1 |
| Approval latency | Median days from a version being published to the client's decision | ≤ 3 days | G2 |
| Recorded approvals | Stage completions with a client approval record ÷ stage completions that require one | 100% (system invariant) | G2 |
| Tracker reach | Clients who open the tracker within 48 h of a WhatsApp share ÷ shares | ≥ 70% | G3 |
| Weekly site visibility | Construction weeks with at least one site update ÷ construction weeks | ≥ 80% | G3 |
| On-term payments | Instalments paid within their payment term ÷ instalments that fell due | Baseline in pilot, then +20% | G4 |
| Payment corrections | Voided payments ÷ recorded payments | ≤ 5% | G4 |
| Public profiles | Studios with ≥ 1 completed project that publish their profile | ≥ 50% | G5 |
| Activation | New studios that create a project and share the tracker within 24 h of sign-up | ≥ 60% | All |

These metrics are computed from data Terumbu already records (see
[F13](features/F13-activity-history.md)); no third-party analytics are needed.

### 7.2 Competition success criteria

- A judge completes the core demo path (J6 in 01) in **under 5 minutes** with
  no help.
- Every Must requirement works on the public host with seeded demo data.
- Every item in the competition checklist ([05 §5](05-release-plan.md#5-competition-checklist)) is ticked.
- Every team member can explain any part of the code.

## 8. Scope

### 8.1 In scope (MVP)

All **Must** requirements in F01–F15. Shoulds ship in priority order once all
Musts are verified. The cut line and milestones are in
[05-release-plan.md](05-release-plan.md).

### 8.2 Core loop the MVP must prove

```
Studio creates project ─▶ shares tracker on WhatsApp ─▶ client opens on phone
      ▲                                                        │
      │                                                        ▼
Studio publishes new version ◀── studio answers pins ◀── client taps model, leaves pins
      │
      ▼
Client approves design ─▶ instalment falls due ─▶ studio records payment
      │
      ▼
Construction stages with site photos ─▶ handover ─▶ project counts toward track record
```

## 9. Assumptions and validation

| ID | Assumption | Risk if wrong | How we validate |
| --- | --- | --- | --- |
| A1 | Small studios already share renders and 3D exports (glTF/GLB) or can export them from SketchUp, Blender or Revit. | Headline feature unused. | Interview 5 studios; check which tools they use and whether they can export GLB. |
| A2 | Clients accept a project code plus WhatsApp number as enough to open their project. | Clients forget codes or feel it is unsafe. | Usability test with 5 clients; measure first-try success. |
| A3 | Studios agree a revision allowance with clients up front. | F05 feels hostile. | Interview studios about current contracts. |
| A4 | Studios are willing to show payment status to clients. | F06 left empty. | Interview; make visibility explicit per project. |
| A5 | Studios will publish a profile built only from real data. | F12 unused. | Ask in interviews; keep it opt-in. |

OVERVIEW §4 "Gaps" notes most evidence covers large or government projects.
Present overseas figures as global patterns and run a short survey (target:
5 studios or contractors, 10 clients) before the final presentation.

## 10. Risks

| Risk | Impact | Likelihood | Mitigation |
| --- | --- | --- | --- |
| 3D models too heavy for mid-range phones | Headline feature fails on the client's device | Medium | GLB-only, size cap, compression guidance, poster image while loading, image-pin fallback ([NFR-PERF](04-non-functional.md)). |
| Weak client identity (code + phone number) | Someone else opens a project | Low | Unguessable codes, rate limiting, identical errors, studio can rotate the code ([F09](features/F09-client-tracker.md)). |
| Approvals carry little legal weight | Disputes still happen | Medium | Immutable approval record with version, time and statement shown to the client; exportable history. Position as a shared record, not a legal signature. |
| Scope too large for the competition timeline | Unfinished demo | High | MoSCoW cut line, milestone order puts the core loop first ([05](05-release-plan.md)). |
| Team cannot explain AI-assisted code | Disqualification risk in verification | Medium | Simple code, no unjustified dependencies, code walkthroughs per milestone (`.ai/rules/general.md`). |
| Personal data exposure | Breach of UU PDP No. 27/2022 and trust | Low | Private file storage, per-studio authorisation, no client data on public pages ([NFR-PRIV](04-non-functional.md)). |

## 11. Dependencies and constraints

- Built on the existing Laravel, Inertia (React) and Fortify starter. Studios
  map to the existing `Team` model and its owner, admin and member roles
  (D-001); the starter's personal team stays hidden (D-020).
- Hosted on the team's own VPS, with uploads on private local disk (D-021).
- 3D display uses `<model-viewer>` with team-made assets (DESIGN.md §12).
- One public monorepo; publicly hosted; no templates or site builders
  (`.ai/rules/general.md`).
- All icons, fonts, photos and models are own work or properly licensed.

## 12. Glossary

See [02-domain-model.md §1](02-domain-model.md#1-glossary).

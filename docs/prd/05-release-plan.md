# 05 · Release plan and traceability

| Field | Value |
| --- | --- |
| Status | Draft |
| Last updated | 2026-12-13 |

Milestone dates are blank until the competition timeline is confirmed
(OQ-002). Order matters more than dates: each milestone leaves the app
deployable and demoable.

---

## 1. Milestones

| Milestone | Goal | Features (Must unless noted) | Exit criteria |
| --- | --- | --- | --- |
| **M0 · Foundation** (done) | Auth, teams, landing page, design system | Starter auth and teams, landing (F14 partial), DESIGN.md | Runs locally; auth tests green. Not deployed yet (first deploy in M6) |
| **M1 · Projects core** | A studio can run a project through its stages | F01, F02, F03, F13 (events for these) | J1 and J2 steps 1–2 pass; AC-F01–F03 and AC-F13-01/02 tested |
| **M2 · Client in the loop** | The client opens the project from WhatsApp | F09, F10 | J2 passes end to end on a real phone via WhatsApp (against the local app over the local network or a tunnel until M6) |
| **M3 · Headline: design review** | Pins, versions, approvals, allowance | F04, F05 | J3 passes on the reference device; NFR-PERF-003 met with the demo house |
| **M4 · Money and site** | Payments, costs, site photos | F06, F08, F07 (Should) | J4 and J5 pass |
| **M5 · Insight and showcase** | Dashboard, public pages, demo data | F11, F14, F15, F12 (Should) | J6 under 5 minutes by someone outside the team |
| **M6 · Hardening and submission** | Quality, first public deploy and competition deliverables | NFR audit, Shoulds by priority, first VPS deploy over HTTPS with backups (NFR-OPS-001/002), demo video | App live on the VPS; J2 and J6 pass on the hosted app; competition checklist (§5) fully ticked |

### MVP cut line

Everything marked **Must** in F01–F15 and in 04 is the MVP. If time runs short,
drop in this order (last first): Could items → F07 (cost estimate) → F12
(track record) → other Shoulds. Never drop: F04 pins with saved views, recorded
approvals, payment records with void, client tracker, demo data.

## 2. Requirement counts

| Feature | Must | Should | Could |
| --- | --- | --- | --- |
| F01 Studio workspace | 10 | 1 | 0 |
| F02 Projects | 15 | 2 | 0 |
| F03 Stages and approvals | 17 | 0 | 0 |
| F04 Design review | 22 | 7 | 1 |
| F05 Revision allowance | 10 | 2 | 0 |
| F06 Payments | 14 | 2 | 1 |
| F07 Cost estimate | 5 | 1 | 1 |
| F08 Site progress | 5 | 3 | 0 |
| F09 Client tracker | 13 | 2 | 1 |
| F10 WhatsApp sharing | 5 | 2 | 0 |
| F11 Dashboard | 6 | 2 | 0 |
| F12 Track record | 7 | 3 | 0 |
| F13 Activity history | 7 | 0 | 1 |
| F14 Public pages | 8 | 2 | 0 |
| F15 Demo content | 9 | 1 | 0 |

Keep this table in sync when priorities change.

## 3. Traceability: problem → goal → features → metrics

| Problem | Goal | Features | Key requirements | Metrics (00 §7.1) |
| --- | --- | --- | --- | --- |
| P1 Vague, endless revisions | G1 | F04, F05 | DRV-011, DRV-012, DRV-016, DRV-018, RVA-003, RVA-007, RVA-008 | Precise revision share; within-allowance approvals |
| P2 Approvals not recorded | G2 | F03, F04, F13 | STG-011, STG-012, DRV-024, ACT-003, ACT-004 | Recorded approvals; approval latency |
| P3 Progress not transparent | G3 | F02, F08, F09, F10 | PRJ-007, SIT-001, SIT-003, TRK-007, TRK-009, WAS-002 | Tracker reach; weekly site visibility |
| P4 Payments disputed | G4 | F03, F06, F07 | STG-009, PAY-006, PAY-009, PAY-011, CST-005 | On-term payments; payment corrections |
| P5 No provable track record | G5 | F12 | REP-003, REP-006, REP-007 | Public profiles |

## 4. Journey coverage

| Journey | Features | Milestone where it first passes |
| --- | --- | --- |
| J1 Studio onboarding | F01, F03 | M1 |
| J2 Start a project, bring the client in | F02, F03, F05, F06, F09, F10 | M2 (payment plan step in M4) |
| J3 Design review loop | F03, F04, F05, F10, F13 | M3 |
| J4 Payment milestone | F06, F09, F10 | M4 |
| J5 Construction and handover | F02, F03, F07, F08, F12 | M4 (track record in M5) |
| J6 Judge demo path | F04, F05, F06, F07, F08, F09, F11, F12, F14, F15 | M5 |

## 5. Competition checklist

Mirrors OVERVIEW.md §5, with where each item is ensured.

| Item | Ensured by | Done |
| --- | --- | --- |
| Original idea, code and design; no templates or site builders | `.ai/rules/general.md`; DESIGN.md | [ ] |
| Fits Sub-theme 2; problem and impact visible in the app | PUB-001, PUB-002, F12 | [ ] |
| No SARA, pornography or promotional content; fictional studios only | F15 §4, PUB-010, DEM-009 | [ ] |
| Own or licensed icons, logo, fonts, photos and 3D models | DESIGN.md §12, `.ai/rules/public.md`, F14 §4 | [ ] |
| Privacy notice and consent wherever personal data is entered | PUB-005, PRJ-006, TRK-006, NFR-PRIV-001/002 | [ ] |
| Publicly hosted, with demo accounts for judges | NFR-OPS-001, F15, PUB-006 | [ ] |
| Public GitHub repository holding the whole app | `.ai/rules/general.md` (single monorepo) | [ ] |
| Demo video on Google Drive with viewer access | M6; follows J6 | [ ] |
| Every team member can explain every part of the code | NFR-MAINT-002, code walkthrough per milestone | [ ] |

## 6. Definition of done (per requirement)

1. Behaviour matches the requirement and its acceptance criteria.
2. Server-side behaviour has Pest feature tests, including forbidden roles.
3. UI follows DESIGN.md and the glossary; copy in Indonesian.
4. Activity events written as listed in the feature PRD.
5. Pint passes; no new dependency without a written reason.
6. Works at 360 px wide and in the WhatsApp in-app browser where relevant.
7. Seed data updated if the feature adds a new state (F15).

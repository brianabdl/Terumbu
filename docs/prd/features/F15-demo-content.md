# F15 · Demo content and judge access

| Field | Value |
| --- | --- |
| Status | Draft |
| Priority | Must |
| Milestone | M5 |
| Solves | Competition success criteria (00 §7.2) |
| Depends on | All features |
| Last updated | 2026-12-13 |

## 1. Summary

Fictional studios, clients and projects in every state, including the demo
house model with pins across several versions, so judges can see every feature
without creating data. Demo logins and tracker codes are shown on screen.

## 2. User stories

| ID | As a… | I want to… | So that… |
| --- | --- | --- | --- |
| US-1 | judge | log in as a studio owner with one click or a shown password | I skip registration |
| US-2 | judge | open a tracker in each interesting state | I see the client experience end to end |
| US-3 | team | reset the demo to a known state | the video and the judging start clean |

## 3. Functional requirements

| ID | Requirement | Priority |
| --- | --- | --- |
| DEM-001 | One seeder command must create all demo data on a fresh database (NFR-OPS-005). | Must |
| DEM-002 | Demo data must include the studio *Studio Ruang Lapang* (Malang, architecture) with an owner, an admin and a member account, plus a second studio to show studio isolation. | Must |
| DEM-003 | The main studio must have projects covering at least: (a) just created, nothing shared; (b) design v2 awaiting review with open, in-progress, done and declined pins; (c) revision allowance used up with a pending additional-work pin; (d) under construction with site updates, cost estimate with actuals, a paid, a due and an overdue instalment, and one voided payment; (e) late; (f) on hold; (g) completed; (h) cancelled with a reason. | Must |
| DEM-004 | Project (b) must use the team-made demo house GLB with at least two versions and pins with saved camera views. | Must |
| DEM-005 | The main studio must have a published profile with at least 3 completed projects so every metric shows (REP-004). | Should |
| DEM-006 | Demo credentials and tracker codes (with their client numbers) must be listed in the *Coba demo* panel (PUB-006) and in the submission documents. | Must |
| DEM-007 | Demo data must be fixed (same codes, names and numbers on every seed) so documents and the demo video stay valid. | Must |
| DEM-008 | One command must reset the demo studios to their seeded state without touching non-demo studios; the team runs it before judging and before recording the video (D-022). | Must |
| DEM-009 | All demo names, numbers and addresses must be clearly fictional; phone numbers use a reserved-looking pattern (`+62 812-0000-00xx`). | Must |
| DEM-010 | Demo studios and their profiles must be labelled `Studio contoh` (REP-009). | Must |

## 4. Business rules

- Demo mode is a configuration flag; it controls the *Coba demo* panel. The
  reset command refuses to run when demo mode is off.
- Demo accounts must not be able to change their password or email or delete
  the studio, so the next judge finds them working.
- Sample data must contain no SARA, pornographic, promotional or unlawful
  content (`.ai/rules/seeders.md`), and no real businesses or people.

## 5. Acceptance criteria

**AC-F15-01 · Every state present** (DEM-003)
- *Given* a fresh seed
- *Then* a project exists for each state (a)–(h) and each opens without errors in the studio view and the tracker.

**AC-F15-02 · Stable codes** (DEM-007)
- *Given* two fresh seeds
- *Then* the demo project codes and credentials are identical.

**AC-F15-03 · Locked demo accounts** (§4)
- *Given* the demo owner account
- *When* it tries to change its password
- *Then* the request is refused with `Akun demo tidak bisa diubah.`

## 6. Edge cases and errors

| Case | Expected behaviour |
| --- | --- |
| Two judges use the same demo account at once | Both work; the team runs the reset command between judging sessions. |

## 7. Activity events

Seeded projects must include realistic history for every event type they
involve.

## 8. UI notes

- The *Coba demo* panel lists: role, email, password, and for trackers: state,
  code, WhatsApp number, with copy buttons.

## 9. Out of scope

- Self-service sandbox studios per visitor.

## 10. Open questions

None (OQ-003 resolved by D-022).

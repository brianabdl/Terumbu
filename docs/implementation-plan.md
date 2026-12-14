# Terumbu implementation plan

| Field | Value |
| --- | --- |
| Status | Living document |
| Source | [PRD](prd/README.md), [DESIGN.md](../DESIGN.md), [OVERVIEW.md](../OVERVIEW.md) |
| Last updated | 2026-12-14 |

This plan turns the PRD into an ordered list of build steps. Each step is one
reviewable unit of work (one branch, one or a few commits), leaves the app
deployable, and names the requirement IDs it covers so the work can be traced
back to the PRD. Steps follow the milestone order in
[05-release-plan.md](prd/05-release-plan.md): the core loop comes first, and
Should items come only after the Musts of the same milestone.

---

## 1. How to track progress

The progress table in §2 is the single place that says what is being built.
Keep it true at all times (rule recorded in `.ai/rules/general.md`):

1. **Before writing any code for a step**, set its status to `In progress`,
   fill in *Started* (date) and *By* (name or agent), and commit that change
   together with, or before, the first commit of the work.
2. Only start a step when every step in its *Depends on* column is `Done`.
   One developer builds the steps in table order, committing in small steps
   straight to `master`.
3. While working, tick the task checkboxes inside the step (§4 onward) as each
   task lands.
4. **When the step is finished**, set its status to `Done`, fill in *Finished*,
   and note the commit or PR in *Notes*. A step is done only when its *Done
   when* list holds and the definition of done in
   [05 §6](prd/05-release-plan.md#6-definition-of-done-per-requirement) is met.
5. If a step is paused or blocked, set `Blocked` and write why in *Notes*. If
   the scope of a step changes, edit the step text in the same commit; never
   leave the plan describing work that will not happen.
6. Ambiguity found while building goes to
   [06-decisions.md](prd/06-decisions.md) as an `OQ-NNN`, never guessed in
   code (PRD workflow §3).

Status values: `Todo` → `In progress` → `Done`, or `Blocked`.

## 2. Progress

| Step | Title | Milestone | Depends on | Status | Started | Finished | By | Notes |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| S01 | Locale, formats and shared UI pieces | M1 | — | Done | 2026-12-13 | 2026-12-13 | Claude | a1c84b1; D-025 proposed |
| S02 | Private uploads and image handling | M1 | — | Done | 2026-12-13 | 2026-12-13 | Claude | c82b6e0 |
| S03 | Studio permissions and hidden personal team | M1 | — | Done | 2026-12-13 | 2026-12-13 | Claude | 7cc9e58; route blocking moved to S04 |
| S04 | Studio workspace and app shell | M1 | S01, S02, S03 | Done | 2026-12-13 | 2026-12-13 | Claude | cb8dee3; template hook moved to S06 |
| S05 | Activity history core | M1 | S01 | Done | 2026-12-13 | 2026-12-13 | Claude | 5aa6440; timeline UI moved to S07 |
| S06 | Stage templates | M1 | S04 | Done | 2026-12-13 | 2026-12-13 | Claude | 65a0b1a |
| S07 | Clients and projects | M1 | S05, S06 | Done | 2026-12-13 | 2026-12-13 | Claude | 135f179 |
| S08 | Project stages, gating and approvals | M1 | S07 | Done | 2026-12-14 | 2026-12-14 | Claude | da731ad; AC-F03-03 moved to S10 |
| S09 | Tracker access and client sessions | M2 | S08 | Done | 2026-12-14 | 2026-12-14 | Claude | 23043ea |
| S10 | Tracker home and client approvals | M2 | S09 | Done | 2026-12-14 | 2026-12-14 | Claude | 032f8a2; AC-F09-05 test in S16 |
| S11 | WhatsApp sharing | M2 | S10 | Done | 2026-12-14 | 2026-12-14 | Claude | 3aa3399 |
| S12 | Design versions | M3 | S08, S02 | Done | 2026-12-14 | 2026-12-14 | Claude | 72c0357 |
| S13 | Model and image viewer | M3 | S12 | Done | 2026-12-14 | 2026-12-14 | Claude | 72c0357; reference-device timing open |
| S14 | Revision pins and discussions | M3 | S13, S10 | Done | 2026-12-14 | 2026-12-14 | Claude | 5d427ae; AC-F04-07 manual check open |
| S15 | Revision allowance | M3 | S14 | Done | 2026-12-14 | 2026-12-14 | Claude | bb0dcc7; charge in S17 |
| S16 | Payment plan and instalments | M4 | S08 | Done | 2026-12-14 | 2026-12-14 | Claude | 5709eee |
| S17 | Payments and additional-work charges | M4 | S16, S15 | Done | 2026-12-14 | 2026-12-14 | Claude | f3a9a03 |
| S18 | Site progress | M4 | S08, S10 | Done | 2026-12-14 | 2026-12-14 | Claude | 800fd35; phone check open |
| S19 | Cost estimate (Should) | M4 | S10 | Done | 2026-12-14 | 2026-12-14 | Claude | d142417 |
| S20 | Studio dashboard | M5 | S15, S17, S18 | Done | 2026-12-14 | 2026-12-14 | Claude | b7fa3cf |
| S21 | Verified track record (Should) | M5 | S08, S15 | Done | 2026-12-14 | 2026-12-14 | Claude | d8af726 |
| S22 | Public pages | M5 | S09 | Done | 2026-12-14 | 2026-12-14 | Claude | c27ff25; AC-F14-01 manual |
| S23 | Demo content and judge access | M5 | S20, S22 | Done | 2026-12-14 | 2026-12-14 | Claude | 075d2ef |
| S24 | Hardening, Shoulds and submission | M6 | S23 | In progress | 2026-12-14 | | Claude | adf7976; deploy, audit, walkthrough, video open |

## 3. Conventions for every step

These follow the PRD, AGENTS.md and `.ai/rules`; they are listed once here so
each step does not repeat them.

- **Studio scope.** Studio routes live under `/{current_team}/…` with the
  existing `EnsureTeamMembership` middleware. Nested route bindings are
  scoped to the active studio, and every query goes through the studio
  (invariant 5 in [02 §5](prd/02-domain-model.md#5-invariants)).
- **Authorisation.** Extend `TeamPermission` and `TeamRole::permissions()`
  (03 §3); check permissions in policies or Form Requests on the server, never
  only by hiding buttons (NFR-SEC-001).
- **Validation.** Every write goes through a Form Request (NFR-SEC-007), with
  Indonesian messages taken from the PRD's edge-case tables.
- **State changes.** One action class per transition in `app/Actions/…`,
  following `app/Actions/Teams/CreateTeam.php`. Transitions run in a database
  transaction and lock the row they change, so a double tap cannot write two
  approvals or two payments.
- **Records.** Statuses and kinds are backed enums with TitleCase keys.
  Approval, payment and activity records have no update or delete path
  (NFR-SEC-009); payments are voided, projects cancelled, never deleted.
- **Money and time.** Whole rupiah in integer columns. Timestamps are stored
  in UTC and shown in WIB; "today" for late, overdue and due checks is always
  today in `Asia/Jakarta`, through one helper.
- **Activity.** Every action in a feature's *Activity events* table writes
  exactly one event through the recorder from S05.
- **Frontend.** Inertia pages in `resources/js/pages`, Wayfinder for every
  URL, DESIGN.md tokens only, reuse `reef-meter.tsx`, `status-badge.tsx`,
  `lib/reef-button.ts` and `lib/reef-input.ts`. Pages work from 360 px.
  Heavy pieces (the 3D viewer) load lazily (NFR-PERF-007).
- **Tests.** Pest feature tests for each acceptance criterion and for
  forbidden roles; test names carry the requirement ID. Run the affected
  tests, then `vendor/bin/pint --dirty --format agent`.
- **Dependencies.** None added without a written reason the team agrees to
  (NFR-MAINT-002). The plan below needs none: the browser canvas and PHP GD
  (installed) handle image resizing, and `@google/model-viewer` is already a
  dependency.
- **Should items** are built inside the step that owns them, after that
  step's Musts work.
- **Deployment.** The app is not deployed yet; the first VPS deploy happens in
  S24. Until then, phone checks run against the local app over the local
  network or a tunnel.

### Planning decisions (2026-12-13)

| Topic | Decision |
| --- | --- |
| Time storage | UTC in the database, WIB on screen and for "today" checks. |
| Client sessions | A `tracker_sessions` table with a hashed token per device and project, kept in a 30-day cookie; studio sessions keep Laravel's default lifetime. |
| Photo resizing | The browser shrinks photos before upload; the server still validates and resizes with GD. |
| Dark mode | Removed; the app is light-only per DESIGN.md. |
| Indonesian text | `lang/id` files, including validation, so Fortify and Form Requests speak Indonesian; starter pages translated. |
| Demo house v2 | Made with Claude through the Blender MCP from `resources/art/demo-house.blend`, reviewed by the developer before export. |
| Workflow | One developer, small commits straight to `master`, deploy once the app is ready. |

---

## M1 · Projects core

Exit: J1 and J2 steps 1–2 pass; AC-F01–F03 and AC-F13-01/02 are tested.

### S01 · Locale, formats and shared UI pieces

Covers NFR-L10N-001–004, D-013.

- [x] Keep `app.timezone` at UTC; add one helper for "today in WIB" and show
      every time in `Asia/Jakarta`.
- [x] Set the locale to `id` (`APP_LOCALE`, faker `id_ID` for factories),
      publish the lang files and write `lang/id/validation.php` (and the
      auth and password strings) in Indonesian, checking existing auth tests
      stay green (NFR-SEC-010).
- [x] WhatsApp number normaliser (`08…`, `628…`, `+628…` → E.164) as a
      validation rule plus a cast, and a masking helper
      (`+62 812-••••-7890`, NFR-PRIV-005).
- [x] Rupiah and date formatters on both sides: PHP for messages and
      WhatsApp text, TypeScript for the UI (`Rp125.000.000`, `13 Des 2026`,
      `14.05 WIB`), with tabular figures.
- [x] Unit tests for the normaliser, the formatters and the WIB "today"
      helper around midnight UTC.

Built in `app/Support` (`Wib`, `Rupiah`, `WhatsApp`), `app/Rules/ValidWhatsAppNumber`,
`app/Casts/WhatsAppNumber`, `lang/id` and `resources/js/lib/format.ts`
(tests run with `npm test`). Tabular figures are applied with the
`tabular-nums` class wherever amounts and codes are shown. Money format
recorded as D-025.

**Done when:** the unit tests pass and the formatters are used nowhere
inconsistently (one helper per format on each side).

### S02 · Private uploads and image handling

Covers NFR-SEC-005, NFR-SEC-006, NFR-PERF-005, NFR-FILE-002, NFR-FILE-004,
NFR-FILE-006, D-021.

- [x] A private disk outside the web root for all uploads (`local`, with
      Laravel's own public file serving turned off).
- [x] A small browser helper that shrinks a photo to 2048 px with canvas
      before upload and reads its capture date first, so phones on weak 4G
      send far less (`resources/js/lib/shrink-image.ts`).
- [x] An upload service that checks real content type and size (JPG, PNG,
      WebP; GLB arrives in S12), still resizes anything over 2048 px and
      writes a thumbnail with GD, stored as WebP (`App\Support\PrivateFiles`).
      The capture date comes from the browser helper and is saved by the
      feature that owns the photo (S08, S18).
- [x] Files are served only through signed links (`files.show`): the server
      hands a link out only in responses for people allowed to see the file,
      so each feature authorises its viewers when it builds its props. Links
      stay stable within the hour so browsers can cache photos.
- [x] Feature tests: a renamed non-image is refused; the direct storage path
      is not reachable; unsigned, forged and expired links are refused;
      stored variants exist.

**Done when:** any later feature can store and serve a private image with one
call, and the tests above pass.

### S03 · Studio permissions and hidden personal team

Covers 03 (permission matrix), D-001, D-020, WSP-007, WSP-011.

- [x] Add every permission from the 03 matrix to `TeamPermission` and map
      them in `TeamRole::permissions()` (owner all; admin projects and money;
      member day-to-day work).
- [x] Indonesian role labels (*Pemilik*, *Admin*, *Anggota*).
- [x] Hide the personal team from the switcher and studio lists. Blocking
      studio routes for a user whose only team is personal moves to S04,
      where the *Buat studio* onboarding gives them somewhere to go.
      Actions open to every member need membership only; only restricted
      actions have a permission.
- [x] Last owner cannot be removed or demoted:
      `Studio harus punya minimal satu pemilik.`
- [x] Tests for each role against each permission, and for AC-F01-03.

**Done when:** the role matrix in 03 is expressed in code and tested.

### S04 · Studio workspace and app shell

Covers F01 (WSP-001–006, WSP-008, WSP-009), DESIGN.md §7.

- [x] Migration: studio category, city, WhatsApp number and logo on `teams`.
- [x] *Buat studio* onboarding after registration for users with no studio,
      listing invitations waiting for them. Studio routes for a personal
      team redirect there (moved from S03); its settings pages return 404.
      The privacy link on this form arrives with `/privasi` in S09.
- [x] Studio page (*Studio*): edit details and logo (≤ 2 MB, initials
      fallback); owner and admin edit, members read. Team page (*Tim*):
      members, roles, invitations, with each role explained (WSP-009).
- [x] App shell per DESIGN.md §7: sidebar on paper with the studio
      switcher, *Beranda · Tim · Studio* (Proyek joins in S07, Template in
      S06) and the user menu; a top bar and 64 px bottom tab bar on phones.
      The starter's sidebar, header and breadcrumbs are removed.
- [x] Remove dark mode: the appearance settings page, its route, the
      appearance middleware and dark styles; shadcn primitives use the
      Terumbu tokens, dialogs sit on ink at 40% without shadows.
- [x] Translate the starter's auth, settings and team pages to Indonesian
      with the glossary terms (*studio*, *anggota tim*).
- [ ] Creating a studio calls the default-template hook: moved to S06,
      which owns templates, so no empty hook is added now.
- [x] Tests: AC-F01-01 (without the template assertion until S06),
      AC-F01-02, validation messages from F01 §6, logo upload and removal,
      hidden personal team.

Blocking studio deletion while it has active projects (F01 §4) moves to S07,
when projects exist.

**Done when:** J1 steps 1 and 3 work in the browser at 360 px and on desktop.

### S05 · Activity history core

Covers ACT-001–005, ACT-008, F13, plus the client and project records the
history belongs to.

- [x] `clients` and `projects` tables, models and factories per 02 §2,
      with the `TRB-XXXX` code generator (D-002) and the late check in WIB.
      Events need a project to belong to, so the schema lands here; S07
      builds the project screens and rules on top.
- [x] `activity_events` table and model with no update or delete path.
- [x] Event type enum carrying, per type: category (tahap, desain,
      pembayaran, lapangan, proyek) and client visibility. The `project.*`
      types are in; each later step adds its own.
- [x] A recorder (`App\Actions\Activity\RecordActivity`) that stores actor
      type, actor ID, the actor's display name, subject, a data snapshot and
      time; system events name *Sistem*.
- [x] Sentence rendering from the snapshot in Indonesian
      (`Hendra menyetujui Desain 3D versi 3 · 12 Jan 2027, 14.05 WIB`).
- [ ] History timeline component (DESIGN.md §8), grouped by day, newest
      first, 25 per page, category filter: moved to S07, where the project
      page first shows it.
- [x] Tests: AC-F13-01, client visibility at the data level (AC-F13-02's
      props check comes with the tracker in S10), append-only.

OQ-008 (is an on-hold project late?) was settled as D-026: yes, it stays
late once past its target date.

**Done when:** later steps can record and show events with one call each.
Event types are added by the step that introduces them.

### S06 · Stage templates

Covers STG-001–003, WSP-010.

- [x] `stage_templates` and `template_stages` tables (name, kind,
      requires approval, revision allowance 0–10 for design stages).
- [x] Default *Rumah tinggal* template on studio creation (STG-001), called
      from `CreateTeam` for studios only. STG-001 gives no allowance for
      *Konsep desain*; it starts at 2 rounds, editable by the studio.
- [x] *Template* page: create, rename, reorder, duplicate, archive and
      restore; owner and admin manage, members read. At least one template
      stays active so projects can always be created. *Template* is in the
      studio navigation.
- [x] Tests: AC-F01-01 template assertion, template permissions, studio
      isolation, validation. STG-003 is proved in S07 (AC-F03-04), once
      projects copy stages.

**Done when:** J1 step 2 works.

### S07 · Clients and projects

Covers PRJ-001–016 (PRJ-015 Should), PRJ-017 layout skeleton, D-002, D-009,
D-016, D-018, D-026, events `project.*`.

- [x] `clients` and `projects` tables and the `TRB-XXXX` code generator
      (built in S05), plus the `stages` table so a new project can copy its
      template's stages. Stage behaviour stays in S08.
- [x] *Buat proyek* form: new client (with the consent tick, PRJ-006) or a
      returning one, a prompt when a typed number already belongs to a
      client, template choice, value and date validation. Creating copies
      the template's stages as pending stages.
- [x] Project list (*Proyek*): project cards with small reef meter, filters
      with counts (all, running, late, on hold, completed, cancelled),
      search by title, client or code, 24 per page.
- [x] Project page in the PRJ-017 order: status and progress, project
      details, stages, history. Design, payments, costs and site updates
      join in their steps.
- [x] History timeline component (DESIGN.md §8), grouped by day, newest
      first, 25 per page, category filter (moved from S05).
- [x] Refuse to delete a studio that still has active or on-hold projects
      (F01 §4).
- [x] Add *Proyek* to the studio navigation.
- [x] Late flag (on hold included, D-026), put on hold and resume
      (reason), cancel (owner only, reason, read-only after), target date
      and value changes with reason, rotate code (Should). Ending client
      sessions on rotation landed with sessions in S09.
- [x] Tests: AC-F02-01, AC-F02-02 (list filter; the dashboard count is
      S20), AC-F02-04, AC-F03-04, PRJ-005 and PRJ-006 errors, returning
      clients, search, studio isolation, every `project.*` event except
      `project.completed` (written when the last stage completes, S08).

**Done when:** J2 step 1 works and every `project.*` event in F02 §7 is
written.

### S08 · Project stages, gating and approvals

Covers STG-004–017 (client routes arrive in S10), PRJ-011, D-004, D-006.

- [x] Stage transitions per 02 §3.2 on the `stages` table (created in
      S07); `approvals` table (immutable, one per stage) storing statement
      text, IP and user agent. The design version column joins in S12.
- [x] Edit pending stages of a project (add, rename, reorder, remove) on an
      *Atur tahap* page, with due dates (STG-005). Started stages keep their
      order and only their due date changes; a pending stage that already
      has updates for the client cannot be removed. One
      `stage.plan_changed` event summarises each save.
- [x] Start, mark done (non-gated), submit for approval (gated), with the
      STG-006 gate message. Every stage transition, approval included, is
      refused while the project is on hold, with the hold reason.
- [x] Approval and request-revision actions callable by a client session
      only (STG-015): `ChangeStageStatus::approve()` and `requestRevision()`
      take a `Client`, check the stage still matches the statement the client
      read (stale screen) and return the stored approval on a repeat (double
      tap). Their HTTP routes come with the tracker in S10.
- [x] Completing the last stage completes the project (PRJ-011), by the
      system, also when a plan edit leaves only completed stages.
- [x] Stage updates: note and up to 10 photos on any stage (STG-016/017),
      shrunk in the browser and stored privately with their capture date.
      Photos are sent in one request; one-by-one upload with retry is SIT-006
      in S18.
- [x] Stage timeline on the project detail page with due dates, overdue
      flag, the gate holding a stage back, the client's revision note and a
      photo viewer (`components/stage-timeline.tsx`, reusable by the tracker).
- [x] Tests: AC-F03-01, AC-F03-04 (S07), AC-F02-03 and AC-F03-02 through
      the action (the instalment part in S16), completed stages cannot
      reopen. AC-F03-03 needs the client approval endpoint, so it moves to
      S10 with that route.

**Done when:** a project can be run through its stages from the studio side,
and the approval action is ready for the tracker.

---

## M2 · Client in the loop

Exit: J2 passes end to end on a real phone via WhatsApp, against the local
app over the local network or a tunnel until the S24 deploy.

### S09 · Tracker access and client sessions

Covers TRK-001–006, TRK-011, TRK-014, NFR-SEC-002–004, D-011, PUB-005 (first
version), PUB-007.

- [x] `/lacak` entry page (no app navigation), with lenient code input
      and number normalising. `/lacak/{code}` is the tracker itself; without
      a session for that code it sends the visitor to `/lacak?kode=…` with
      the code filled in. A minimal tracker page (studio, title, code, reef
      meter, status banner) stands until S10 fills it.
- [x] `tracker_sessions` table: hashed token, project, client, expires at
      (30 days), last seen at. The encrypted, HTTP-only, same-site lax
      cookie (secure on HTTPS) holds the device's tokens, at most 10; code
      rotation and *Keluar dari perangkat ini* delete rows, and a daily task
      deletes expired ones. Switcher when the device holds several
      projects. Studio sessions keep Laravel's default lifetime.
- [x] Middleware (`EnsureTrackerSession`) that resolves the client session
      for a project, puts it on the request for S10's actions, and redirects
      to the entry page (code prefilled) otherwise.
- [x] Rate limit 5 failures per 10 minutes per IP and per code, one shared
      error message (`OpenTracker`).
- [x] A first `/privasi` page so every entry form can link it (completed in
      S22), and link it from the *Buat studio* form.
- [x] Studio names whose slug matches an app path (`lacak`, `privasi`, …)
      are refused, comparing slugs so `Lacak.` cannot take `/lacak` either.
- [x] Tests: AC-F09-01 to AC-F09-04, rotation ends sessions, expired session
      message, switcher and sign out.

**Done when:** a client opens their project with code and number and cannot
reach any other project.

### S10 · Tracker home and client approvals

Covers TRK-007–010, TRK-012, TRK-013, TRK-015, STG-011–014 client side, F03
UI notes.

- [x] Tracker home per DESIGN.md §7 and TRK-007: studio header, title and
      code, large reef meter, status line, next-action card, title block
      (*Tahap* and *Target selesai* now; *Revisi* joins in S15, *Dibayar*
      and *Sisa* in S17), sections (stages, history; design, payments,
      costs and site sections fill in later steps), *Chat studio*.
- [x] Approval bottom sheet with the exact statement; *Minta revisi* with a
      required note; toasts per DESIGN.md §10. Client routes
      `tracker.stages.approve` and `tracker.stages.revision`; a request
      without the client's session gets 403.
- [x] Banners for on hold, completed and cancelled projects; actions hidden
      and refused by the server while the project is not active.
- [x] `tracker.opened` once per session per day and *Dilihat klien …* on the
      studio side.
- [x] Props audit so nothing internal reaches the tracker (TRK-012). The
      stage timeline props now come from one `StageTimeline` class shared
      by the studio and the tracker.
- [x] Tests: AC-F03-02, AC-F03-03 (moved from S08), TRK-012 payload checks,
      AC-F13-02 (props part), banners. AC-F09-05 needs design versions and
      instalments, so its test lands in S16 once both exist; S10 tests the
      stage-approval part of TRK-009.

**Done when:** a client can approve or request revision on a gated stage
from a phone and the studio sees the result.

### S11 · WhatsApp sharing

Covers WAS-001–007, F10 §4 templates.

- [x] Message builder with the six templates (`ShareTemplate`,
      `ShareMessage`), studio voice, tracker link and code, change-note
      truncation at 200 characters.
- [x] *Kirim ke klien* button with a preview the member can edit for this
      send (Should), opening `wa.me`.
- [x] `whatsapp.share_opened` event (internal, template only).
- [x] Place the button after project creation (project page header), on
      stages awaiting approval and on project completion. Later steps add
      it for versions (S12), due instalments (S16) and site updates (S18).
- [x] Tests: AC-F10-01, AC-F10-02 for every template.

**Done when:** J2 runs end to end through WhatsApp on a real phone.

---

## M3 · Headline: design review

Exit: J3 passes on the reference device; NFR-PERF-003 met with the demo house.

### S12 · Design versions

Covers DRV-001–004, DRV-005 (Should), DRV-006, DRV-009, DRV-023, DRV-025,
STG-008, D-008, D-012, NFR-FILE-001, NFR-FILE-003.

- [x] `design_versions` table with status per 02 §3.3, kind model or images,
      change note, poster, saved named views; `design_version_images`; the
      approval now records the design version. Drafts have no number;
      publishing gives the next one, so deleted drafts leave no gaps.
- [x] Upload: one GLB (checked by its binary header, ≤ 20 MB) or 1–20
      images through the S02 service; draft preview and delete. The poster
      is an optional upload for models and the first image for image sets.
- [x] Publish: one `in_review` per stage, supersede the previous one, stage
      to awaiting approval; change note required from v2. *Answered in vN*
      linking comes with pins in S14. Approving a design stage records the
      version and marks it approved, also while the stage is back in
      progress (DRV-024).
- [x] *Perubahan dari vN−1* panel and a version switcher (read-only history)
      on the studio page (`stages.design`) and the client page
      (`tracker.design`); the tracker's next action leads with a design to
      review (TRK-009).
- [x] Share button `version_published`.
- [x] Tests: AC-F04-02 (pins part after S14), GLB validation, drafts hidden
      from the client.

S12 and S13 were built and committed together, since every version page
needs the viewer.

**Done when:** a studio can upload and publish versions and the client sees
the in-review one.

### S13 · Model and image viewer

Covers DRV-007, DRV-008, DRV-010, DRV-016 restore part, DRV-028 (Should),
NFR-PERF-003, NFR-PERF-007, NFR-COMP-004, NFR-A11Y-005, NFR-A11Y-007.

- [x] One viewer component (`components/design-viewer.tsx`) that imports
      `<model-viewer>` only when it mounts: preset views *Depan*, *Samping*,
      *Atas* (model-viewer frames them from the bounds) plus saved views,
      camera read and restore through a handle, hotspot markers dimmed when
      hidden (DRV-028), tap-to-pick for pin mode.
- [x] Image viewer with pinch zoom, wheel and button zoom, pan and a
      thumbnail strip, using the same marker, point and camera shapes.
- [x] Poster while loading; WebGL fallback with poster and the F04 message;
      reduced motion makes view changes instant (`jumpCameraToGoal`).
- [ ] Measure the demo house on the reference device (NFR-PERF-003) and
      note the result here. Needs the team's reference phone; open.

**Done when:** both studio and tracker pages can show any version with
presets and a restorable camera.

### S14 · Revision pins and discussions

Covers DRV-011–022, DRV-024, DRV-026, DRV-027 (Should), D-005, D-015.

- [x] `revision_pins` and `pin_messages` tables; per-stage numbering; status
      enum per 02 §3.4; camera view and position stored.
- [x] Client pin mode (*Tandai revisi*) with bottom sheet, note, optional
      reference photo; general notes (*Catatan umum*); the typed text stays
      in the sheet if saving fails.
- [x] Only on the in-review version of an active project; first client pin
      moves the stage back to in progress (`stage.revision_requested`).
- [x] Studio side: viewer and pin list with thread on the design page
      (stacked on phones), status changes with decline reason, filters by
      status and version with counts, internal pins (Should).
- [x] Client reopen and withdraw (Should); approve anyway withdraws open
      pins after the confirmation lists them; publishing links done pins as
      *dijawab di versi N* and locks them.
- [x] Tests: AC-F04-01 (server part), AC-F04-02 pins part, AC-F04-03 to
      AC-F04-06. AC-F04-07 (keyboard walkthrough) is a manual check still
      to be recorded; the review is keyboard-reachable by design (list,
      presets, general note and approve are all buttons).

**Done when:** J3 steps 1–4 and 6 work (rounds come in S15).

### S15 · Revision allowance

Covers RVA-001–008, RVA-010, RVA-011, D-007. RVA-009 (charging) lands in
S17; RVA-012 in S20.

- [x] Allowance on design stages, copied from the template, editable with a
      reason until completed, never below rounds used.
- [x] Round counting per D-007 (`round_type` on each published version,
      `RevisionRounds`), *Perbaikan dari studio* and *Putaran tambahan*
      labels, impact text before publishing.
- [x] `Revisi: 2 dari 3 terpakai` on the tracker design page and the studio
      design page. (The tracker home title block gets *Revisi* with the
      design card polish in S24.)
- [x] Exhausted-allowance warning before a client pin is saved (the sheet
      carries the warning and the save button reads *Lanjutkan sebagai
      pekerjaan tambahan*); pin flagged additional work with outcome pending.
- [x] Owner and admin decisions: waive or decline now; charge after S17.
      Pending pins cannot move on until decided.
- [x] Tests: AC-F05-01, AC-F05-02, AC-F05-04, allowance errors.

**Done when:** J3 passes end to end, including rounds left after v2.

---

## M4 · Money and site

Exit: J4 and J5 pass.

### S16 · Payment plan and instalments

Covers PAY-001–007, PAY-013, PAY-014, PAY-016 (Should), PRJ-013 rebalance,
STG-009, D-004.

- [x] `instalments` table; plan editor (*Rencana pembayaran*) with percent
      or rupiah entry, a button that puts the difference on the last
      instalment, and the exact-sum check with the difference shown.
- [x] Trigger on project start or one stage; linking a stage makes it gated
      and locks the flag (the stage editor refuses to turn it off or remove
      it).
- [x] Derived status per 02 §3.5 (`Instalment::status()`); `instalment.due`
      written once by the system when the trigger is reached: on stage
      approval, on saving the plan, and by a daily task for start dates.
      Paid amounts feed the status when payments exist (S17).
- [x] Suggested 30/20/30/20 plan for new projects (Should), mapped to the
      project's gated stages.
- [x] Cancel an instalment with a reason; the project page warns that the
      plan no longer adds up, including after a project value change
      (PRJ-013). Removing an instalment that has payments is refused once
      payments exist (PAY-013, S17).
- [x] Share button `payment_due` on due and overdue instalments.
- [x] The tracker's next action leads with an overdue, then a due
      instalment. The client's payment list and summary come in S17.
- [x] Tests: AC-F06-01, AC-F06-02, AC-F03-05, AC-F03-02 instalment part,
      AC-F09-05 (moved from S10).

**Done when:** approving a linked stage makes its instalment due with the
right due date.

### S17 · Payments and additional-work charges

Covers PAY-008–012, PAY-015, PAY-017 (Could, only if time), RVA-009.

- [x] `payments` table: record (owner and admin; also on a cancelled
      project, since money already received must be written down), amount
      ≤ unpaid balance checked with the project locked, date not in the
      future, method, reference, proof image; early payment label.
- [x] Void with reason; voided rows stay visible, struck through, with who
      and why. The model refuses edits and deletes and no delete route
      exists. Instalments with payments cannot be removed, cut or
      cancelled (PAY-013).
- [x] Payment summary on the project page and in the tracker (*Dibayar*,
      *Sisa* in the title block, a *Pembayaran* section with proof
      thumbnails and voided entries), with the records-only notice on every
      payment screen. Staff names are not sent to the tracker.
- [x] Charging additional work creates a due instalment of kind additional
      work outside the plan check; cancelling it waives the pin.
- [x] Tests: AC-F06-03 to AC-F06-05, AC-F05-03.

**Done when:** J4 passes.

### S18 · Site progress

Covers SIT-001–003, SIT-006, SIT-008, SIT-004/005/007 (Should).

- [x] Extend stage updates for construction stages: happened-on date (not in
      the future), 1–10 photos, started stage required; `site_update.*`
      events.
- [x] Mobile composer: the note is saved first, then each photo uploads
      alone with its own progress and *Coba lagi*; the note is never lost.
- [x] Tracker *Kabar lapangan* grouped by construction stage, newest first,
      full-screen photos with alt text from the note.
- [x] Edit with history (*Diubah*, earlier note kept with editor and time)
      and hide with reason (Should); latest update date per stage (Should).
      The dashboard flag for stages without an update comes with S20.
- [x] Share button `site_update`.
- [x] Tests: AC-F08-01 (server part), AC-F08-02, AC-F08-03. The weak-connection
      composer itself needs a check on a real phone.

**Done when:** J5 steps 1–3 pass on a phone.

### S19 · Cost estimate (Should)

Covers CST-001–006, D-014. CST-007 (CSV import) is Could.

- [x] `cost_items` table, editor with the CST-002 categories, totals and
      variance with text (`+Rp3.200.000 di atas estimasi`).
- [x] Cost visibility setting, default *Estimasi saja*; changing it is an
      internal event.
- [x] Tracker *Biaya* section that never builds hidden values: the actual
      and variance fields are left out of the data unless the setting
      allows them. One summarised `cost.updated` event per save, carrying
      only counts and the estimate total.
- [x] Tests: AC-F07-01, AC-F07-02.

**Done when:** J5 step 2 shows estimate next to actual when visibility
allows.

---

## M5 · Insight and showcase

Exit: J6 completed in under 5 minutes by someone outside the team.

### S20 · Studio dashboard

Covers DSH-001–008, RVA-012, SIT-007 dashboard flag.

- [x] *Perlu tindakan* list with the DSH-001 item types (pins count as new
      until a member opens the stage's design page), 10 items then *Lihat
      semua*.
- [x] One row of counts, each linking to its filtered project list
      (Should). Pins and instalments show their number and how many
      projects the linked list holds, so the list and the count agree.
- [x] Running projects with reef meters, late first; 20 latest events.
- [x] Money totals for owners and admins only (Should); empty state.
      Revision rounds used against allowed across running design stages
      (RVA-012), and construction stages quiet for 7 days (SIT-007).
- [x] Tests: AC-F11-01 to AC-F11-03, query count (NFR-PERF-006).

**Done when:** the starter dashboard is fully replaced and J6 step 4 works.

### S21 · Verified track record (Should)

Covers REP-001–010, D-009, D-010.

- [x] Owner-only publish toggle, headline, per-project public title and
      cover image (*Rekam jejak*, linked from the Studio page). Publishing is
      a studio-level setting, so it is not written to any project's history.
- [x] `/studio/{slug}` with computed metrics, sample sizes, *Belum cukup
      data* under 3 projects, method sentences, *Studio contoh* label (a new
      `is_demo` flag that S23 sets), Open Graph tags rendered on the server.
- [x] Tests: AC-F12-01 to AC-F12-04.

**Done when:** J6 step 6 works and no personal data appears in the page or
props.

### S22 · Public pages

Covers PUB-001–010 (landing already built in e65c7ed).

- [x] Full privacy notice at `/privasi` (NFR-PRIV-001: data, purpose,
      who sees it, retention, cookies, security, deletion, who runs it),
      linked from the footers, registration, tracker entry and the *Buat
      studio* form. The client form in *Buat proyek* carries the consent
      tick (PRJ-006).
- [x] Landing: *Lacak proyek* in the header and footer, figures already
      cited (e65c7ed), footer competition and fiction note, WebGL fallback
      for the demo with the poster and a short explanation.
- [x] *Coba demo* panel on landing and login, shown only in demo mode
      (`config/terumbu.php`, `DEMO_MODE`; moved here from S23 because the
      panel needs it).
- [x] Titles, descriptions and Open Graph images on public pages (Should),
      rendered by the server so WhatsApp previews read them.
- [x] Tests: AC-F14-02, AC-F14-03. AC-F14-01 (demo pins stay local) is a
      manual check in the browser's network panel: the demo has no request
      code at all.

**Done when:** a visitor can go from landing to tracker or registration and
read how data is used.

### S23 · Demo content and judge access

Covers DEM-001–010, D-022, NFR-OPS-005.

- [x] Demo mode config flag (built in S22 with the panel).
- [x] Fixed seeders (`DemoSeeder`, called by `DatabaseSeeder`): *Studio
      Ruang Lapang* with owner, admin and member, a second studio
      (*Studio Kayu Manis*), projects (a)–(h) as `TRB-DM2A` to `TRB-DM2H`
      plus `TRB-DM3G` and `TRB-DM4G`, the demo house GLB with two versions
      and pins with saved views, realistic history (every step runs through
      the app's own actions with the clock set back), a published profile
      with three completed projects. Fictional data only, numbers
      `+62 812-0000-00xx`. Dates are counted from today so late and overdue
      stay true.
- [x] Demo house v1 and v2 made with Claude through the Blender MCP in
      `demo-house.blend` (scenes *Terumbu house v1* and *v2*), reviewed by
      the developer before export. v1 (`house-cempaka-v1.glb`, 40° roof) and
      v2 (`house-cempaka.glb`, 25° roof) back *Rumah tinggal Cempaka*; pins
      sit on the mesh, found by ray casts in Blender.
- [x] Reset command (`php artisan demo:reset`) that re-seeds only demo
      studios and refuses outside demo mode.
- [x] Demo accounts cannot change password or email, delete themselves or
      the studio: `Akun demo tidak bisa diubah.`
- [x] Credentials and codes in the *Coba demo* panel (S22); demo password
      from `DEMO_PASSWORD`.
- [x] Tests: AC-F15-01 to AC-F15-03, reset isolation.

**Done when:** a fresh seed shows every state in both the studio view and
the tracker.

---

## M6 · Hardening and submission

### S24 · Hardening, Shoulds and submission

Covers the rest of 04, remaining Shoulds, 05 §5.

- [ ] NFR audit: Lighthouse on the tracker (NFR-PERF-001), 3D timing,
      keyboard and screen-reader pass, 200% zoom, contrast, WhatsApp in-app
      browser, reduced motion. Needs the hosted app and the reference
      phone; open.
- [x] Remaining Shoulds: DRV-029 version compare on the client's design
      page (side by side on desktop, a toggle on phones, cameras kept in
      step), *Revisi* rounds on the tracker's design card (from S15).
      WSP-009 role explanations were built in S04. TRK-016 (Could) is not
      built.
- [x] Indonesian error pages for 403, 404, 429, 500 and 503, and a toast
      for an expired session (419). Server errors keep Laravel's debug page
      only while `APP_DEBUG` is on. Logs carry only the user id Laravel
      adds; no request input or client data is logged by the app.
- [ ] First VPS deploy over HTTPS (NFR-OPS-001): server setup, private
      uploads folder outside the web root, PHP upload limits that fit ten
      photos in one stage update (and 20 MB GLB files), `DEMO_MODE=true`
      and `DEMO_PASSWORD` on the judging deployment, queue and scheduler
      (expired tracker sessions, instalments due on start dates), demo seed;
      daily backup cron (NFR-OPS-002); full test suite before every deploy
      (NFR-OPS-004). Then re-run J2 and J6 on the hosted app from a real
      phone. Needs the team's server; open.
- [ ] Code walkthrough per milestone so every member can explain the code.
      Team task; open.
- [ ] Demo video following J6; tick the competition checklist in
      [05 §5](prd/05-release-plan.md#5-competition-checklist) and update the
      PRD statuses to `Built` or `Verified`. Team task; open.

**Done when:** every item in the competition checklist is ticked.

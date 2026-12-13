# 04 · Non-functional requirements

| Field | Value |
| --- | --- |
| Status | Draft |
| Last updated | 2026-12-13 |

Applies to every feature. Each requirement is testable; the *Check* column says
how.

---

## 1. Performance (`NFR-PERF`)

Reference device: mid-range Android (4 GB RAM), Chrome, simulated "Fast 4G".

| ID | Requirement | Priority | Check |
| --- | --- | --- | --- |
| NFR-PERF-001 | The tracker's first screen must reach Largest Contentful Paint in ≤ 2.5 s on the reference device. | Must | Lighthouse mobile run |
| NFR-PERF-002 | Studio pages must respond in ≤ 500 ms server time at p95 with demo data. | Should | Request timing in logs |
| NFR-PERF-003 | A 10 MB GLB model must become interactive in ≤ 6 s on the reference device; a poster image must show while it loads. | Must | Manual timing |
| NFR-PERF-004 | Rotating a demo-size model must stay smooth (≥ 30 fps) on the reference device. | Should | DevTools performance panel |
| NFR-PERF-005 | Uploaded photos must be resized to a maximum of 2048 px on the long side and served as compressed images; lists must use thumbnails. | Must | Feature test on stored variants |
| NFR-PERF-006 | List pages must paginate or lazy-load beyond 25 items and avoid N+1 queries. | Must | Feature test with query count |
| NFR-PERF-007 | The 3D viewer and its libraries must load only on pages that show a model. | Must | Bundle inspection |

## 2. Security (`NFR-SEC`)

| ID | Requirement | Priority | Check |
| --- | --- | --- | --- |
| NFR-SEC-001 | Every route that reads or changes studio data must authorise the user's membership and permission on the server (see 03). | Must | Feature tests for allowed and forbidden roles |
| NFR-SEC-002 | A client session must grant access to exactly one project. | Must | Feature test: session for project A cannot read project B |
| NFR-SEC-003 | Tracker login must be rate limited: at most 5 failed attempts per 10 minutes per IP and per project code. | Must | Feature test |
| NFR-SEC-004 | Tracker login must return the same error for a wrong code and a wrong number. | Must | Feature test |
| NFR-SEC-005 | Uploaded files must be stored privately and served only through authorised routes or short-lived signed URLs. | Must | Feature test: direct path returns 403/404 |
| NFR-SEC-006 | Uploads must be validated by real content type and size, not by extension alone. Allowed: GLB, JPG, PNG, WebP. | Must | Feature test with a renamed file |
| NFR-SEC-007 | All forms must validate input on the server with Form Requests. | Must | Feature tests for invalid input |
| NFR-SEC-008 | Inertia props and logs must never contain secrets, other users' personal data, or another studio's data. | Must | Code review checklist |
| NFR-SEC-009 | Approval, payment and activity records must be append-only at the application level. | Must | Tests that update and delete paths do not exist or are forbidden |
| NFR-SEC-010 | Authentication must keep the starter's protections (email verification, password rules, optional 2FA and passkeys). | Must | Existing auth tests stay green |

## 3. Privacy (`NFR-PRIV`)

Terumbu processes personal data (names, WhatsApp numbers, home addresses,
photos) and follows the principles of UU No. 27/2022 on personal data
protection (UU PDP).

| ID | Requirement | Priority | Check |
| --- | --- | --- | --- |
| NFR-PRIV-001 | A privacy notice in Indonesian must explain what data is collected, why, who sees it, how long it is kept and how to ask for deletion. | Must | Page exists (PUB-005) |
| NFR-PRIV-002 | Every form that collects personal data must link to the privacy notice; where the studio enters a client's data, the studio must confirm it has the client's consent. | Must | Manual check of forms |
| NFR-PRIV-003 | Public pages must never show a client's name, WhatsApp number, exact address or photos of people. | Must | Feature test on profile output |
| NFR-PRIV-004 | Site photos are visible only to the studio and the project's client. | Must | Covered by NFR-SEC-005 |
| NFR-PRIV-005 | WhatsApp numbers must be masked in the tracker header and in client-visible history (`+62 812-••••-7890`). | Should | Snapshot of tracker |
| NFR-PRIV-006 | Collect only the data a feature needs; no tracking scripts or third-party analytics. | Must | Code review |

## 4. Accessibility (`NFR-A11Y`)

Target: WCAG 2.1 AA, plus the floor in DESIGN.md §11.

| ID | Requirement | Priority | Check |
| --- | --- | --- | --- |
| NFR-A11Y-001 | Touch targets ≥ 44 × 44 px; tracker buttons full width on phones. | Must | Visual check |
| NFR-A11Y-002 | Every interactive element is reachable and usable by keyboard with a visible focus ring. | Must | Keyboard walkthrough |
| NFR-A11Y-003 | Status is never shown by color alone; always icon plus text. | Must | Visual check |
| NFR-A11Y-004 | The tracker works at 200% zoom without horizontal scrolling; body text ≥ 16 px. | Must | Browser zoom check |
| NFR-A11Y-005 | The 3D viewer has a text alternative: a pin list with notes and statuses, preset view buttons, and a way to leave a general (unlocated) revision note. | Must | Screen reader walkthrough |
| NFR-A11Y-006 | The reef meter has a text equivalent (`aria-label="4 dari 7 tahap selesai"`). | Must | Accessibility tree check |
| NFR-A11Y-007 | Motion respects `prefers-reduced-motion`. | Must | OS setting check |
| NFR-A11Y-008 | Text contrast ≥ 4.5:1 (3:1 for large text and UI parts). | Must | Contrast checker |

## 5. Localisation and formats (`NFR-L10N`)

| ID | Requirement | Priority | Check |
| --- | --- | --- | --- |
| NFR-L10N-001 | All UI text is in Indonesian, following the glossary (02 §1) and DESIGN.md §10. | Must | Copy review |
| NFR-L10N-002 | Money shows as `Rp125.000.000` (dot thousands separator, no decimals) and is stored as whole rupiah. | Must | Unit test of formatter |
| NFR-L10N-003 | Dates show as `13 Des 2026`; times in WIB (Asia/Jakarta) with `WIB`. | Must | Unit test of formatter |
| NFR-L10N-004 | WhatsApp numbers accept `08…`, `628…` and `+628…` and are stored in E.164 (`+628…`). | Must | Unit test of normaliser |

## 6. Compatibility (`NFR-COMP`)

| ID | Requirement | Priority |
| --- | --- | --- |
| NFR-COMP-001 | Supported: the two latest versions of Chrome (Android, desktop), Safari (iOS 16+, macOS), Firefox and Edge. | Must |
| NFR-COMP-002 | The tracker and the client side of design review work from 360 px wide upward; studio pages from 360 px with the bottom tab bar. | Must |
| NFR-COMP-003 | Opening a tracker link from the WhatsApp in-app browser works without forcing an external browser. | Must |
| NFR-COMP-004 | When WebGL is unavailable, the viewer falls back to the version's poster image with the pin list. | Should |

## 7. Files and storage (`NFR-FILE`)

| ID | Requirement | Priority |
| --- | --- | --- |
| NFR-FILE-001 | 3D models: GLB only, ≤ 20 MB per file. The upload screen recommends Draco or meshopt compression and textures ≤ 2048 px. | Must |
| NFR-FILE-002 | Images (design images, reference photos, site photos, payment proof): JPG, PNG or WebP, ≤ 10 MB each before resizing. | Must |
| NFR-FILE-003 | Each version stores a poster image (generated in the browser at upload or uploaded by the studio). | Should |
| NFR-FILE-004 | Files are kept while their project exists; files of a cancelled project are kept for the record. | Must |
| NFR-FILE-006 | Uploads are stored on the VPS local disk outside the public web root and served only through authorised routes (D-021). | Must |
| NFR-FILE-005 | Storage per studio is capped at 2 GB in the competition deployment, with a clear message when full. | Could |

## 8. Reliability and operations (`NFR-OPS`)

| ID | Requirement | Priority |
| --- | --- | --- |
| NFR-OPS-001 | The app is publicly hosted on the team's VPS over HTTPS and reachable by judges without credentials or local setup (D-021). | Must |
| NFR-OPS-002 | A daily cron job backs up the database and the uploads folder to a location off the VPS during the competition period (D-021). | Should |
| NFR-OPS-003 | Errors are logged without personal data; a friendly Indonesian error page is shown. | Must |
| NFR-OPS-004 | The full test suite passes in CI or locally before every deploy. | Must |
| NFR-OPS-005 | A single command seeds the demo data on a fresh database (F15). | Must |

## 9. Maintainability (`NFR-MAINT`)

| ID | Requirement | Priority |
| --- | --- | --- |
| NFR-MAINT-001 | Code follows `AGENTS.md` and `.ai/rules`; Pint and the type checker pass. | Must |
| NFR-MAINT-002 | No new dependency without a written reason the team can defend. | Must |
| NFR-MAINT-003 | Each feature's acceptance criteria are covered by Pest feature tests where behaviour is server-side. | Must |

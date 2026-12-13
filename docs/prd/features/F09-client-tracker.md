# F09 · Client tracker

| Field | Value |
| --- | --- |
| Status | Draft |
| Priority | Must |
| Milestone | M2 |
| Solves | P2, P3, P4, G3 |
| Depends on | F02, F03 |
| Last updated | 2026-12-13 |

## 1. Summary

The client opens their project with the project code and their WhatsApp
number, without an account. The tracker answers "sudah sampai mana?" in one
glance, puts the one thing the client needs to do on top, and holds the design
review, payments, costs, site photos and history. It is designed for phones,
because clients arrive from WhatsApp.

## 2. User stories

| ID | As a… | I want to… | So that… |
| --- | --- | --- | --- |
| US-1 | client | open my project from a WhatsApp link without creating an account | I can check it in seconds |
| US-2 | client | see where the project is and what I need to do | I never have to ask the studio |
| US-3 | client | chat the studio from the tracker | I can ask about something I see |
| US-4 | studio owner | know when the client last looked | I know whether a message was seen |

## 3. Functional requirements

| ID | Requirement | Priority |
| --- | --- | --- |
| TRK-001 | The tracker entry page (`/lacak`) must ask for the project code and WhatsApp number; `/lacak/{code}` prefills the code. | Must |
| TRK-002 | Code input must be case-insensitive and accept it with or without `TRB-`, spaces or dashes. Number input follows NFR-L10N-004. | Must |
| TRK-003 | Access is granted only when the code matches a project and the number matches that project's client. Completed, on-hold and cancelled projects remain viewable. | Must |
| TRK-004 | A successful entry must start a client session bound to that one project for 30 days on that device (D-011). One device may hold sessions for several projects, with a switcher. | Must |
| TRK-005 | Failed entries must be rate limited and must not reveal whether the code or the number was wrong (NFR-SEC-003, NFR-SEC-004). | Must |
| TRK-006 | The entry page must link the privacy notice: `Dengan membuka proyek, Anda menyetujui Kebijakan privasi Terumbu.` | Must |
| TRK-007 | The tracker home must show, top to bottom: studio logo and name, project title and code, reef meter, status line, next-action card, title block (*Tahap*, *Revisi*, *Dibayar*, *Sisa*), then sections *Tahap*, *Desain*, *Pembayaran*, *Biaya* (per CST-004), *Kabar lapangan*, *Riwayat*, and the *Chat studio* button (DESIGN.md §7). | Must |
| TRK-008 | The status line must state the current stage and what it waits on, e.g. `Tahap 3 dari 8: Desain 3D, menunggu persetujuan Anda`. | Must |
| TRK-009 | The next-action card must show the single most urgent item in this order: design version awaiting review, other stage awaiting approval, overdue instalment, due instalment. With none: `Tidak ada yang perlu dilakukan sekarang.` | Must |
| TRK-010 | *Chat studio* must open WhatsApp to the studio's number with `Halo {studio}, saya {client} dari proyek {code}.` | Must |
| TRK-011 | The client must be able to sign out of the device (`Keluar dari perangkat ini`). | Must |
| TRK-012 | The tracker must never include internal pins, hidden updates, member contact details, cost data beyond visibility, or other projects' data, in the page or its props. | Must |
| TRK-013 | On-hold, completed and cancelled projects must show a clear banner (`Proyek ditunda: {alasan}`, `Proyek selesai`, `Proyek dibatalkan: {alasan}`) and disable actions. | Must |
| TRK-014 | Rotating the project code must end all client sessions for the project (PRJ-015). | Should |
| TRK-015 | The studio must see when the client last opened the tracker (`Dilihat klien 2 jam lalu`). | Should |
| TRK-016 | The tracker should be installable to the home screen with the studio's name and the project title. | Could |

## 4. Business rules

- The client is identified by possession of the code and the number. This is a
  convenience level of access, not strong authentication (00 §10 risk).
- A client session can approve stages and place pins; those records store the
  client ID, IP and user agent (STG-012).
- Sessions are cookies (HTTP-only, secure, same-site lax).

## 5. Acceptance criteria

**AC-F09-01 · Entry** (TRK-001–TRK-004)
- *Given* project `TRB-7K2M` with client number `+6281234567890`
- *When* someone enters `trb 7k2m` and `0812-3456-7890`
- *Then* the tracker for that project opens and a 30-day session is set.

**AC-F09-02 · Same error** (TRK-005)
- *When* the code is right but the number is wrong, and separately when the code does not exist
- *Then* both show `Kode proyek atau nomor WhatsApp tidak cocok. Cek lagi pesan dari studio.` and both count toward the rate limit.

**AC-F09-03 · Rate limit** (TRK-005)
- *Given* 5 failed attempts from one IP in 10 minutes
- *When* a 6th attempt is made, even with correct data
- *Then* it is refused with `Terlalu banyak percobaan. Coba lagi dalam 10 menit.`

**AC-F09-04 · Scope** (TRK-012, NFR-SEC-002)
- *Given* a session for project A of client C, who also has project B
- *When* the session requests project B's tracker
- *Then* the server redirects to the entry page with code B prefilled.

**AC-F09-05 · Next action** (TRK-009)
- *Given* a design version awaiting review and an overdue instalment
- *When* the client opens the tracker
- *Then* the next-action card shows the design review.

## 6. Edge cases and errors

| Case | Expected behaviour |
| --- | --- |
| Client's number changed | Studio updates the client's number; old sessions keep working until expiry or code rotation. |
| Link opened in the WhatsApp in-app browser | Works without leaving WhatsApp (NFR-COMP-003). |
| Session expired | Entry page with code prefilled: `Sesi berakhir. Masukkan nomor WhatsApp untuk membuka lagi.` |

## 7. Activity events

| Event | Client sees |
| --- | --- |
| `tracker.opened` (once per session per day) | No |

## 8. UI notes

- No app navigation; the studio's identity leads, Terumbu appears only in the
  footer.
- Body text 16 px minimum; buttons full width (NFR-A11Y-001, NFR-A11Y-004).

## 9. Out of scope

- One-time passwords via WhatsApp or SMS (would need a paid API).
- Client accounts that list all their projects across studios.

## 10. Open questions

- OQ-005 · Second client contact, deferred until after the user interviews (D-024).

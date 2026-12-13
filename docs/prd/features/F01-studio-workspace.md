# F01 · Studio workspace and team

| Field | Value |
| --- | --- |
| Status | Draft |
| Priority | Must |
| Milestone | M1 |
| Solves | Foundation for G1–G5 |
| Depends on | Existing auth and teams |
| Last updated | 2026-12-13 |

## 1. Summary

Each studio has its own workspace with its identity (name, logo, category,
city, WhatsApp contact) and a team of members with roles. Built on the
existing `Team`, `Membership` and `TeamInvitation` models (D-001).

## 2. User stories

| ID | As a… | I want to… | So that… |
| --- | --- | --- | --- |
| US-1 | studio owner | set up my studio's identity once | every client message and tracker page shows my brand |
| US-2 | studio owner | invite my team with the right access | they can work without touching money or studio settings |
| US-3 | team member | switch between studios I belong to | I can work for more than one studio |

## 3. Functional requirements

| ID | Requirement | Priority |
| --- | --- | --- |
| WSP-001 | After registration, a user who belongs to no studio (the hidden personal team does not count) must be guided to create one, or wait for an invitation: name, category, city and WhatsApp number are required; logo is optional. | Must |
| WSP-002 | Category must be one of: architecture studio (*Studio arsitektur*), interior studio (*Studio interior*), design-build (*Desain & bangun*), contractor (*Kontraktor*). | Must |
| WSP-003 | The studio's WhatsApp number must be normalised to E.164 (NFR-L10N-004) and used for the client's *Chat studio* button. | Must |
| WSP-004 | The logo must be a square-croppable JPG, PNG or WebP ≤ 2 MB, shown at 40 px in the tracker header and studio sidebar; without a logo, the studio initials are shown. | Must |
| WSP-005 | Owners and admins must be able to edit studio details; changes apply to all projects immediately. | Must |
| WSP-006 | Owners and admins must be able to invite members by email with a role (admin or member) using the existing invitation flow. | Must |
| WSP-007 | Only owners must be able to change roles or remove members; the last owner cannot be removed or demoted. | Must |
| WSP-008 | A user who belongs to several studios must be able to switch studio; the active studio is part of the URL. | Must |
| WSP-009 | The studio settings page must show each role's permissions in plain Indonesian. | Should |
| WSP-010 | A studio must get a default stage template on creation (F03, STG-001). | Must |
| WSP-011 | The starter's personal team must stay hidden: it never appears in the studio switcher, studio lists or URLs, and cannot hold projects (D-020). | Must |

## 4. Business rules

- Role permissions are defined in [03-roles-and-permissions.md](../03-roles-and-permissions.md).
- The studio slug is generated from the name (existing behaviour) and is used
  in the public profile URL (F12).
- Studio deletion is owner-only and soft-deletes; it is blocked while the
  studio has active projects.
- The personal team created by the starter at registration is kept for the
  starter's internals but hidden from users (D-020).

## 5. Acceptance criteria

**AC-F01-01 · First studio** (WSP-001, WSP-010)
- *Given* a newly verified user without a studio
- *When* they submit name, category, city and WhatsApp number
- *Then* the studio is created, they are its owner, a default stage template exists, and they land on the dashboard.

**AC-F01-02 · Member limits** (WSP-006, 03)
- *Given* a user with role `member`
- *When* they try to edit studio details or invite someone
- *Then* the server refuses with 403 and nothing changes.

**AC-F01-03 · Last owner** (WSP-007)
- *Given* a studio with one owner
- *When* that owner tries to change their own role
- *Then* the change is refused with `Studio harus punya minimal satu pemilik.`

## 6. Edge cases and errors

| Case | Expected behaviour |
| --- | --- |
| Invalid WhatsApp number | `Nomor WhatsApp tidak valid. Contoh: 0812 3456 7890.` |
| Invitation to an existing member | `Orang ini sudah menjadi anggota tim.` |
| Logo too large | `Ukuran logo maksimal 2 MB.` |

## 7. Activity events

Studio-level changes are not project events and are not shown to clients.

## 8. UI notes

- Studio settings live under the existing settings area (`/settings/teams`).
- Sidebar per DESIGN.md §7 and D-023: Beranda · Proyek · Template · Tim · Studio.

## 9. Out of scope

- Multiple branches or offices per studio.
- Billing or subscription plans.

## 10. Open questions

None (OQ-001 resolved by D-020).

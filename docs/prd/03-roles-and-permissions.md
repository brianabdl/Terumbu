# 03 · Roles and permissions

| Field | Value |
| --- | --- |
| Status | Draft |
| Last updated | 2026-12-13 |

Terumbu reuses the existing studio roles (`TeamRole`: owner, admin, member)
and adds two unauthenticated actors: the **client** (tracker session for one
project) and the **visitor** (public pages). Every action is authorised on the
server; hiding a button is never the only protection (NFR-SEC-001).

---

## 1. Actors

| Actor | How they are identified | Scope |
| --- | --- | --- |
| Owner | Logged-in user with role `owner` in the studio | Whole studio |
| Admin | Logged-in user with role `admin` | Whole studio, except studio-level destructive actions |
| Member | Logged-in user with role `member` | Day-to-day project work, no money changes |
| Client | Tracker session from project code + WhatsApp number | One project |
| Visitor | Nobody | Public pages only |

A user can belong to several studios with different roles. The active studio
is the one in the URL (`/{current_team}/…`), as in the existing routes.

## 2. Permission matrix

✓ = allowed · — = not allowed · *own* = only records they created

### Studio and team

| Action | Owner | Admin | Member | Client | Visitor |
| --- | --- | --- | --- | --- | --- |
| Edit studio details (name, logo, category, WhatsApp) | ✓ | ✓ | — | — | — |
| Delete studio | ✓ | — | — | — | — |
| Invite members, cancel invitations | ✓ | ✓ | — | — | — |
| Change member roles, remove members | ✓ | — | — | — | — |
| Manage stage templates | ✓ | ✓ | — | — | — |
| Publish or unpublish the studio profile | ✓ | — | — | — | — |

### Projects and stages

| Action | Owner | Admin | Member | Client | Visitor |
| --- | --- | --- | --- | --- | --- |
| View projects | ✓ | ✓ | ✓ | own project | — |
| Create project | ✓ | ✓ | — | — | — |
| Edit project details (title, location, target date) | ✓ | ✓ | — | — | — |
| Change project value | ✓ | ✓ | — | — | — |
| Put on hold, resume | ✓ | ✓ | — | — | — |
| Cancel project (with reason) | ✓ | — | — | — | — |
| Rotate project code | ✓ | ✓ | — | — | — |
| Edit a project's stages (add, rename, reorder pending stages) | ✓ | ✓ | — | — | — |
| Start a stage, mark a non-gated stage done, submit for approval | ✓ | ✓ | ✓ | — | — |
| Approve a gated stage or request revision | — | — | — | ✓ | — |

### Design review

| Action | Owner | Admin | Member | Client | Visitor |
| --- | --- | --- | --- | --- | --- |
| Upload a design version (draft) | ✓ | ✓ | ✓ | — | — |
| Publish a version to the client | ✓ | ✓ | ✓ | — | — |
| Place a revision pin | ✓ ¹ | ✓ ¹ | ✓ ¹ | ✓ | demo only ² |
| Reply in a pin discussion | ✓ | ✓ | ✓ | ✓ | — |
| Set pin status (in progress, done, declined) | ✓ | ✓ | ✓ | — | — |
| Reopen or withdraw a pin | — | — | — | ✓ | — |
| Decide additional work (charge, waive, decline) | ✓ | ✓ | — | — | — |
| Change revision allowance | ✓ | ✓ | — | — | — |

¹ Studio pins are internal notes, never counted as client revisions (DRV-013).
² Landing-page demo only; nothing is saved (PUB-004).

### Money

| Action | Owner | Admin | Member | Client | Visitor |
| --- | --- | --- | --- | --- | --- |
| Edit payment plan | ✓ | ✓ | — | — | — |
| Record a payment | ✓ | ✓ | — | — | — |
| Void a payment (with reason) | ✓ | ✓ | — | — | — |
| View payments | ✓ | ✓ | ✓ | ✓ | — |
| Edit cost estimate and actuals | ✓ | ✓ | — | — | — |
| Set cost visibility for the client | ✓ | ✓ | — | — | — |
| View cost estimate | ✓ | ✓ | ✓ | per visibility | — |

### Site, history, sharing

| Action | Owner | Admin | Member | Client | Visitor |
| --- | --- | --- | --- | --- | --- |
| Post a site update | ✓ | ✓ | ✓ | — | — |
| Edit a site update | ✓ | ✓ | *own* | — | — |
| View activity history | ✓ | ✓ | ✓ | own project ³ | — |
| Open a WhatsApp share | ✓ | ✓ | ✓ | "Chat studio" only | — |
| View published studio profile | ✓ | ✓ | ✓ | ✓ | ✓ |

³ Clients see client-visible events only (ACT-005).

## 3. Implementation notes

- Extend the existing `TeamPermission` enum and `TeamRole::permissions()` with
  the new permissions above instead of adding a parallel role system.
- Client access is a separate guard or session scope bound to one project ID;
  it must never grant access to another project, even of the same studio or
  the same client.
- Every query is scoped to the active studio (invariant 5 in
  [02 §5](02-domain-model.md#5-invariants)).

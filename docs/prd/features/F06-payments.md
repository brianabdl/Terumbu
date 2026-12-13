# F06 · Payments (records only)

| Field | Value |
| --- | --- |
| Status | Draft |
| Priority | Must |
| Milestone | M4 |
| Solves | P2, P4, G2, G4 |
| Depends on | F02, F03 |
| Last updated | 2026-12-13 |

## 1. Summary

Each project has a payment plan of instalments tied to milestones (project
start or a client-approved stage). An instalment falls due when its milestone
is reached. The team records each payment received; both sides see paid, due
and remaining. Mistakes are voided with a reason, never deleted. **No real
money moves through Terumbu.**

## 2. User stories

| ID | As a… | I want to… | So that… |
| --- | --- | --- | --- |
| US-1 | studio owner | tie each instalment to a milestone the client approves | payment requests are backed by finished, agreed work |
| US-2 | client | see what I paid, what is due and what remains | I trust the numbers and pay on time |
| US-3 | studio owner | correct a wrong entry without hiding it | the record stays honest |

## 3. Functional requirements

| ID | Requirement | Priority |
| --- | --- | --- |
| PAY-001 | Owners and admins must be able to define an ordered payment plan: each instalment has a label, an amount and a trigger (project start or one stage of the project). | Must |
| PAY-002 | Amounts can be entered as a percentage of the project value or in rupiah; they are stored in whole rupiah and any rounding remainder goes to the last instalment. | Must |
| PAY-003 | The plan can be saved only when planned instalments add up exactly to the project value; otherwise the difference is shown (`Kurang Rp5.000.000 dari nilai proyek`). | Must |
| PAY-004 | A stage can trigger at most one planned instalment, and linking a stage makes it approval-gated (STG-009, D-004). | Must |
| PAY-005 | Each instalment has a payment term in days (default 7, range 0–90); due date = trigger date + term. | Must |
| PAY-006 | An instalment must become due when its trigger is reached: project start date for *project start*, the approval date for a stage. | Must |
| PAY-007 | Instalment status (scheduled, due, overdue, partially paid, paid, cancelled) must be derived as defined in [02 §3.5](../02-domain-model.md#35-instalment-derived-not-stored). | Must |
| PAY-008 | Owners and admins must be able to record a payment: instalment, amount (≤ unpaid balance), paid-on date (not in the future), method (*Transfer bank*, *Tunai*, *Lainnya*), optional reference (≤ 200 characters) and optional proof image. | Must |
| PAY-009 | Owners and admins must be able to void a payment with a required reason; voided payments stay visible, struck through, with who voided them, when and why. | Must |
| PAY-010 | The project must show a summary: project value, plan total, paid, due now, remaining, and a list of instalments with status and payments. | Must |
| PAY-011 | The client must see the same summary, instalments, payments (with proof thumbnails) and voided entries in the tracker. | Must |
| PAY-012 | Additional-work charges from F05 must appear as instalments of kind *additional work*, outside the PAY-003 sum check, and add to the plan total. | Should |
| PAY-013 | After a payment exists, its instalment cannot be removed or reduced below the paid amount, and the trigger of a due instalment cannot change. | Must |
| PAY-014 | An instalment without valid payments can be cancelled with a reason; planned instalments must then be rebalanced to satisfy PAY-003. | Must |
| PAY-015 | Every payment screen must say `Terumbu hanya mencatat pembayaran. Uang tidak diproses di aplikasi ini.` | Must |
| PAY-016 | New projects should start with a suggested plan: down payment 30% at project start, 20% at design approval, 30% at structure completion, 20% at handover, mapped to the template's stages. | Should |
| PAY-017 | Each recorded payment should have a printable receipt view (*Bukti pembayaran*) with studio, project, amount, date and method. | Could |

## 4. Business rules

- Money is whole rupiah (NFR-L10N-002). No currencies other than IDR.
- Paid = sum of non-voided payments. Remaining = plan total − paid.
- Payments are applied to one instalment; splitting one transfer across two
  instalments means recording two payments.
- A payment record is never edited. To fix one, void it and record a new one.

## 5. Acceptance criteria

**AC-F06-01 · Plan must balance** (PAY-003)
- *Given* a project worth Rp500.000.000
- *When* an admin saves instalments summing to Rp495.000.000
- *Then* the save is refused with `Kurang Rp5.000.000 dari nilai proyek.`

**AC-F06-02 · Due on approval** (PAY-006, STG-014)
- *Given* an instalment triggered by *Desain 3D* with a 7-day term
- *When* the client approves that stage on 10 Jan 2027
- *Then* the instalment is due with due date 17 Jan 2027, and on 18 Jan 2027 it shows overdue if unpaid.

**AC-F06-03 · No overpayment** (PAY-008)
- *Given* an instalment with Rp20.000.000 unpaid
- *When* an admin records Rp25.000.000
- *Then* it is refused with `Jumlah melebihi sisa termin ini (Rp20.000.000).`

**AC-F06-04 · Void, never delete** (PAY-009, NFR-SEC-009)
- *Given* a recorded payment
- *When* an admin voids it with a reason
- *Then* the payment remains with void details, paid totals drop by its amount, the client sees it struck through, and no delete route exists.

**AC-F06-05 · Members cannot record** (03)
- *Given* a member
- *When* they post to the record-payment endpoint
- *Then* the server refuses with 403.

## 6. Edge cases and errors

| Case | Expected behaviour |
| --- | --- |
| Paid-on date in the future | `Tanggal bayar tidak boleh setelah hari ini.` |
| Recording on a scheduled (not yet due) instalment | Allowed (early payment), marked `Dibayar lebih awal`. |
| Project value changed after payments | Prompt to rebalance unpaid instalments; paid amounts stay. |
| Cancelled project with unpaid instalments | Instalments stay visible; no new payments except recording money already received. |

## 7. Activity events

| Event | Client sees |
| --- | --- |
| `payment_plan.changed` (summary of changes) | Yes |
| `instalment.due` (system) | Yes |
| `payment.recorded` (amount, instalment) | Yes |
| `payment.voided` (amount, reason) | Yes |
| `instalment.cancelled` (reason) | Yes |

## 8. UI notes

- Tracker title block: *Dibayar* and *Sisa* (DESIGN.md §7).
- Primary action on the payments tab: `Catat pembayaran`; toast `Pembayaran
  dicatat`. Void uses the danger button `Batalkan pembayaran`.

## 9. Out of scope

- Payment gateways, virtual accounts, QRIS, invoices sent by email.
- Taxes (PPN, PPh) and accounting exports.
- Refunds as a separate flow (record as a note and void if needed).

## 10. Open questions

None.

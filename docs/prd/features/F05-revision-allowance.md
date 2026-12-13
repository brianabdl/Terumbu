# F05 · Revision allowance

| Field | Value |
| --- | --- |
| Status | Draft |
| Priority | Must |
| Milestone | M3 |
| Solves | P1, G1 |
| Depends on | F04; F06 for charging |
| Last updated | 2026-12-13 |

## 1. Summary

Each design stage has an agreed number of revision rounds (for example three).
A new version that answers client pins uses one round. Both sides always see
how many rounds are left. Requests after the allowance is used up are flagged
as additional work before the client sends them, and the studio decides to
charge, waive or decline each one.

## 2. User stories

| ID | As a… | I want to… | So that… |
| --- | --- | --- | --- |
| US-1 | studio owner | agree a number of revision rounds per design stage | my time and margin are protected |
| US-2 | client | see how many rounds I have left | I can group my requests and am never surprised |
| US-3 | studio owner | turn extra requests into an extra payment | additional work is paid, with a record the client saw |

## 3. Functional requirements

| ID | Requirement | Priority |
| --- | --- | --- |
| RVA-001 | Each design stage must have a revision allowance (0–10), copied from the template default and editable by owners and admins until the stage is completed. Changes require a reason and appear in the client's history. | Must |
| RVA-002 | Version 1 of a stage must never count as a round. | Must |
| RVA-003 | A published version must count as one round when it answers at least one client pin that is not additional work (D-007). | Must |
| RVA-004 | Before publishing, the team must see the impact, e.g. `Versi ini menjawab 3 pin dan memakai 1 putaran revisi. Sisa setelah ini: 1 dari 3.` | Must |
| RVA-005 | A version that answers no client pins must not count and must be labelled *Perbaikan dari studio* for both sides. | Must |
| RVA-006 | Rounds used and rounds left must be visible on the tracker's design card and the studio's stage view, e.g. `Revisi: 2 dari 3 terpakai`. | Must |
| RVA-007 | When no rounds are left, placing a client pin must first show: `Jatah revisi sudah habis. Revisi ini dicatat sebagai pekerjaan tambahan dan studio bisa mengenakan biaya.` The pin is saved flagged as additional work with outcome *pending* only after the client confirms. | Must |
| RVA-008 | Owners and admins must decide each pending additional-work pin: *charge* (with amount), *waive* (free of charge) or *decline* (with reason). The client sees the decision. | Must |
| RVA-009 | Charging must create an additional-work instalment (F06, PAY-012) labelled `Pekerjaan tambahan: pin #N`, due on creation, and raise the plan total. | Should |
| RVA-010 | A pending additional-work pin cannot move to in progress or done until it is decided. | Must |
| RVA-011 | A version that answers only additional-work pins must be labelled *Putaran tambahan* and shown as `3 dari 3 terpakai + 1 tambahan`; it never reduces rounds left below zero. | Must |
| RVA-012 | The dashboard must show studio-wide rounds used vs allowed for active design stages (F11). | Should |

## 4. Business rules

- Rounds used = published versions of the stage that count as a round
  (02 §4). Rounds left = max(0, allowance − rounds used).
- Allowance 0 means every client pin on that stage is additional work.
- Raising the allowance later does not re-flag pins already marked additional
  work; the studio can waive them.
- Additional-work amounts are whole rupiah, Rp10.000 to the project value.

## 5. Acceptance criteria

**AC-F05-01 · Round counting** (RVA-002, RVA-003, RVA-005)
- *Given* a design stage with allowance 3
- *When* v1 is published, then v2 answering two pins, then v3 answering none
- *Then* rounds used is 1, v3 is labelled *Perbaikan dari studio*, and rounds left is 2.

**AC-F05-02 · Allowance exhausted** (RVA-007)
- *Given* rounds left is 0
- *When* the client places a pin and confirms the warning
- *Then* the pin is flagged additional work with outcome pending; *and when* the client cancels the warning, no pin is saved.

**AC-F05-03 · Charge** (RVA-008, RVA-009)
- *Given* a pending additional-work pin #7
- *When* the owner charges Rp2.500.000
- *Then* an additional-work instalment `Pekerjaan tambahan: pin #7` of Rp2.500.000 is due, the plan total rises by that amount, and the client sees the decision.

**AC-F05-04 · Blocked until decided** (RVA-010)
- *Given* a pending additional-work pin
- *When* a member sets it to done
- *Then* the server refuses with `Putuskan dulu pekerjaan tambahan ini: tagih, gratiskan atau tolak.`

## 6. Edge cases and errors

| Case | Expected behaviour |
| --- | --- |
| Allowance lowered below rounds already used | Refused: `Jatah tidak bisa lebih kecil dari putaran yang sudah terpakai (2).` |
| Members try to decide additional work | 403 (owners and admins only). |
| Charged instalment later cancelled | Allowed before any payment, with reason; the pin outcome changes to waived. |

## 7. Activity events

| Event | Client sees |
| --- | --- |
| `allowance.changed` (old, new, reason) | Yes |
| `additional_work.flagged` (pin) | Yes |
| `additional_work.decided` (charge amount, waive, decline reason) | Yes |

## 8. UI notes

- Allowance sits in the design card's title block: label *Revisi*, value
  `2 dari 3 terpakai`.
- The exhausted-allowance warning is a bottom sheet with `Lanjutkan sebagai
  pekerjaan tambahan` (primary) and `Batal` (outline).

## 9. Out of scope

- Automatic pricing of additional work.
- Allowances on non-design stages.

## 10. Open questions

None.

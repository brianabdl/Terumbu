# F07 · Cost estimate

| Field | Value |
| --- | --- |
| Status | Draft |
| Priority | Should |
| Milestone | M4 |
| Solves | P4, G4 |
| Depends on | F02 |
| Last updated | 2026-12-13 |

## 1. Summary

The studio shares a summary of the cost estimate (*RAB*) per work item. During
construction, the actual cost per item can be shown next to the estimate so
the client sees where the money goes. The studio chooses how much the client
sees, because actual costs reveal margin (D-014).

## 2. User stories

| ID | As a… | I want to… | So that… |
| --- | --- | --- | --- |
| US-1 | client | see the estimate per work item | I understand what I am paying for |
| US-2 | studio owner | show actual costs next to the estimate when I choose | I build trust without being forced to expose margin |

## 3. Functional requirements

| ID | Requirement | Priority |
| --- | --- | --- |
| CST-001 | Owners and admins must be able to add, edit, reorder and remove cost items: category, description (≤ 200 characters), estimated amount, optional actual amount. | Must |
| CST-002 | Categories must be: *Persiapan*, *Struktur*, *Arsitektur*, *Mekanikal, elektrikal & plumbing*, *Interior*, *Lanskap*, *Lain-lain*. | Must |
| CST-003 | The system must show totals per category and overall for estimate, actual and variance (actual − estimate, only where actual is set). | Must |
| CST-004 | Each project must have a cost visibility setting: *Tidak ditampilkan*, *Estimasi saja* (default) or *Estimasi dan realisasi*. | Must |
| CST-005 | The tracker must show cost data according to the visibility setting, with a note that actual costs are updated by the studio. | Must |
| CST-006 | Changes to cost items must be recorded in history as one summarised event per save, visible to the client when visibility allows. | Should |
| CST-007 | The studio should be able to import cost items from a CSV with columns category, description, estimate, actual. | Could |

## 4. Business rules

- The estimate total is not forced to equal the project value (the value may
  include fees, contingency or margin). The difference is shown to the studio
  only.
- Variance is shown as a signed number with text (`+Rp3.200.000 di atas
  estimasi`) and a status tint per DESIGN.md, never by color alone.

## 5. Acceptance criteria

**AC-F07-01 · Visibility** (CST-004, CST-005)
- *Given* visibility *Estimasi saja* and items with actual amounts
- *When* the client opens the cost tab
- *Then* estimates and totals are shown and no actual or variance values exist in the page or its data.

**AC-F07-02 · Totals** (CST-003)
- *Given* items Struktur estimate Rp100.000.000 actual Rp104.000.000 and Arsitektur estimate Rp80.000.000 with no actual
- *When* totals are shown
- *Then* the estimate total is Rp180.000.000, the actual total is Rp104.000.000 over 1 item, and the variance is +Rp4.000.000 for Struktur only.

## 6. Edge cases and errors

| Case | Expected behaviour |
| --- | --- |
| Visibility *Tidak ditampilkan* | The cost section is absent from the tracker. |
| Negative amount | `Jumlah harus lebih dari 0.` |

## 7. Activity events

| Event | Client sees |
| --- | --- |
| `cost.updated` (items changed, new totals) | Per visibility |
| `cost.visibility_changed` | No |

## 8. UI notes

- A plain table with category subtotals; on phones each category collapses.

## 9. Out of scope

- Detailed unit-price analysis (AHSP), materials and labour breakdown.

## 10. Open questions

None.

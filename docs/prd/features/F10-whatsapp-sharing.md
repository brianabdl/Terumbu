# F10 · WhatsApp sharing

| Field | Value |
| --- | --- |
| Status | Draft |
| Priority | Must |
| Milestone | M2 |
| Solves | P3, G3 |
| Depends on | F02, F09 |
| Last updated | 2026-12-13 |

## 1. Summary

One button opens WhatsApp with a ready-made message to the client for each key
moment. The team reviews and sends it themselves; Terumbu never sends
messages on its own and needs no WhatsApp Business API.

## 2. User stories

| ID | As a… | I want to… | So that… |
| --- | --- | --- | --- |
| US-1 | team member | send the client a correct update with one tap | I do not type the same message again and again |
| US-2 | client | receive a message with a link that opens my project | I get there in one tap |

## 3. Functional requirements

| ID | Requirement | Priority |
| --- | --- | --- |
| WAS-001 | Share buttons must open `https://wa.me/{client number without +}?text={encoded message}` in a new tab or the WhatsApp app. | Must |
| WAS-002 | Messages must exist for: new project, new design version, approval needed, payment due, site update, project finished (templates in §4). | Must |
| WAS-003 | Each message must include the tracker link `/lacak/{code}` and the project code. | Must |
| WAS-004 | The share button must appear where the moment happens: after creating a project, after publishing a version, when a stage awaits approval, on a due instalment, after posting a site update, on project completion. | Must |
| WAS-005 | Before opening WhatsApp, the team member must see a preview of the message and may edit it for this send only. | Should |
| WAS-006 | Opening a share must be logged internally with the template and user (not the edited text). | Should |
| WAS-007 | Messages must use the studio name, not Terumbu, as the sender voice. | Must |

## 4. Message templates

Placeholders in braces. Plain text, no emoji, short lines that read well in
WhatsApp.

| Key | Message |
| --- | --- |
| `project_created` | Halo {client}, proyek *{title}* sudah terdaftar di {studio}.<br>Pantau tahap, desain dan pembayaran di sini:<br>{link}<br>Kode proyek: {code}<br>Masuk dengan nomor WhatsApp ini. |
| `version_published` | Halo {client}, desain *{stage}* versi {n} untuk proyek {title} siap ditinjau.<br>Yang berubah: {note}<br>Putar modelnya dan ketuk bagian yang ingin diubah:<br>{link} |
| `approval_needed` | Halo {client}, tahap *{stage}* proyek {title} menunggu persetujuan.<br>Lihat dan setujui di sini:<br>{link} |
| `payment_due` | Halo {client}, termin *{instalment}* sebesar {amount} untuk proyek {title} jatuh tempo {due_date}.<br>Rincian pembayaran:<br>{link} |
| `site_update` | Halo {client}, ada kabar lapangan baru untuk tahap *{stage}* proyek {title}.<br>Lihat fotonya di sini:<br>{link} |
| `project_completed` | Halo {client}, proyek *{title}* sudah selesai. Terima kasih sudah mempercayakan proyek ini kepada {studio}.<br>Riwayat lengkap proyek tetap bisa dilihat di sini:<br>{link} |

## 5. Acceptance criteria

**AC-F10-01 · Correct link** (WAS-001, WAS-003)
- *Given* client number `+6281234567890` and project `TRB-7K2M`
- *When* a member taps *Kirim ke klien* after creating the project
- *Then* the opened URL starts with `https://wa.me/6281234567890?text=` and the decoded text contains `/lacak/TRB-7K2M` and `TRB-7K2M`.

**AC-F10-02 · Placeholders filled** (WAS-002)
- *When* any template is rendered for a real project
- *Then* no `{placeholder}` remains in the text.

## 6. Edge cases and errors

| Case | Expected behaviour |
| --- | --- |
| Long change note | Truncated to 200 characters with `…` in the message. |
| Desktop without WhatsApp installed | `wa.me` opens WhatsApp Web. |

## 7. Activity events

| Event | Client sees |
| --- | --- |
| `whatsapp.share_opened` (template) | No |

## 8. UI notes

- Button label `Kirim ke klien` with the WhatsApp-neutral message icon from
  the project icon set (no WhatsApp logo, to respect trademarks).

## 9. Out of scope

- Automatic sending, scheduled reminders, delivery or read receipts.

## 10. Open questions

None.

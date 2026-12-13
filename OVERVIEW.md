# Feature Reference: Terumbu

> Rough product outline. Describes what Terumbu does, not how it is built.

---

## 1. The idea

**Terumbu** is a transparent project workspace for small architecture studios,
interior studios and design-build contractors. It follows a project from the
first sketch to the handover of the finished building.

The studio shares every stage, design, revision, payment and site photo with
the client in one place. The client follows the project without creating an
account, reviews the design directly on an interactive 3D model, and marks
exactly what they want changed by tapping on it.

**Sub-theme:** 2, Economy & Digital Empowerment (UMKM / creative economy).
**SDG:** 8, Decent Work and Economic Growth.

### Why architecture and design-build

- Architecture is one of Indonesia's 17 creative-economy subsectors
  ([Kompas](https://money.kompas.com/read/2021/09/18/150044626/pahami-17-subsektor-ekonomi-kreatif-indonesia-beserta-contohnya?page=all)),
  and most studios and contractors are small enough to count as UMKM under
  PP 7/2021: micro means capital up to Rp1 billion or yearly sales up to
  Rp2 billion; small means up to Rp5 billion or Rp15 billion
  ([DDTC: PP 7/2021](https://perpajakan.ddtc.co.id/id/sumber-hukum/peraturan-pusat/peraturan-pemerintah-7-tahun-2021),
  [Databoks](https://databoks.katadata.co.id/ekonomi-makro/statistik/46c70933847f880/inilah-kriteria-umkm-berdasarkan-hasil-penjualannya-menurut-pp-7-nomor-2021)).
- Roughly 86–92% of construction businesses in Indonesia are in the "small"
  class, depending on the source and how they are counted
  ([SIJKT PU](https://sijkt.pu.go.id/portaldata/bujk/sbu-reguler),
  [Bina Konstruksi PU](https://binakonstruksi.pu.go.id/informasi-terkini/sekretariat-direktorat-jenderal/sekjen-kementerian-pu-terima-laporan-kinerja-100-hari-lpjk/)).
- UMKM make up 65.5 million businesses, about 61% of GDP and about 97% of the
  workforce ([Antara](https://www.antaranews.com/berita/4968741/kementerian-umkm-sebut-655-juta-umkm-serap-119-juta-tenaga-kerja),
  [Liputan6](https://www.liputan6.com/bisnis/read/5665709/kontribusi-umkm-ke-pdb-indonesia-tembus-rp-9580-triliun)).
- Building projects involve large sums, long timelines and many decisions, so
  trust between client and studio matters more than in almost any other small
  business.

### Problem

- **Endless, vague revisions.** Clients ask for changes like "make the front
  look different". Studios redo work without a clear record, and their margin
  disappears. Research shows design changes are one of the biggest causes of
  delays and cost overruns in building projects.
- **Approvals are not recorded.** Decisions happen in chats and calls, so later
  nobody can prove what was agreed. Slow or unrecorded approvals are a common
  cause of construction disputes in Indonesia.
- **Progress is not transparent.** Clients cannot easily see what is happening
  on site, and reported progress does not always match reality.
- **Payments get disputed.** Clients question instalments when they cannot see
  what was finished. Small contractors are the most vulnerable to late payment.
- **Small studios cannot prove their track record.** Without a record of
  finished projects, they struggle to win bigger clients.

### Impact

- Revisions become precise, recorded and limited, so studios protect their
  time and margin.
- Every approval and payment has a clear, shared record, which prevents
  disputes.
- Clients trust the process because they can see the project at any time.
- Small studios build a verified reputation that helps them grow.

### Theme story

A coral reef (*terumbu karang*) is built by countless small polyps that together
sustain a whole ocean. A building, and a studio's reputation, is built the same
way: one small, recorded step at a time. This ties into "Champions of the Deep"
and shapes the visual identity (deep-ocean navy, a coral accent, white space).

---

## 2. Who uses it

- **Studio owner and team:** manage projects, designs, revisions, payments and
  site updates.
- **Client:** follows their project with a project code and their WhatsApp
  number, reviews designs, requests revisions and approves stages. No account
  needed.
- **Visitor:** learns about Terumbu, tries the 3D demo and can open the project
  tracker.

---

## 3. Features

### Studio workspace
- Each studio has its own workspace with name, logo, category and WhatsApp
  contact.
- The owner invites team members with different levels of access.

### Projects
- A project has a client, a title, a location, a total value and a target
  completion date.
- Each project gets a unique, easy-to-read code.
- Project types: new house, renovation, interior, and other building work.
- Progress fills up automatically as stages are completed.
- Late projects are flagged.
- Projects can be put on hold, completed, or cancelled with a reason.

### Project stages
- Reusable stage templates per studio, for example: survey, concept, 3D design,
  working drawings, cost estimate, construction stages, handover.
- Each stage can require the client's approval before the next one starts.
- The team posts updates on each stage with notes and photos.

### 3D design review (headline feature)
- The studio uploads the 3D design model for a design stage. Every upload is a
  new version with a short note on what changed.
- The client opens the model on their phone or computer, rotates and zooms it,
  and switches between preset views (front, side, top, interior).
- **The client taps any part of the model to leave a revision pin** with a note
  and an optional reference photo. The view they were looking at is saved with
  the pin.
- Each pin has its own discussion between client and studio.
- The studio marks each pin as in progress, done, or declined with a reason.
- Clicking a pin brings the view back to exactly what the client saw.
- The client can compare versions to see what changed.
- When everything is right, the client approves the design and the project
  moves on.
- The same pins work on flat images such as renders and floor plans, for stages
  without a 3D model.

### Revision allowance
- Each design stage has an agreed number of revision rounds, for example three.
- Each new version that answers the client's pins uses one round.
- Both sides always see how many rounds are left.
- Requests beyond the allowance are marked as additional work, which the studio
  can turn into an extra payment.

### Payments (records only)
- The project's payment plan is split into instalments tied to milestones, for
  example: down payment, design approved, structure finished, handover.
- An instalment becomes due when its milestone is approved by the client.
- The team records each payment received. The app shows what is paid, due and
  remaining.
- Mistakes are cancelled with a reason, not deleted.
- No real money is processed in the app.

### Cost estimate
- The studio shares a summary of the cost estimate per work item.
- As the project goes on, the actual cost per item is shown next to the
  estimate, so the client sees where the money goes.

### Site progress
- During construction, the team posts dated photos and notes from the site.
- Updates are grouped by construction stage.

### Client tracker
- The client enters the project code and WhatsApp number to open their project.
- Shows stages, progress, the 3D design review, revision pins, payments, the
  cost summary and site photos.
- Designed for phones, since clients arrive from WhatsApp.

### WhatsApp sharing
- One button opens WhatsApp with a ready-made message to the client: new
  project, new design version, approval needed, payment due, site update,
  project finished.
- The team reviews and sends it themselves.

### Dashboard
- Overview for the studio: active projects, late projects, designs waiting for
  client review, open revision pins, revision rounds used, payments due.
- A "needs action" list: new revision pins, overdue stages, unpaid instalments.
- Recent activity across all projects.

### Verified studio track record
- A public profile built only from real project data: projects completed,
  on-time rate, client approvals, average revision rounds.
- The studio can share it with new clients or lenders.
- Clients' personal details are never shown.

### Activity history
- Every important event is recorded: approvals, revision pins, new versions,
  payments, stage changes.
- Clients see the history of their own project.

### Public pages
- Landing page explaining what Terumbu is, with an interactive 3D demo where
  visitors can try leaving a revision pin.
- Project tracker entry.
- Verified studio profiles.
- Privacy notice.

### Demo content
- Fictional studios, clients and projects in every state, including a sample
  house model with revision pins and several versions.
- Demo login and tracker codes for judges.

---

## 4. Evidence

Studies and data that support the problem.

### Design changes and revisions

- Design changes caused 56.5% of cost overruns and 40% of delays at a large
  Indonesian contractor (127 practitioners).
  [Ramadhan et al., 2025](https://consensus.app/papers/details/w:7c46dcb9-41f3-4547-aa5d-83471c116039/)
- Design changes caused 5–20% time and cost overruns in Malaysian building
  projects; top causes were changed requirements and added or removed scope
  (338 respondents).
  [Yap et al., 2017](https://consensus.app/papers/details/w:a5376700-e038-483a-8abb-932b5fcba299/)
- Design changes can push building costs 5–40% over budget, and most can be
  prevented with better communication and coordination.
  [Aslam et al., 2019](https://consensus.app/papers/details/w:cb4dc8cf-9477-4414-b892-9ef89a5a1614/)
- In residential projects, 53.8% of consultants named constant scope changes by
  clients as a main challenge.
  [Ogunleye et al., 2026](https://consensus.app/papers/details/w:20c59b0e-77db-4466-b7a3-3ab1d5709ef0/)

### Disputes and approvals in Indonesia

- Ambiguous, flawed or incomplete contracts drive construction disputes
  (451 Indonesian respondents).
  [Wati et al., 2024](https://consensus.app/papers/details/w:6074f1c4-00bd-4f63-a463-ff25d4d136f6/)
- 35.2% of one Indonesian project owner's construction contracts ended in a
  dispute, taking 16.38 months on average to resolve.
  [Barnado et al., 2024](https://consensus.app/papers/details/w:68c627d0-86c2-4b05-9b6a-fe2f64e432a0/)
- Changed drawings and poor handling of drawing-change approvals cause disputes
  for small, medium and large contractors in South Sulawesi.
  [Putra et al., 2025](https://consensus.app/papers/details/w:316ffc60-3a54-471d-995b-ec4636032a37/)
- Design and specification conflicts, owner-ordered schedule changes and slow
  drawing approvals top the causes of claims in Jambi.
  [Maryan et al., 2026](https://consensus.app/papers/details/w:c2a316e5-47f8-408f-b63b-dbac5451adcd/)
- A systematic review lists eight core causes of disputes, including
  owner-initiated scope changes, late or missing payments and poor design
  quality.
  [Silva et al., 2023](https://consensus.app/papers/details/w:0d23a894-b0e3-40da-ae38-340c9cff81c6/)

### Payments

- Small and medium contractors in developing countries are the most likely to
  suffer late or missing payments.
  [Peters et al., 2019](https://consensus.app/papers/details/w:29b16cca-32a8-458d-90e2-22577e5b0f90/)
- Late payment occurred in 77% of projects and 46% of payments in a UK
  subcontractor case study.
  [Bolton et al., 2022](https://consensus.app/papers/details/w:a5c7fcfe-8873-4b80-a3e4-fe423a57851c/)
- Smaller contractors with thin cash buffers are the most vulnerable to payment
  delays.
  [Preisz, 2025](https://consensus.app/papers/details/w:d3e86dec-1822-407d-a191-ece9aa0e247b/)
- 41.9% of contractors in residential projects struggle with clients not having
  funds ready.
  [Ogunleye et al., 2026](https://consensus.app/papers/details/w:20c59b0e-77db-4466-b7a3-3ab1d5709ef0/)

### Progress and communication

- A two-storey house project in Cikarang faltered when reported progress did not
  match verified progress, and recovered once progress was verified and
  documented.
  [Ramadhansyah et al., 2026](https://consensus.app/papers/details/w:7953180b-6962-4c4e-bce9-f5c7dda33aad/)
- A mobile progress-reporting app with text, photos and video helped supervise
  Indonesian construction work.
  [Darma et al., 2021](https://consensus.app/papers/details/w:6d309494-6693-4371-ae66-28ebf760c78c/)
- Mobile apps measurably improve communication and contract management in
  construction projects.
  [Kunkcu et al., 2025](https://consensus.app/papers/details/w:ee8bc509-9bad-4926-8e65-96520b2f898f/)

### Consumer complaints

- In 2024, YLKI (the Indonesian consumer protection foundation) received 49
  individual and 177 group housing complaints; unfinished construction was the
  largest issue (30%). Most of these concern housing developers rather than
  small contractors.
  [Antara](https://www.antaranews.com/berita/4606362/ylki-menerima-1675-aduan-sepanjang-2024-didominasi-jasa-keuangan),
  [Industri Properti](https://www.industriproperti.com/nasional/catatan-ylki-sektor-perumahan/)

### Gaps

- Most Indonesian studies cover government projects or large contractors, and
  several figures come from other countries. Present those as global patterns.
- Research on small residential projects in Indonesia is limited, so the team
  should run a short survey or interviews with studios, contractors and
  clients.

---

## 5. Competition checklist

- [ ] Original idea, code and design; no templates or website builders.
- [ ] Clearly fits Sub-theme 2, with problem and impact visible in the app.
- [ ] No SARA, pornography or promotional content; fictional studios only.
- [ ] Own or properly licensed icons, logo, fonts, photos and 3D models.
- [ ] Privacy notice and consent wherever personal data is entered.
- [ ] Publicly hosted, with demo accounts for judges.
- [ ] Public GitHub repository holding the whole app.
- [ ] Demo video on Google Drive with viewer access.
- [ ] Every team member can explain every part of the code.

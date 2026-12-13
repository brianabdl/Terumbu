# 01 · Personas and journeys

| Field | Value |
| --- | --- |
| Status | Draft |
| Last updated | 2026-12-13 |

All names are fictional. Personas are working hypotheses until validated in the
interviews described in [00 §9](00-product.md#9-assumptions-and-validation).

---

## 1. Personas

### PER-01 · Studio owner: Sri, 38, principal of "Studio Ruang Lapang", Malang

- **Studio:** 5 people (2 architects, 1 drafter, 1 site supervisor, Sri).
  6–10 active projects, mostly houses and renovations worth Rp300 million to
  Rp2 billion. Counts as a micro or small business under PP 7/2021.
- **Tools today:** WhatsApp groups per project, Google Drive folders, Excel
  for payment plans, SketchUp and Enscape for 3D.
- **Goals:** stop endless free revisions; get paid on time; win bigger clients
  with proof of past work.
- **Frustrations:** "Clients approve on a call, then deny it a month later."
  Scrolling chat history to prove what was agreed.
- **Needs from Terumbu:** one screen that shows what needs her attention; a
  record she can point to; a profile she can send to a new client or a bank.

### PER-02 · Studio team member: Dimas, 26, architect and site supervisor

- **Device:** mid-range Android on site, often on a weak 4G signal; laptop in
  the studio.
- **Goals:** upload a new version quickly, see exactly what the client wants
  changed, post site photos without a separate report.
- **Frustrations:** vague feedback ("bikin lebih modern"); re-sending the same
  photos to three people.
- **Needs:** pins with a saved camera view; posting an update in under a minute
  from his phone.

### PER-03 · Client: Pak Hendra, 52, building a family house

- **Device:** Android phone, large text setting, opens everything from
  WhatsApp. Not comfortable creating accounts.
- **Goals:** know the project is moving and the money is well spent; get the
  house he imagined.
- **Frustrations:** cannot read floor plans; does not know what he already
  paid for; hesitant to "bother" the studio with questions.
- **Needs:** one glance answers "sudah sampai mana?"; tap the model to say
  what he wants; see paid, due and remaining at any time.

### PER-04 · Visitor: Rina, 31, comparing studios for a renovation

- **Goals:** pick a studio she can trust.
- **Needs:** a studio profile with real numbers (completed projects, on-time
  rate, revision rounds) and a way to contact the studio.

### PER-05 · Competition judge

- **Context:** reviews many entries; has minutes, not hours; uses a laptop.
- **Needs:** demo credentials and tracker codes on screen, seeded projects in
  every state, a clear story from problem to impact.

---

## 2. Journeys

Each journey lists the steps and the features that carry them. These journeys
are the basis for end-to-end checks before each milestone.

### J1 · Studio onboarding (PER-01)

1. Sri registers and creates the studio workspace: name, logo, category,
   city, WhatsApp number. **F01**
2. She reviews the default stage template and edits it to match her process.
   **F03**
3. She invites Dimas as a member. **F01**

*Done when:* the studio has a template and at least one teammate within
10 minutes of registering.

### J2 · Start a project and bring the client in (PER-01 → PER-03)

1. Sri creates a project: client name and WhatsApp number, title, location,
   type, value, target date, stage template. **F02, F03**
2. She sets the payment plan and revision allowance. **F06, F05**
3. Terumbu generates a project code. She taps *Kirim ke klien*, WhatsApp opens
   with a ready message and tracker link; she sends it. **F10**
4. Pak Hendra taps the link, enters his WhatsApp number and sees his project.
   **F09**

*Done when:* the client sees the right project on his phone with no account.

### J3 · Design review loop (PER-02 ↔ PER-03), the headline journey

1. Dimas uploads the 3D model for the *Desain 3D* stage with a change note and
   publishes version 1. **F04**
2. Sri shares *Desain siap ditinjau* on WhatsApp. **F10**
3. Pak Hendra rotates the model, switches to the front view, taps the roof and
   leaves a pin: "Atap dibuat lebih landai" with a reference photo. **F04**
4. Dimas opens the pin; the view jumps to exactly what the client saw. He
   replies, marks it in progress, then done. **F04**
5. Dimas publishes version 2, which answers the pin. One revision round is
   used; both sides see "Sisa revisi: 2 dari 3". **F05**
6. Pak Hendra compares v1 and v2, then taps *Setujui desain*. The approval is
   recorded and the next stage unlocks. **F03, F13**

*Done when:* every pin has an outcome, the approval names the version, and the
allowance is up to date.

### J4 · Payment milestone (PER-01 ↔ PER-03)

1. The client approves the design stage; the linked instalment "Desain
   disetujui" becomes due. **F06**
2. Sri shares *Tagihan jatuh tempo* on WhatsApp. **F10**
3. The client transfers money outside Terumbu. Sri records the payment with
   date, method and proof photo. **F06**
4. Both see the updated paid, due and remaining totals. **F06, F09**

*Done when:* the instalment shows as paid with an audit trail.

### J5 · Construction and handover (PER-02 → PER-03)

1. During each construction stage, Dimas posts dated photos and notes from the
   site. **F08**
2. The client follows updates grouped by stage; costs show estimate next to
   actual. **F08, F07**
3. Each payment-linked construction stage is approved by the client. **F03**
4. At handover the client approves the final stage; the project completes and
   counts toward the studio's track record. **F02, F12**

### J6 · Judge demo path (PER-05), target under 5 minutes

1. Landing page: read the problem, try placing a pin on the demo house.
   **F14**
2. Open the tracker with a demo code from the landing page; see a project
   awaiting design review. **F09, F15**
3. Place a pin, see remaining revision rounds. **F04, F05**
4. Log in as the demo studio owner; see the pin in *Perlu tindakan*, open it,
   reply, mark done. **F11, F04**
5. Open a project under construction: payments, cost summary, site photos.
   **F06, F07, F08**
6. Open the public profile of the demo studio. **F12**

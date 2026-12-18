# DESIGN.md: Terumbu

Design rules for every Terumbu screen. Read this before building or restyling
any page, and use only the tokens below.

**Character.** Calm, precise and trustworthy, like a well-kept drawing set.
Deep-sea navy ink on clean paper, one family of type, quiet structure, and a
single memorable element: the coral reef meter that grows as a project moves.
Clients trust a studio with hundreds of millions of rupiah here, so nothing
looks like a toy.

---

## 1. Brief

- **Subject:** a transparent project workspace for small architecture studios,
  interior studios and design-build contractors in Indonesia (see
  OVERVIEW.md).
- **Audiences:** the studio owner on a laptop or a mid-range Android phone;
  the client who taps a link from WhatsApp, often older and in a hurry; the
  competition judges.
- **Primary job:** answer "sudah sampai mana?" in one glance, and turn every
  revision, approval and payment into a clear, shared record.

## 2. Principles

1. **One glance, one answer.** Every project screen leads with where the
   project is and what happens next. Everything else is secondary.
2. **Progress is the reward.** The only celebratory, memorable element is the
   reef progress (section 6). Spend boldness there and keep the rest quiet.
3. **Ink on paper.** Navy ink on white and paper. Color is reserved for
   meaning (status, revision marks, the reef), never for decoration.
4. **Structure from the drawing set.** Title blocks, thin rules and aligned
   columns organise information instead of floating cards and shadows.
5. **Plain Indonesian.** Short, active, everyday words a client's parent
   would understand.

## 3. Color

### Base palette

| Name | Token | Hex | Role |
| --- | --- | --- | --- |
| Deep sea | `ink` | `#0b2545` | Text, icons, primary buttons, dark bands |
| Deep sea hover | `ink-hover` | `#17375f` | Hover on ink fills |
| Coral | `coral` | `#ff6f59` | Brand, the reef meter, new revision pins. Never a button |
| Paper | `paper` | `#f4f7f9` | Alternate section bands, image wells, read-only fields |
| White | `white` | `#ffffff` | Canvas, sheets |

### Supporting

| Token | Hex | Use |
| --- | --- | --- |
| `ink-muted` | `#56657a` | Secondary copy, captions, labels |
| `line` | `#dbe3ea` | Dividers, sheet borders |
| `line-strong` | `#b8c6d3` | Input and outline-button borders, list rules |
| `focus` | `#3b82f6` | Focus ring |

### Status (tinted fill, dark text of the same hue)

| State | Fill | Text | Icon |
| --- | --- | --- | --- |
| Belum mulai, Ditunda | `paper` + `line` border | `ink` | empty circle / pause |
| Dikerjakan | `progress-soft` `#e3edfb` | `progress` `#1d5fbf` | dot |
| Menunggu persetujuan, pekerjaan tambahan | `waiting-soft` `#fdf0c8` | `waiting` `#7a5300` | hand |
| Revisi diminta, Terlambat | `danger-soft` `#fce8e5` | `danger` `#b3261e` | return arrow / clock |
| Selesai, Disetujui, Lunas | `success-soft` `#e2f3e9` | `success` `#17693f` | check |
| Dibatalkan | `paper` | `ink-muted`, struck | cross |

Solid `progress`, `waiting` and `success` fills take white text (revision pin
markers). Status always pairs color with an icon and a text label.

## 4. Typography

One family: **Plus Jakarta Sans** (400 to 800), designed in Jakarta, self-hosted
through the Vite font plugin. Hierarchy comes from size, weight and tracking,
not from a second display face.

| Style | Token | Size / line height / tracking | Weight | Use |
| --- | --- | --- | --- | --- |
| Display | `text-display` | 56 / 1.04 / -0.02em (36 on phones) | 800 | Landing hero and the 56,5% claim figure on the problem deck |
| Title | `text-title` | 36 / 1.12 / -0.015em | 700 | Page and section titles |
| Heading | `text-heading` | 24 / 1.25 / -0.01em | 700 | Card titles, step names |
| Subheading | `text-subheading` | 18 / 1.4 | 600 | Lead paragraphs, FAQ questions |
| Body | `text-body` | 16 / 1.6 | 400 | Default copy |
| Small | `text-small` | 14 / 1.5 | 400 to 600 | Captions, labels; never smaller |
| Button | `text-button` | 15 / 1 | 600 | Buttons |

Project codes such as `TRB-7K2M` use Small 600 with 0.08em tracking and
tabular figures. Amounts use tabular figures and the Indonesian format
`Rp1.250.000` (no space, as in NFR-L10N-002 and D-025).

Rules: sentence case everywhere; no all-caps labels; no eyebrows above
headings; no single highlighted word in a headline; body lines under 70
characters.

## 5. Shape, depth and spacing

### Radius

| Token | Value | Use |
| --- | --- | --- |
| `rounded-control` | 10px | Buttons, inputs, icon buttons |
| `rounded-panel` | 14px | Panels inside a sheet |
| `rounded-sheet` | 20px | Sheets: tracker card, demo workspace, profile card |
| `rounded-full` | 9999px | Badges, avatars, pins, the reef meter |

### Depth

- Flat. Separation comes from 1px `line` borders and `paper` bands.
- No drop shadows, except a modal over `ink` at 40%.
- Key sheets may look raised by placing a second border-only sheet 8 to 10px
  behind them, offset down and right. The problem deck shows its three cards as
  slightly narrower sheets peeking 12 and 24px below the front, using only
  offset, scale and border. Both read as stacked drawing paper, never as blur.
- Dark bands (`ink`) may carry the faint drafting grid (`bg-drafting-grid`).

### Spacing

Base 4px; scale 4, 8, 12, 16, 24, 32, 48, 64, 80, 112. 80 to 112 between
landing sections.

### Widths and breakpoints

Tracker designed at 360px first. The entry form stays 480px max; the project
page is one 480px column on phones, 640px on tablets, and from 1024px a
1100px two-column layout (work on the left, a 380px rail with the title
block, chat and session on the right). Design review is 1100px. Sheets sit
at the bottom on phones and float as a centered 480px panel from 768px.
Below the next-action card the project page shows one section at a time
behind a sticky tab bar (Tahap, Pembayaran, Biaya, Kabar lapangan, Riwayat;
empty ones hidden, the open one kept in `?bagian=`). Stages fold to the
moving stages plus one either side, and paid instalments fold away, until
the client asks for all.
Dashboard 1280px. Landing 1152px.
Breakpoints 640, 768, 1024, 1280.

## 6. The signature: reef progress

The one memorable element. It replaces a plain progress bar everywhere an
project's progress is shown.

- A row of rounded segments, one per stage, with 4px gaps. Finished stages
  fill in `coral`; remaining stages stay `line`. It reads as a reef built
  piece by piece while staying a plain, legible progress bar.
- Count and label beside it, Body 600 with tabular figures: `4 dari 7 tahap`.
- When a stage completes or the client approves, the new segment fills from
  the left (450ms). This is the only automatic animation in the product.
- When the project is done, the meter turns into a small full reef
  illustration (team-made) with `Proyek selesai`.
- Small version (8px tall) in lists and cards; large version (10px) on the
  tracker and project detail.

## 7. Layouts

Left-aligned text everywhere except the tracker's single status line and empty
states, which are centered.

### Client tracker (phone, from WhatsApp)

```
┌──────────────────────────┐
│ [logo] Studio Ruang Lapang│  studio name, no app navigation
│                          │
│ Rumah tinggal Cempaka    │  Heading
│ TRB-7K2M                 │  project code
│ ▬▬▬▬▭▭▭ 4 dari 7 tahap   │  reef progress
│                          │
│ ┌──────────────────────┐ │  the one thing to do, if any
│ │ [3D model, pins]     │ │  rotatable model
│ │ Desain 3D versi 2    │ │
│ │ siap ditinjau        │ │
│ │ [Setujui] [Revisi]   │ │  primary + outline
│ └──────────────────────┘ │
│ Tahap      │ Revisi      │  title block: label above value
│ Dibayar    │ Sisa        │
│                          │
│ Riwayat                  │  timeline, newest first
│ [ Chat studio ]          │  opens WhatsApp
└──────────────────────────┘
```

### Owner dashboard (desktop)

```
┌────────┬────────────────────────────────────────────┐
│ side   │ Halo, Bu Sri                [+ Proyek baru]│
│ bar on │                                            │
│ paper  │ Perlu tindakan (3)                         │
│        │ ┌ Revisi: Rumah Cempaka ─ reef ─ [Buka] ┐  │
│ Beranda│ ┌ Terlambat: Renovasi dapur ─ reef [Buka] ┐│
│ Proyek │                                            │
│Template│ Aktif 12 · Terlambat 2 · Belum lunas 5     │  plain counts in one row
│ Tim    │                                            │
│ Studio │ Proyek aktif            Aktivitas terbaru  │
│        │ list with reef meters   feed               │
└────────┴────────────────────────────────────────────┘
```

On phones the sidebar becomes a bottom tab bar (64px, icon plus label).

### Landing hero

Opens with the product doing its job, not a stats block: a phone-sized
tracker card for a fictional project on a deep-sea band with the drafting grid, with the reef meter
filling one stage on load (the page's single orchestrated moment).

```
┌──────────────────────────────────────────────────┐
│ deep sea band                                    │
│ Klien tahu proyeknya sudah      ┌────────────┐   │
│ sampai mana, tanpa bertanya     │ tracker    │   │
│ di WhatsApp.                    │ card, reef │   │
│ [Daftarkan studio] [Coba pin]   │ grows once │   │
│                                 └────────────┘   │
├──────────────────────────────────────────────────┤
│ Problem with sourced figures, then Cara kerja    │  steps numbered because they are a sequence
│ 3D revision-pin demo: rotatable model + pin list │  the page's working proof
│ Features, track record, tanya jawab, closing CTA │
└──────────────────────────────────────────────────┘
```

## 8. Components

**Button** (height 48, or 44 small; `rounded-control`; padding 0 20; Button text)

| Variant | Fill | Text | Use |
| --- | --- | --- | --- |
| Primary | `ink` | white | The one main action per screen |
| Outline | white, 1px `line-strong` border | `ink` | Cancel, back, Minta revisi |
| Inverse | white | `ink` | Main action on an `ink` band |
| Outline inverse | transparent, white 35% border | white | Secondary action on an `ink` band |
| Danger | `danger` | white | Batalkan proyek, Batalkan pembayaran |
| Disabled | `paper` | `ink-muted` | |

Hover darkens or tints the fill; no lift, no 3D edge. One primary button per
screen. Labels say what happens: `Simpan proyek`, `Setujui tahap`, `Catat
pembayaran`; never `Submit` or `OK`. No arrows appended to labels.

**Project card:** white, 1px `line` border, `rounded-sheet`, padding 24.
Title, client, small reef meter, due date, status badge. The whole card is a
link; hover turns the border `line-strong`.

**Input:** height 44 to 48, `rounded-control`, 1px `line-strong` border, white
fill, body text. Label above, always visible. Focus: `focus` border plus a 3px
`focus` ring at 20%. Error: `danger` border plus a message under the field
with an icon that says how to fix it.

**Badge:** pill, 4px 10px, Small 600, sentence case, tinted status fill from
section 3 with its icon.

**Timeline step:** 32px round marker (status fill and icon), 2px connector in
`line` that turns `success` between finished steps, then step
name, date, note and a photo row (`rounded-control`, tap to enlarge).

**Empty state:** centered, small team-made sea illustration, one sentence on
what this area is for, and the action that fills it: `Belum ada proyek.
Buat proyek pertama untuk mulai melacak.` `[Buat proyek]`.

## 9. Motion

Built with Motion (`motion/react`, formerly Framer Motion), loaded through
`LazyMotion` with DOM features only. Helpers live in
`resources/js/components/landing/motion.tsx`.

- One curve everywhere: `cubic-bezier(0.2, 0.8, 0.2, 1)`. 150ms for hover,
  focus and selection; 600 to 900ms for entrances.
- **Hero, on load:** the headline rises word by word out of a mask, then the
  lead, buttons and audience line fade up, and the tracker card slides in.
  Its reef meter fills one stage once the card has landed. The card drifts up
  slightly slower than the page while scrolling away.
- **Sections, once, when a third is on screen:** headings use the same word
  rise; paragraphs fade up after them. Lists arrive in sequence. Rules are
  drawn left to right like lines on a drawing sheet (Cara kerja, features).
  Figures count up from zero (problem figures, studio profile), and the
  profile's reef meter fills stage by stage.
- **Scroll-linked (tied to scroll position, in
  `resources/js/components/landing/scroll-effects.tsx`):** the hero content
  sinks and fades while the band's bottom corners round off, so the page
  slides over it; the tracker card rises faster than the copy. One rule is
  drawn through the three Cara kerja steps as the visitor scrolls, lighting
  each step as it arrives. The demo workspace and studio profile lean back and
  lay flat like a drawing set on a desk. Feature tiles stay on the grid and
  arrive in sequence without drifting. The closing band's drafting grid slides
  while its content settles to full size.
- **Problem card deck:** clicking the front card or using the arrow buttons
  cycles 01 → 02 → 03 → 01, with no auto-advance. The next card rises from
  12px behind while the card that leaves settles 24px behind it (500ms). The
  deck keeps the height of its tallest card so the controls never jump. Only
  the front card is a control; cards behind are hidden from assistive tech.
  Arrow keys move between cards and a polite live region announces each
  change.
- **Responses:** FAQ answers slide open and closed; the plus turns into a
  cross. Buttons, links and form fields transition on hover and focus.
- Nothing else loops, and there is no seasonal overlay on any section. No
  hover lift on cards.
- `prefers-reduced-motion`: `MotionConfig reducedMotion="user"` drops
  movement, the hero starts open and fully lit, scroll-linked values stay at
  rest, figures show their final value, the reef meter fills without growing,
  and deck cards swap in place without sliding.

## 10. Writing

- Indonesian, conversational, sentence case. Never "kamu": it is too casual
  for clients who may be older. Phrase without a pronoun where possible
  (`Desain siap ditinjau`); when a sentence needs one, use "Anda"
  (`Tahap ini menunggu persetujuan Anda`).
- Use the product's terms, from docs/prd/02-domain-model.md §1: *studio*,
  *klien*, *proyek*, *tahap*, *versi desain*, *pin revisi*, *jatah revisi*,
  *termin*, *pembayaran*, *kabar lapangan*, *riwayat*. Never *pesanan*,
  *langkah*, *penjual* or *pembeli*.
- An action keeps its name: button `Setujui tahap`, toast `Tahap
  disetujui`; button `Catat pembayaran`, toast `Pembayaran dicatat`.
- Errors say what happened and what to do, never apologize: `Kode proyek atau
  nomor WhatsApp tidak cocok. Cek lagi pesan dari studio.`
- No filler slogans, no "solusi terbaik", no exclamation marks in UI text.

## 11. Accessibility floor

- Touch targets at least 44 x 44px; tracker buttons full width on phones.
- Focus ring: 3px `focus` outline, 2px offset, on every interactive element.
- Status always pairs color with an icon and a text label.
- Tracker body text at least 16px; works at 200% zoom without horizontal scroll.
- Photos have alt text from the step note; decorative illustrations use `alt=""`.
- Reef progress has a text equivalent (`aria-label="4 dari 7 tahap selesai"`).
- The problem card deck keeps one focusable front card; cards behind are
  inert and hidden. Arrow keys and visible 44px previous/next buttons move
  between cards, and a polite live region announces the new card.

## 12. Assets

- Illustrations (sea characters, reef, empty states) and any 3D renders are
  made by the team and stored in the repo.
- Fonts: Plus Jakarta Sans (OFL), downloaded at build time by the Vite font
  plugin and served from the app's own domain.
- 3D: the demo house is modelled by the team in Blender
  (`resources/art/demo-house.blend`), exported to `public/models` as glTF and
  shown with `<model-viewer>`.
- Icons: one licensed outline set at 2px stroke, rounded joins, to match the
  type.

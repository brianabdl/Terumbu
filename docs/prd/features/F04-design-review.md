# F04 · 3D design review and revision pins

| Field | Value |
| --- | --- |
| Status | Draft |
| Priority | Must (headline feature) |
| Milestone | M3 |
| Solves | P1, P2, G1, G2 |
| Depends on | F03, F09; works with F05 |
| Last updated | 2026-12-13 |

## 1. Summary

The studio uploads a design version (a 3D model, or images for stages without
one) to a design stage. The client opens it on a phone, rotates and zooms it,
and **taps the exact spot they want changed** to leave a revision pin with a
note and an optional reference photo. The camera view is saved with the pin, so
the studio sees exactly what the client saw. Each pin has its own discussion
and an outcome. When the design is right, the client approves that version.

This feature turns "make the front look different" into "pin #4 on the roof,
seen from the front: make the slope lower, like this photo".

## 2. User stories

| ID | As a… | I want to… | So that… |
| --- | --- | --- | --- |
| US-1 | team member | upload a new version with a short note on what changed | the client knows what to look at |
| US-2 | client | rotate the model and tap the part I want changed | I do not have to describe it in words |
| US-3 | team member | open a pin and see the client's exact view | I understand the request the first time |
| US-4 | team member | mark each pin in progress, done or declined with a reason | the client knows what happened to every request |
| US-5 | client | compare the new version with the old one | I can check my requests were handled |
| US-6 | client | approve the design when it is right | the project moves on and the decision is recorded |
| US-7 | client using a screen reader | leave revision notes without tapping the model | I can take part in the review |

## 3. Functional requirements

### Versions

| ID | Requirement | Priority |
| --- | --- | --- |
| DRV-001 | Team members must be able to upload a version to a design stage as either one GLB model or 1–20 images (JPG, PNG, WebP), within NFR-FILE limits. | Must |
| DRV-002 | Versions must be numbered per stage (v1, v2, …) and carry a change note (required from v2, ≤ 500 characters). | Must |
| DRV-003 | A new upload must be a draft, visible only to the team; drafts can be previewed and deleted, published versions cannot be deleted. | Must |
| DRV-004 | Publishing a version must: make it the only `in_review` version of the stage, mark the previous one `superseded`, move the stage to *awaiting approval*, and show the revision-round impact before confirming (F05, RVA-004). | Must |
| DRV-005 | Each version must have a poster image shown while the model loads and as the WebGL fallback (NFR-FILE-003, NFR-COMP-004). | Should |
| DRV-006 | Each model version must offer preset views *Depan*, *Samping*, *Atas*, plus any named views the studio saves (for example *Interior ruang tamu*). Front, side and top are derived from the model's bounds when the studio saves none. | Must |

### Viewer

| ID | Requirement | Priority |
| --- | --- | --- |
| DRV-007 | The client must be able to open the in-review version from the tracker and rotate, zoom and pan it with touch or mouse. | Must |
| DRV-008 | Preset view buttons must move the camera to that view with a short transition (instant with reduced motion). | Must |
| DRV-009 | Both sides must be able to open earlier versions read-only from a version switcher, with their pins and statuses. | Must |
| DRV-010 | Image versions must support pinch zoom and pan, with a thumbnail strip to switch images. | Must |

### Pins

| ID | Requirement | Priority |
| --- | --- | --- |
| DRV-011 | In pin mode (*Tandai revisi*), the client must be able to tap a point on the model or image to place a pin, then enter a note (required, ≤ 1,000 characters) and optionally attach one reference photo. | Must |
| DRV-012 | Each pin must save: version, surface position and normal (model) or relative x/y and image index (images), and the camera view (orbit, target, field of view; or zoom and pan). | Must |
| DRV-013 | Team members must be able to place internal pins; internal pins are never shown to the client and never count toward revisions. | Should |
| DRV-014 | The client must be able to leave a general revision note without a location; it appears in the pin list as *Catatan umum* and follows the same statuses. | Must |
| DRV-015 | Pins must be numbered per stage (#1, #2, …) and shown as markers on the model and in a pin list; new and open pins use the coral marker (DESIGN.md §3). | Must |
| DRV-016 | Selecting a pin (marker or list) must restore its saved camera view and highlight it. | Must |
| DRV-017 | Each pin must have a discussion thread where the client and team post messages (≤ 1,000 characters, optional one image). | Must |
| DRV-018 | Team members must be able to set a client pin to *in progress*, *done* or *declined*; declining requires a reason (≤ 500 characters) shown to the client. | Must |
| DRV-019 | The client must be able to reopen a done or declined pin with a note until the next version is published. | Should |
| DRV-020 | The client must be able to withdraw their own open pin. | Should |
| DRV-021 | Placing the first client pin on the in-review version must move the stage back to *in progress* and write `stage.revision_requested`. | Must |
| DRV-022 | Pins can be placed only on the in-review version of an active project. | Must |
| DRV-023 | On publish, every done pin from earlier versions must be linked to the new version as *answered in vN* and can no longer be reopened (D-005). | Must |
| DRV-024 | The client must be able to approve the in-review version even while its pins are open; the confirmation lists the open pins and approving withdraws them. | Must |
| DRV-025 | The new version must show a *Perubahan dari vN−1* panel: the change note and the pins it answers with their outcomes. | Must |
| DRV-026 | Team members must be able to filter the pin list by status and by version, with counts. | Must |
| DRV-027 | A version must accept at most 50 open client pins; the 51st is refused with a clear message. | Should |
| DRV-028 | Markers hidden behind geometry must be dimmed so they are not mistaken for visible points. | Should |

### Compare

| ID | Requirement | Priority |
| --- | --- | --- |
| DRV-029 | The client must be able to compare two versions: side by side on desktop, a toggle between the two on phones, with the camera kept in sync. | Should |
| DRV-030 | Pins from the previous version can be overlaid on the new model at their saved positions, labelled with their origin version. | Could |

## 4. Business rules

- Pin outcomes and transitions follow [02 §3.4](../02-domain-model.md#34-revision-pin).
- Approval of a design stage always references one version (STG-012). A version
  can be approved only while `in_review`.
- Pins after the allowance is used up are flagged as additional work before the
  client submits them (F05, RVA-006).
- A published version is permanent: it may be superseded, never edited or
  deleted.

## 5. Acceptance criteria

**AC-F04-01 · Pin saves the view** (DRV-011, DRV-012, DRV-016)
- *Given* a client on the in-review model, rotated to the front view
- *When* they tap the roof and save the note "Atap dibuat lebih landai"
- *Then* a pin stores the surface position, normal and camera orbit, target and field of view; *and when* a team member selects that pin, the camera returns to the same view.

**AC-F04-02 · Publish supersedes** (DRV-004, DRV-023)
- *Given* v1 in review with pins #1 (done) and #2 (declined)
- *When* a member publishes v2
- *Then* v1 is superseded, v2 is in review, the stage awaits approval, #1 shows *answered in v2* and cannot be reopened, and `version.published` exists.

**AC-F04-03 · First pin requests revision** (DRV-021)
- *Given* a design stage awaiting approval on v2
- *When* the client places the first pin on v2
- *Then* the stage is in progress and `stage.revision_requested` exists.

**AC-F04-04 · Approve anyway** (DRV-024)
- *Given* v3 in review with one open pin
- *When* the client approves and confirms the dialog listing that pin
- *Then* the pin is withdrawn, the approval references v3, v3 is approved and the stage is completed.

**AC-F04-05 · Internal pins stay internal** (DRV-013)
- *Given* a member placed an internal pin
- *When* the client loads the tracker
- *Then* the pin is absent from markers, the list, counts and the response payload.

**AC-F04-06 · No pins on old versions** (DRV-022)
- *Given* v1 is superseded
- *When* the client sends a pin for v1
- *Then* the server refuses with `Versi ini sudah diganti. Beri revisi di versi terbaru.`

**AC-F04-07 · Accessible review** (DRV-014, NFR-A11Y-005)
- *Given* a keyboard-only client
- *When* they open the review
- *Then* they can switch preset views, read every pin with its status, add a general note and approve, all without a pointer.

## 6. Edge cases and errors

| Case | Expected behaviour |
| --- | --- |
| Model fails to load or WebGL unavailable | Show poster image and pin list: `Model 3D tidak bisa dibuka di perangkat ini. Revisi tetap bisa ditulis sebagai catatan umum.` |
| Upload not a valid GLB | `File harus berformat GLB (glTF biner), maksimal 20 MB.` |
| Weak connection while saving a pin | Keep the note on screen and retry; never lose typed text. |
| Tap misses the model (background) | No pin; hint `Ketuk bagian model yang ingin diubah.` |
| Publishing with no change note (v2+) | `Tulis singkat apa yang berubah di versi ini.` |

## 7. Activity events

| Event | Client sees |
| --- | --- |
| `version.published` (number, note, round used) | Yes |
| `pin.created` (number, version) | Yes (client pins only) |
| `pin.status_changed` (from, to, reason) | Yes (client pins only) |
| `pin.reopened` / `pin.withdrawn` | Yes |
| `pin.message_posted` | No (shown in the thread, not in history) |
| `version.draft_uploaded` | No |

## 8. UI notes

- Tracker layout per DESIGN.md §7: the model card is the "one thing to do"
  with `Setujui desain` (primary) and `Tandai revisi` (outline).
- Pin mode shows a one-line hint and a `Selesai` button; the bottom sheet holds
  the note and photo.
- Studio side: model on the left, pin list and thread on the right (desktop);
  stacked with tabs on phones.
- Pin marker: numbered circle, coral when open, `info` when in progress,
  `success` when done, muted when declined or withdrawn, always with a text
  status in the list.

## 9. Implementation notes

- `<model-viewer>` (already a dependency) provides what this needs:
  `positionAndNormalFromPoint()` to turn a tap into a surface point, hotspot
  slots with `data-position` and `data-normal` for markers, and
  `getCameraOrbit()`, `getCameraTarget()` and `getFieldOfView()` to save and
  restore views.
- Load the viewer only on pages that show a model (NFR-PERF-007).

## 10. Out of scope

- Measuring distances, sectioning or editing the model.
- Formats other than GLB (OBJ, FBX, SKP, IFC) and PDF drawings (D-008, D-012).
- Real-time collaborative viewing.

## 11. Open questions

None.

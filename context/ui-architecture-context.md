# UI Architecture Context

## Fonts
- Logo text ("StickyNotes"): script/handwritten font (e.g. "Caveat" or "Kalam" from Google Fonts)
- Everything else: Inter (sans-serif)

## Color System
- Primary/accent: #e0813a (buttons, active nav states, FAB, focus rings, selected color swatch ring)
- Note background presets (7 fixed colors):
  | Key    | Hex       |
  |--------|-----------|
  | yellow | #FFF9C4   |
  | green  | #CCFF90   |
  | pink   | #F48FB1   |
  | blue   | #81D4FA   |
  | purple | #CE93D8   |
  | white  | #FFFFFF   |
  | grey   | #CFD8DC   |

## Layout Structure
- layouts/app.blade.php — main authenticated layout (sidebar + content, desktop; bottom nav on mobile)
- layouts/auth.blade.php — unauthenticated layout (centered card, gradient bg, decorative blurred sticky shapes)
- layouts/note-window.blade.php — bare shell for a single note opened in its own
  browser window. NO sidebar, NO bottom nav, NO editor modal — the window must
  not drag the app chrome along. Sets `data-note-window` on <body>, which is how
  notes.js tells a popup apart from the grid page.

## Blade Components (resources/views/components/)
- <x-sidebar />          — desktop-only left nav (logo, All Notes/Pinned/Archive, labels list, user footer)
- <x-bottom-nav />        — mobile-only fixed bottom bar (Notes, Pinned, +, Archive, Sign out)
- <x-note-card />         — single note card in grid (color bg, title, content preview, label chips, pin indicator)
- <x-label-chip />        — label tag; two states: unselected (white/outlined) and selected (solid color + checkmark)
- <x-color-picker />      — 7 color swatch circles, selected = accent-colored ring
- <x-note-editor-modal /> — modal CHROME only (backdrop + panel); the editor
                            itself is <x-note-editor-body />
- <x-note-editor-body />  — the actual editor (colours, title, Tiptap, toolbar,
                            labels, footer), rendered by BOTH the modal and the
                            standalone note window so the two cannot drift apart.
                            `:standalone="true"` drops the Close button.
- <x-search-bar />        — search input with icon, top bar
- <x-empty-state />       — shown when no notes / no search results / no labels
- <x-view-toggle />       — grid/list icon toggle button group

## Pages (resources/views/pages/)
- notes/index.blade.php    — main grid (all notes + pinned + others sections)
- notes/window.blade.php   — one note filling its own browser window
- notes/archive.blade.php  — archive view (muted cards, restore/delete actions)
- labels/index.blade.php   — accessed via sidebar "+", inline management
- auth/login.blade.php     — OAuth login page

## Component Behavior Notes
- Note card opening:
  - SINGLE click → editor modal (delayed ~220ms so a double-click can cancel it)
  - DOUBLE click → the note opens in its own resizable browser window
  - Clicks on buttons/links inside a card never open the note (see the
    INTERACTIVE guard in notes.js)
- Note editor footer has NO Save button — the note autosaves ~900ms after you
  stop typing, on close, and as a last chance when the page goes away. The
  footer shows a status instead: "Saving…" / "Saved" / "Couldn't save" + Retry /
  "Session expired" + Reload.
- Note grid order: most recently CHANGED first (updated_at), within the Pinned
  and Others sections. The grid re-sorts when an editing session ends — never
  while you are typing.
- Note card checklist content: checked items show checkmark icon (not just checkbox)
- Label chip states:
  - Unselected: white/light bg, border, colored dot + text
  - Selected: solid color bg, checkmark instead of dot
- Sidebar nav item active state: solid accent-color pill background, white text
- Sidebar label filter active state: accent-colored text + small "×" clear icon appears
- Color picker selected state: accent-colored ring around swatch (not the swatch itself changing color)
- Note editor modal top border color matches selected note color
- Note editor modal: archive + delete icon buttons appear bottom-left, ONLY when editing an existing note (hidden for new note creation)
- Every sidebar nav item and label shows a live count (right-aligned, muted gray)

## Responsive Behavior
- Desktop (md and up): sidebar visible, fixed left, full nav + labels + user footer
- Mobile (below md): NO hamburger menu — sidebar is fully replaced by a fixed bottom tab bar
  - Bottom nav icons: Notes, Pinned, + (center, elevated, accent-colored, larger), Archive, Sign out
- Notes grid: desktop = multi-column responsive grid; mobile = single column stack
- Note editor: modal (centered, max-width) on desktop; same modal component, but should expand appropriately on small screens (confirm full-screen vs centered-modal-with-margin during C6 build)

## JS Modules (resources/js/)
- editor.js     — Tiptap initialization, toolbar binding (Bold, Italic, Bullet List, Checklist)
- notes.js      — note card interactions, color picker selection, modal open/close
- labels.js     — label create/delete/filter interactions
- search.js     — live or on-submit search filtering
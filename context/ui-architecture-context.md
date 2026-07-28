# UI Architecture Context

## Layout Structure
- layouts/app.blade.php — main authenticated layout (sidebar + content)
- layouts/auth.blade.php — unauthenticated layout (login page only)

## Blade Components (resources/views/components/)
- <x-note-card />       — single note card in grid
- <x-label-chip />      — label tag/badge displayed on cards
- <x-color-picker />    — preset color swatch selector
- <x-tiptap-editor />   — Tiptap editor wrapper
- <x-sidebar />         — left navigation sidebar
- <x-search-bar />      — search input in top bar
- <x-empty-state />     — shown when no notes / no results

## Pages (resources/views/pages/)
- notes/index.blade.php    — main grid (all notes + pinned)
- notes/archive.blade.php  — archive view
- auth/login.blade.php     — OAuth login page

## Color Palette (note backgrounds)
| Key    | Hex       |
|--------|-----------|
| yellow | #FFF9C4   |
| green  | #CCFF90   |
| pink   | #F48FB1   |
| blue   | #81D4FA   |
| purple | #CE93D8   |
| white  | #FFFFFF   |
| grey   | #CFD8DC   |

## Responsive Behavior
- Desktop: sidebar visible on left, notes grid fills remaining space
- Mobile: sidebar collapses to a bottom navigation bar (Notes, Pinned, New Note, Archive, Sign out)
- Note editor: modal on desktop, full-height bottom sheet on mobile

## JS Modules (resources/js/)
- editor.js     — Tiptap initialization and toolbar binding
- notes.js      — note card interactions (pin, archive, delete on hover)
- labels.js     — label create/delete interactions
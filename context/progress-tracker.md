# Progress Tracker

## Legend
- ✅ Done
- 🔄 In Progress
- ⬜ Not Started

---

## Setup
- ✅ A — Laravel project setup (folder structure, Docker config, .env)
- ✅ E — PostgreSQL setup (shared container, stickynotes DB + user)
- ⬜ D — Docker setup (spin up containers, verify connectivity)

## Backend (B)
- ✅ Migrations (users, notes, labels, note_labels, sessions)
- ✅ Models + relationships (User, Note, Label)
- ✅ OAuth — Socialite (Google + GitHub login/callback)
- ✅ Auth middleware (redirect guests)
- ✅ NoteController (index, store, update, destroy, archive, restore)
- ✅ LabelController (index, store, destroy)
- ✅ Search (query scope on Note model)
- ✅ Form Requests (StoreNoteRequest, UpdateNoteRequest, StoreLabelRequest)

## Frontend (C)
- ⬜ Tailwind CSS setup via Vite
- ⬜ layouts/app.blade.php + layouts/auth.blade.php
- ⬜ Login page (auth/login.blade.php)
- ⬜ Notes grid page (notes/index.blade.php)
- ⬜ Note card component (x-note-card)
- ⬜ Note editor modal (x-tiptap-editor)
- ⬜ Color picker component (x-color-picker)
- ⬜ Label chip component (x-label-chip)
- ⬜ Sidebar component (x-sidebar)
- ⬜ Archive page (notes/archive.blade.php)
- ⬜ Empty states (x-empty-state)
- ⬜ Mobile responsive (hamburger menu, full-screen editor)

## Deployment
- ⬜ Dockerfile finalized
- ⬜ docker-compose.yml tested
- ⬜ NPM proxy host configured (notes.aniqsafri.my)
- ⬜ SSL via Let's Encrypt
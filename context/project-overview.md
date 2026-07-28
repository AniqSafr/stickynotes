# StickyNotes — Project Overview

## What is this?
A self-hosted sticky notes web app to replace Microsoft Sticky Notes.
Goal: sync notes across a Windows work machine and a personal Linux machine
via a browser — no platform lock-in.

## Who uses it?
- Solo user for now (single account)
- Database designed to support multiple users in future

## Live URL
- App: https://notes.aniqsafri.my

## Tech Stack
| Layer        | Tech                              |
|-------------|-----------------------------------|
| Backend      | Laravel 11 (PHP 8.3)             |
| Frontend     | Laravel Blade + Vite              |
| Rich Text    | Tiptap editor                     |
| Database     | PostgreSQL 16 (shared container)  |
| Auth         | Laravel Socialite (Google/GitHub) |
| Session      | Database-backed sessions          |
| Web Server   | Nginx (Alpine)                    |
| Container    | Docker + Docker Compose           |
| Reverse Proxy| Nginx Proxy Manager (NPM)         |

## Key Design Decisions
- Blade over React: simpler stack, no API layer, no JWT needed
- Shared PostgreSQL: one container serves multiple future apps
- OAuth only: no password management complexity
- Fixed color palette: consistent UI, easier to manage in DB
- Soft delete (archive): no accidental data loss
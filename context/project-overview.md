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
| Backend      | Laravel 13 (PHP 8.3)             |
| Frontend     | Laravel Blade + Vite              |
| Rich Text    | Tiptap editor                     |
| Database     | PostgreSQL 16 (shared container)  |
| Auth         | Laravel Socialite (Google/GitHub) |
| Session      | File-based, 365-day rolling — no idle logout |
| Web Server   | Nginx (Alpine)                    |
| Container    | Docker + Docker Compose           |
| Reverse Proxy| Nginx Proxy Manager (NPM)         |

## Key Design Decisions
- Blade over React: simpler stack, no API layer, no JWT needed
- Shared PostgreSQL: one container serves multiple future apps
- OAuth only: no password management complexity
- Fixed color palette: consistent UI, easier to manage in DB
- Soft delete (archive): no accidental data loss
- File-based sessions, not database: there is no sessions migration, and adding
  one would put a DB round-trip on every request for no benefit here. Production
  bind-mounts ./backend into the container, so storage/framework/sessions lives on
  the host and survives `docker compose down` — the usual "file sessions vanish
  with the container" objection does not apply to this setup.
- Log in once, no idle logout: SESSION_LIFETIME is 365 days rather than Laravel's
  stock 2 hours. The window is ROLLING (the cookie is re-issued on every response),
  so it means "signed out only after a year of never opening the app". Chose this
  over Laravel's remember-me because the custom users migration has no
  remember_token column, so that route would need a production schema change to
  solve what one config value already solves.
- Compiled Vite assets are committed (backend/public/build): the 1GB production
  VPS cannot run a Rollup build, so assets are built on the dev machine instead.

## Production Topology
Internet → Nginx Proxy Manager (TLS termination, Let's Encrypt)
        → stickynotes_nginx (serves public/, proxies .php)
        → stickynotes_backend (php-fpm)
        → shared_postgres

Neither StickyNotes container publishes a port; NPM reaches them by container name
on the external `proxy_network`. That isolation is what makes the wildcard
`trustProxies(at: '*')` in bootstrap/app.php safe.
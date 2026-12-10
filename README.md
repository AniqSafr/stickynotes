# StickyNotes

A self-hosted sticky notes web app: a replacement for Microsoft Sticky Notes that syncs across any machine with a browser, with no platform lock-in.

**Live:** https://notes.aniqsafri.my

<p align="center">
  <img src="docs/screenshots/notes-list.jpeg" alt="All Notes list with colored note cards and labels" width="280">
  &nbsp;&nbsp;
  <img src="docs/screenshots/note-editor.jpeg" alt="Note editor with color picker, formatting toolbar and labels" width="280">
</p>

## Features

- **Rich text notes**: bold, italic, bullet lists and checklists (Tiptap editor), with autosave
- **Colors**: a fixed palette of seven note colors
- **Labels**: colored labels to tag and filter notes
- **Pin and archive**: pin important notes to the top; archive instead of delete, so nothing is lost by accident
- **Search** and a **grid/list view** toggle
- **Mobile-friendly**: bottom navigation (Notes, Pinned, Archive, Labels) and a quick-add button
- **Pop-out window**: double-click a note card to open it in its own browser window
- **OAuth sign-in** with Google or GitHub, no passwords; sessions last a year so you stay logged in

## Tech stack

| Layer         | Tech                                    |
|---------------|-----------------------------------------|
| Backend       | Laravel 13 (PHP 8.3)                    |
| Frontend      | Blade, Alpine.js, Tailwind CSS, Vite    |
| Rich text     | Tiptap                                  |
| Database      | PostgreSQL 16 (production)              |
| Auth          | Laravel Socialite (Google / GitHub)     |
| Deployment    | Docker Compose, Nginx, Nginx Proxy Manager |

## Local development

Requires PHP 8.3, Composer and Node 20.19+ (or 22.12+).

```bash
cd backend
cp .env.example .env
php artisan key:generate
```

Add at least one OAuth provider to `backend/.env`. A provider's login button only appears once its client ID is set:

```env
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI=http://localhost:8001/auth/google/callback

GITHUB_CLIENT_ID=
GITHUB_CLIENT_SECRET=
GITHUB_REDIRECT_URI=http://localhost:8001/auth/github/callback
```

Then, on Windows:

```powershell
./dev.ps1
```

The script installs dependencies if needed, creates and migrates the SQLite database, and starts Laravel on http://localhost:8001 and Vite on http://localhost:5173. Press Ctrl+C to stop both.

On other platforms, run the same steps by hand:

```bash
composer install && npm install
touch database/database.sqlite && php artisan migrate
npx concurrently "php artisan serve --port=8001" "npm run dev"
```

### Tests

```bash
cd backend
php artisan test
```

## Production deployment

Production runs two containers (`stickynotes_backend` running php-fpm, and `stickynotes_nginx`) behind Nginx Proxy Manager on an external Docker network named `proxy_network`. Neither container publishes a port.

```
Internet → Nginx Proxy Manager (TLS) → stickynotes_nginx → stickynotes_backend (php-fpm) → PostgreSQL
```

Notes:

- **Compiled assets are committed** (`backend/public/build`). The server does not have Node, so run `npm run build` on your machine and commit the output before deploying.
- **Configure `backend/.env`** on the server with production values: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, the PostgreSQL `DB_*` settings and the OAuth keys.
- **`./backend` is bind-mounted** over `/var/www`, so dependencies are installed after the containers start:

```bash
docker compose up -d --build
docker compose exec backend composer install --no-dev --optimize-autoloader
docker compose exec backend php artisan migrate --force
```

## Project structure

```
backend/     Laravel app (controllers, Blade views, Tiptap editor JS, tests)
context/     Project notes: overview, code standards, UI architecture
docs/        Screenshots
nginx.conf   Nginx site config for the container
```

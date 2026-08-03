# Progress Tracker

## Legend
- ✅ Done
- 🔄 In Progress
- ⬜ Not Started

---

## Setup
- ✅ A — Laravel project setup (folder structure, Docker config, .env)
- ✅ E — PostgreSQL setup (shared container, stickynotes DB + user).
     Note the shared container's superuser is `admin`, not `postgres` — needed for
     pg_dump/psql as superuser.
- ✅ D — Docker setup (spin up containers, verify connectivity)

## 🚀 LIVE at https://notes.aniqsafri.my (deployed 2026-08-02)

## Backend (B)
- ✅ Migrations (users, notes, labels, note_labels, cache, jobs)
     ⚠ CORRECTED: this line previously claimed a `sessions` migration. There is
     none — 0001_01_01_000000_create_users_table.php creates only `users` and
     `password_reset_tokens`. No table is needed: SESSION_DRIVER=file, and the
     production bind mount keeps storage/framework/sessions on the host. Had this
     been deployed with SESSION_DRIVER=database (config/session.php's default!)
     every request would have 500'd on a missing relation.
- ✅ Models + relationships (User, Note, Label)
- ✅ OAuth — Socialite (Google + GitHub login/callback)
- ✅ Auth middleware (redirect guests)
- ✅ NoteController (index, store, update, destroy, archive, restore)
- ✅ LabelController (index, store, destroy)
- ✅ Policies (LabelPolicy, NotePolicy) — owner-only access; replaces the
     inline authorizeLabel()/authorizeNote() helpers per code-standard.md
- ✅ OAuth providers gated on configuration — AuthController::enabledProviders()
     returns only providers whose client_id is actually set, and both redirect()
     and callback() guard on it. Previously the guard only checked the provider was
     *supported*, so with GOOGLE_CLIENT_ID blank in production, /auth/google built a
     Socialite redirect with an empty client_id and dumped the user on Google's own
     "Error 401: invalid_client" page — a dead end with no route back, since
     AuthController's try/catch wraps ->user() but not ->redirect(). The login view
     now renders only enabled providers (list passed FROM the route, not computed in
     Blade, per code-standard.md) with a fallback message if none are configured.
     $allowedProviders became the const PROVIDERS as the single source of truth.
- ✅ Stay logged in — SESSION_LIFETIME raised from Laravel's stock 120 minutes to
     525600 (365 days), so the app no longer signs you out between visits. The
     window is ROLLING: StartSession re-issues the session cookie on every response
     and file GC keys off mtime, so this means "signed out only after a full year of
     never opening the app", not "signed out annually". Capped at 365 rather than
     something larger because Chrome and Edge silently truncate cookie expiry at
     ~400 days — a bigger number would give a false impression of what is set.
     Rejected Laravel's remember-me: the custom users migration never included a
     remember_token column (stock Laravel ships $table->rememberToken(); this one
     dropped it with password and email_verified_at), so Auth::login($user, true)
     would SQL-error, and fixing it properly meant a production schema change to
     solve what one config value already solves.
     The default now lives in config/session.php, not just .env — every .env file
     is gitignored, so a value set only there would vanish on a fresh clone.
- ✅ Fixed .env.example shipping SESSION_DRIVER=database — a real trap, since this
     project has no sessions table. Anyone cloning fresh and copying the example
     (or omitting SESSION_DRIVER entirely, since config/session.php also defaulted
     to 'database') got a 500 on the very first request: relation "sessions" does
     not exist. Both the example and the config default are now 'file'.
- ✅ Search (query scope on Note model)
- ✅ Form Requests (StoreNoteRequest, UpdateNoteRequest, StoreLabelRequest)

## Frontend (C)
- ✅ Tailwind CSS setup via Vite
- ✅ layouts/app.blade.php + layouts/auth.blade.php
- ✅ Login page (auth/login.blade.php)
- ✅ Notes grid page (notes/index.blade.php)
- ✅ Note card component (x-note-card)
- ✅ Note editor modal (x-tiptap-editor)
- ✅ Color picker component (x-color-picker)
- ✅ Label chip component (x-label-chip)
- ✅ Sidebar component (x-sidebar)
- ✅ Archive page (notes/archive.blade.php)
- ✅ Empty states (x-empty-state)
- ✅ Mobile responsive (hamburger menu, full-screen editor)
- ✅ Pin/unpin from the note editor — the `/notes/{note}/pin` route,
     `scopePinned()`, the Pinned grid section and the sidebar Pinned filter all
     already existed, but no frontend control ever called any of them, so a note
     could never actually be pinned. Added a pin toggle to the modal footer beside
     Archive (same icon as the x-note-card pin indicator; accent-500 pill when on).
     It stages into Alpine state and persists via the existing `saveNote()` payload
     rather than hitting the `/pin` route — `is_pinned` was already validated in
     Store/UpdateNoteRequest and already `$fillable`, so this needed ZERO backend
     changes, and staging keeps pin consistent with title/colour/labels instead of
     reloading the page and discarding unsaved edits. Not gated on `noteId`, so a
     new note can be created already pinned. The `/pin` route is retained for a
     future hover-button directly on the card.

## Deployment
- ✅ Dockerfile finalized — now a runtime-only image. Every build step after
     WORKDIR was deleted: docker-compose.yml bind-mounts ./backend over /var/www,
     and a bind mount REPLACES the directory rather than merging, so the
     composer install / npm build / key:generate / storage:link baked into the
     image were invisible at runtime. On a fresh clone (vendor, node_modules and
     public/build are all gitignored) this meant a guaranteed
     "Failed opening required /var/www/vendor/autoload.php".
     `npm run build` could never have worked there regardless — php:8.3-fpm is
     Debian bookworm, whose `apt install nodejs` gives Node 18, while vite@8 and
     laravel-vite-plugin@3.1 both require ^20.19 || >=22.12. Node is gone from
     the image entirely (~250MB smaller). Added opcache, a 256M memory_limit and
     a capped php-fpm pool (max_children=6) via backend/docker/, plus a
     .dockerignore so vendor/ and node_modules/ are not shipped as build context.
     vendor/ is now installed into the mount after `up`.
- ✅ Trusted proxies — bootstrap/app.php calls trustProxies(at: '*'). NPM
     terminates TLS and forwards plain http over the docker network, so without
     this Laravel stamped http:// onto every generated URL: @vite emitted http://
     script/style tags into an https:// page, which browsers block as mixed
     content, so the app would have loaded with ZERO CSS and ZERO JS. Form POSTs
     would have been 301'd to https and downgraded to GET, dropping the body.
     The wildcard is safe here because neither container publishes a port — NPM
     is the only thing that can reach them.
- ✅ backend/public/build committed — /public/build removed from .gitignore. The
     1GB VPS cannot run a Rollup build; the assets are only ~441K, so shipping
     them beats installing a Node toolchain plus swap on the server. Documented
     in code-standard.md: `npm run build` before EVERY frontend commit.
- ✅ docker-compose.yml tested — json-file log caps (10m × 3) on both services so
     an error loop cannot fill the 20GB disk, plus depends_on for start order.
- ✅ nginx.conf — `^~ /build/` prefix match (wins over the \.php$ regex, so hashed
     assets never wake php-fpm) with immutable caching, gzip, client_max_body_size
     10m for large Tiptap documents, and a dotfile deny.
- ✅ NPM proxy host configured (notes.aniqsafri.my → stickynotes_nginx:80, scheme
     http — NPM terminates TLS and speaks plain http over proxy_network)
- ✅ SSL via Let's Encrypt (Force SSL + HTTP/2)
- ✅ 2GB swapfile on the VPS — vindicated immediately: `composer install` pushed
     179Mi into swap. The box has 961Mi total with ~470Mi available, so without it
     this was a coin flip on the OOM killer.
- ✅ Cloudflare sits IN FRONT of NPM — notes.aniqsafri.my resolves to Cloudflare
     (104.21.84.4 / 172.67.184.8), not the VPS (165.245.180.61). Two settings are
     load-bearing and not obvious:
       • SSL/TLS mode must be Full or Full (strict). On "Flexible", Cloudflare
         speaks http to NPM, NPM's Force SSL 301s back to https, and you get an
         infinite ERR_TOO_MANY_REDIRECTS loop.
       • "Always Use HTTPS" must be ON. Because Cloudflare speaks https to NPM
         regardless of the client's scheme, NPM never SEES a plain-http request,
         so its Force SSL toggle never fires — plain http returned 200 until this
         was enabled. The edge redirect is Cloudflare's job, not NPM's.
     ⚠ Keep Rocket Loader and JS Auto Minify OFF: Rocket Loader reorders scripts
     and reliably breaks Alpine's init, which would silently kill the whole editor.
- ✅ SESSION_SECURE_COOKIE=true in production .env — set before the first login so
     the session cookie is never transmitted over plain http.
- ✅ D — Docker setup (containers up, connectivity verified end to end)

## Bug Fixes
- ✅ Note editor modal — Save/Close buttons were clipped and unreachable when a
     note's content was long. Root cause: every section sat inside a plain block
     `bg-white/40` wrapper, which broke the panel's flex-col chain, so `flex-1
     overflow-y-auto` on the Tiptap area never applied and the modal grew past
     its `max-h` into `overflow-hidden`. Fixed by making that wrapper
     `flex-1 flex flex-col min-h-0 overflow-hidden`, giving the Tiptap area
     `flex-1 min-h-0 overflow-y-auto` as the single scroller, and marking the
     header/toolbar/labels/footer rows `shrink-0`. Labels strip capped at
     `max-h-24` with its own scroll; panel switched from `vh` to `dvh` so the
     footer clears mobile browser chrome.
- ✅ Note card preview dropped ordered lists — renderTiptapNode() had no
     `orderedList` case, so numbered lists fell through to `default` and were
     flattened to bare, unnumbered text. Reachable today via StarterKit's `1. `
     input rule even though the toolbar has no ordered-list button.
- ✅ Fatal "Cannot redeclare renderTiptapNode()" on /notes with 2+ notes.
     The function was declared in a `@php` block inside x-note-content-preview;
     Blade includes a component's compiled file once per usage and PHP function
     declarations are global, so the second card redeclared it. Latent since the
     component was written — needed 2+ previews on one page to fire. Fixed by
     moving the recursion into App\Services\TiptapRenderer (private methods
     cannot be redeclared), driven by a class-based
     App\View\Components\NoteContentPreview; the Blade file is now markup only.
     x-note-card and x-archived-note-card were not touched. Both new rules are
     now written down in code-standard.md so this can't be reintroduced.
     ⚠ DEPLOY NOTE: `php artisan view:clear` is REQUIRED with this change.
     Blade resolves a component to its class at compile time and bakes that into
     the compiled *parent* view, so note-card / archived-note-card keep calling
     the old anonymous path until their cache is dropped — surfacing as
     "Undefined variable $html". Their own source files did not change, so
     nothing else triggers a recompile.
- ✅ Tiptap preview node coverage — added hardBreak (Shift+Enter line breaks were
     dropped entirely), blockquote, codeBlock, horizontalRule and the
     code/strike/underline marks, plus a MAX_DEPTH=20 recursion cap. Same gap
     class as the orderedList omission above: all reachable via StarterKit input
     rules without any toolbar button.
- ✅ Editor modal's Delete button could never work — it silently did nothing. The
     modal is only ever opened with a note id from x-note-card, which renders on the
     active-notes grid, so it always held a NON-archived note — and
     NoteController::destroy() rejects exactly those (`back()` with an error).
     `deleteNote()` never inspected the response and reloaded regardless, so the
     user confirmed a "this cannot be undone" prompt, watched a reload, and the note
     was still there with no explanation. Button and `deleteNote()` both removed;
     permanent delete stays on the Archive page (x-archived-note-card), where the
     note IS archived and the form works.
- ✅ Sidebar lit up "All Notes" and "Pinned" at the same time on /notes?pinned=1.
     Both views share the `notes.index` route, so route name alone can't tell them
     apart — the All Notes check excluded the `label` filter but not `pinned`.
     x-bottom-nav already had the correct 3-clause condition; the sidebar had
     drifted. Hoisted it into the component's `@php` block as `$isAllNotes` since
     it was duplicated for the pill and the count colour.

## Frontend Build / Tooling
- ✅ Tiptap list styling — `prose prose-sm` were no-op classes
     (@tailwindcss/typography was never installed), and Tailwind Preflight actively
     strips `list-style`/padding from `ul`+`ol`, so lists in the editor rendered
     with no markers at all — indistinguishable from plain paragraphs. Fixed
     without adding a dependency: Tailwind utility classes are now passed through
     each extension's `HTMLAttributes` in editor.js (bulletList, orderedList,
     TaskList, TaskItem), matched to the classes x-note-content-preview already
     uses so the editor and the saved card render identically. Also corrected
     `list-inside` → `pl-5` in both places — a listItem always wraps its text in a
     block `<p>`, which pushes an inside-positioned marker onto its own line.
- ✅ Google Fonts now actually load — resources/css/app.css had its `@import` for
     Inter + Caveat *after* the `@tailwind` directives. CSS requires `@import` to
     precede every other statement, so PostCSS warned and silently dropped it: the
     built bundle contained no `@import` at all and no view had a `<link>`
     fallback, so both fonts fell back to system defaults — including the Caveat
     logo. Moved to line 1 with a comment explaining why it must stay there.
     Fixed pre-deploy because it would have been immediately visible on the live
     site.
- ✅ Deleted the orphaned resources/views/welcome.blade.php — Laravel's default
     landing page, unreachable since `/` redirects to notes.index and nothing else
     referenced it. Not cosmetic: tailwind.config.js scans
     `./resources/**/*.blade.php`, so that file's classes (dark:, starting:,
     motion-safe: — used nowhere else) were being compiled into the shipped bundle.
     Removing it cut the CSS from 30.04 kB to 20.29 kB, ~32%.
- ✅ Removed unused `@tailwindcss/vite ^4.0.0` from package.json — never imported
     by vite.config.js; styling runs through the `tailwindcss ^3.4.19` PostCSS
     path. Dropped 23 lockfile entries: a second Tailwind major (4.3.3, resolved
     twice), @tailwindcss/node, and all the @tailwindcss/oxide native binaries.

## Testing
- ✅ tests/Feature/AuthProviderTest.php — 8 tests covering the public routing
     surface and OAuth provider gating: root redirect, guest→login via the
     AuthenticationException handler, enabledProviders() filtering, the login view
     showing/hiding each button, 404 on an unconfigured provider, 404 on an unknown
     provider, and the no-providers fallback, plus a guard on the session lifetime
     and expire_on_close. No DB needed — every path redirects or renders before
     touching a model.
     Note: deliberately does NOT assert config('session.driver') — phpunit.xml pins
     SESSION_DRIVER=array for the test run, so such an assertion would pass no
     matter what the committed default is and would prove nothing.
     Replaced the scaffold ExampleTest, which asserted GET / returns 200. That
     stopped being true the moment the app added the `/` → notes.index redirect, so
     it had been failing the whole time — invisible because the suite was only ever
     run as `--testsuite=Unit`. Full suite is now 28 tests / 49 assertions, green.
- ✅ tests/Unit/TiptapRendererTest.php — 20 tests / 34 assertions covering every
     node type and mark, HTML escaping, null+empty docs, the depth cap, and a
     regression guard that renders repeatedly (the old named-function version
     fataled on the second call). Extends Tests\TestCase because the renderer
     uses the e()/collect() helpers; no DB or factories needed.

## Known Follow-ups
- ⬜ Tests — AuthProviderTest now covers the auth surface, but no Label/Note
     factories exist yet, so nothing covers the authenticated paths. Next targets:
     LabelController::destroy redirect behaviour, 403 on a foreign label, and the
     six NotePolicy-guarded note actions. A feature test asserting /notes renders
     with 2+ notes would also have caught the redeclare fatal before the browser.
- ⬜ Google OAuth not configured — GOOGLE_CLIENT_ID/SECRET are blank in production.
     No longer user-visible (the button is hidden and /auth/google 404s), so this is
     now a feature gap rather than a bug. Add credentials in the Google Cloud
     Console with redirect URI https://notes.aniqsafri.my/auth/google/callback, put
     them in the production .env, then `config:clear && optimize` — the button
     reappears on its own, no code change.
- ⬜ No database backups — nothing dumps `stickynotes` anywhere. Suggested cron:
     `0 3 * * * docker exec shared_postgres pg_dump -U stickynotes_user stickynotes
     | gzip > ~/backups/stickynotes-$(date +\%F).sql.gz && find ~/backups
     -name '*.sql.gz' -mtime +14 -delete`
- ⬜ `archiveNote()` in notes.js discards unsaved edits — it PATCHes /archive and
     then calls `window.location.reload()`, so any title/content typed since the
     modal opened is lost. Either save first, or disable the button while dirty.
     (The new pin toggle deliberately avoids this by staging into saveNote().)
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

- ✅ Notes open in their own window — double-click any note card and it opens as
     a standalone, resizable browser window (`GET /notes/{note}/window` →
     `NoteController::window()` → `notes/window.blade.php` on the new bare
     `layouts/note-window` shell). Single click still opens the modal, delayed
     ~220ms so a double-click can cancel it. Restores the multi-window workflow
     the app exists to replace: the modal was locked to `md:max-w-lg` /
     `max-h-[85dvh]`, so long notes scrolled inside a small box and two notes
     could never sit side by side.
     The editor markup was extracted into `<x-note-editor-body />`, rendered by
     BOTH the modal and the window, so they cannot drift apart — the modal file
     is now chrome only. The window is authorized in its own right via the
     existing NotePolicy::view (it prints the note's title, so relying on the
     later /json fetch would leak it first), and embeds no note payload: x-init
     calls the same `openEditor()` the modal uses.
     Window features are a HINT — the browser may open a tab instead (it always
     will on mobile, where the page renders full-screen and works fine), and a
     blocked popup falls back to same-tab navigation. Naming the window
     `note-{id}` means double-clicking the same note twice focuses the existing
     window instead of spawning a duplicate.
     The card's inline `onclick` was replaced by ONE delegated listener in
     notes.js, which first bails on an `INTERACTIVE` selector so buttons inside
     a card (x-archived-note-card's Restore/Delete) can't fall through to
     "open the note".
- ✅ Autosave — the Save button is GONE. Edits persist ~900ms after you stop
     typing, on close, and as a last-chance `keepalive` fetch on
     visibilitychange/pagehide. The footer reports status instead
     (Saving…/Saved/Couldn't save + Retry/Session expired + Reload); the old
     `alert()` is gone, since a modal alert mid-typing is unusable when saves
     are automatic. Four guards make this safe:
       • Baseline snapshot is captured from the mounted editor BEFORE arming the
         watchers. Arming first means the first keystroke compares against
         nothing and saves — and with the new updated_at ordering, every note
         you merely OPENED would jump to the top of the grid.
       • One canonical `payload()`/`snapshot()` pair produces both the baseline
         and every comparison, so label order / null-vs-'' / boolean coercion /
         Tiptap JSON shaping cannot fake a diff.
       • `inFlight`/`pendingSave`: a new note has no id until its first POST
         returns, so a second debounce firing mid-flight would create a
         DUPLICATE note.
       • A blank new note (no title, `tiptapEditor.isEmpty`) is never created.
     Known lifecycle limitation, documented in code: an autosave already in
     flight could in principle land after the keepalive flush and overwrite
     newer text. Sub-second window, same connection, normally ordered. Fixing it
     properly needs a revision column on `notes` + a conflict check in update().
- ✅ Grid re-sorts when editing FINISHES, not while typing — cross-window
     coordination over a `stickynotes` BroadcastChannel. A save only marks the
     grid stale (`note-changed`); the reload happens on `note-window-closed`, on
     the grid's own modal closing, or when the grid regains focus (self-healing
     for a popup killed without firing pagehide), and never while an editor is
     open. Broadcasting a reload per save — the obvious implementation — would
     have refreshed the grid roughly once a second while typing in a popup.
- ✅ Notes ordered by last change — `->latest()` is Laravel shorthand for
     `created_at desc`, which is very easy to misread as "newest activity", so
     editing a six-month-old note left it at the bottom of the grid. Now
     `->latest('updated_at')->latest('id')` in index() and archiveIndex().
     The id tiebreak is not cosmetic: Laravel stores timestamps at SECOND
     precision, so two notes touched in the same second came back in arbitrary
     order and the grid visibly reshuffled between reloads (caught by a failing
     test, not by inspection).
     `labels()->sync()` writes only the pivot and never touches
     `notes.updated_at`, so update() now `touch()`es explicitly when the pivot
     actually changed — otherwise a label-only edit silently failed to reorder.
     Opening a note without editing does NOT bump it: Eloquent's dirty check
     makes an unchanged update() a no-op, and the client's snapshot guard stops
     the request being sent at all.
- ✅ Added the first index on `notes` —
     `(user_id, is_archived, is_pinned, updated_at)`. The table had NONE:
     `foreignId()->constrained()` creates the FK constraint, and unlike
     MySQL/InnoDB, PostgreSQL does NOT auto-index the column, so production had
     no index on user_id either. is_pinned is included deliberately — the grid
     issues exactly two shapes (pinned=true / pinned=false), so with it in third
     position every equality predicate is a leading-edge prefix and Postgres
     walks one contiguous range ALREADY sorted by updated_at, with no sort node.
     (Low cardinality argues against indexing a boolean on its own; it says
     nothing about its worth as a compound member.)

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
- ✅ A note could be tagged with ANOTHER user's label. Store/UpdateNoteRequest
     validated `label_ids.*` with a bare `exists:labels,id`, which asks whether
     a label exists ANYWHERE rather than whether it belongs to the requester —
     no `WHERE user_id`. Confirmed exploitable end to end: a crafted PATCH
     returned 200, created the pivot row, rendered the victim's label NAME and
     colour on the attacker's own card (label names are exactly the sensitive
     kind — "Job applications", "Medical"), and inflated the note count beside
     that label in the victim's sidebar. Their note *content* stayed private:
     index() scopes to `$user->notes()`.
     Not reachable from the UI, which only offers your own labels — but label
     ids are sequential integers, so guessing one is trivial. Harmless today
     with a single account; a real hole the moment a second user exists, and
     nobody re-audits validation rules at that point.
     Fixed with `Rule::exists('labels', 'id')->where('user_id', $this->user()->id)`
     in BOTH requests. authorize() rejects guests before rules() runs, so
     user() is never null there.
- ✅ `archiveNote()` discarding unsaved edits — FIXED (was a Known Follow-up).
     It PATCHed /archive and reloaded, so anything typed since the modal opened
     was lost. `archiveNote()` now `await`s `flushSave()` first. Closing the
     modal, clicking the backdrop and pressing Escape were all silently losing
     edits the same way; autosave plus the flush-on-close closes all of them.
- ✅ UserFactory referenced columns that do not exist — `password`,
     `email_verified_at` and `remember_token` were all left over from Laravel's
     scaffold, but create_users_table dropped every one of them (auth is
     OAuth-only via Socialite). Any `User::factory()` call would have failed on
     a missing column, which is the real reason no test had ever covered an
     authenticated path. Rewritten to match the actual schema, which unblocked
     NoteFactory, LabelFactory and every test below.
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
- ✅ Factories — UserFactory rewritten to match the real schema (see Bug Fixes),
     plus new NoteFactory (with pinned()/archived() states, and a minimal valid
     Tiptap doc for content) and LabelFactory. These are what finally made the
     authenticated paths testable.
- ✅ tests/Feature/NoteOrderingTest.php — 8 tests on "most recently CHANGED
     first": updated_at beats created_at in both the pinned and unpinned
     sections and on the archive page; editing an old note moves it to the top;
     attaching AND detaching a label alone still bumps it (guards the touch()
     after sync()); an identical no-op update does NOT bump it; and notes
     sharing an updated_at fall back to newest id. That last one exists because
     the suite caught it: two notes tied at second precision came back in
     arbitrary order.
- ✅ tests/Feature/NoteWindowTest.php — 4 tests: owner gets 200 and the right
     view, a foreign note 403s (the route must authorize in its own right), a
     guest is redirected, and the window page omits the app chrome — asserting
     exactly ONE #tiptap-editor on the page, since two would fight over the mount.
- ✅ tests/Feature/NoteJsonContractTest.php — 4 tests pinning the JSON contract
     autosave depends on: store() returns note_id, update() returns note_id, and
     show() returns every field openEditor() populates. Without note_id a new
     note re-POSTs on every keystroke, multiplying one note into dozens — a
     failure that is completely invisible in the editor.
- ✅ tests/Feature/NoteLabelOwnershipTest.php — 4 tests: a foreign label id is
     rejected with 422 on both create and update and leaves no pivot row, while
     your own labels still attach and an empty label list still saves (the two
     regression guards that prove the scoping did not break the normal path).
     Full suite is now 49 tests / 106 assertions, green (was 28).

## Known Follow-ups
- ⬜ Tests — Note/Label/User factories now exist and the note paths are covered
     (see Testing above), but LabelController is still untested: destroy()
     redirect behaviour and 403 on a foreign label.
- ⬜ A note holding a label that is later DELETED will 422 on every autosave,
     because `label_ids.*` requires the label to exist. Pre-existing (the old
     bare `exists` rule failed the same way), but autosave makes it more
     visible: the footer sits on "Couldn't save" and Retry keeps failing until
     the editor is reopened. No infinite loop — Retry is manual — but the user
     is stuck with no explanation. Fix is probably to surface the validation
     message, or to drop unknown label ids client-side before saving.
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
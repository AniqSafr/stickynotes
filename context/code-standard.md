# Code Standards

## PHP / Laravel
- Follow PSR-12 coding style
- Use Laravel conventions: singular Model names (Note, Label, User)
- Controllers: one responsibility per controller method
- Prefer Eloquent and Laravel query builder over raw SQL; use raw SQL only when necessary and reviewed
- Validate all input using Form Request classes (not inline in controller)
- Never put business logic in controllers - use Service classes for workflows involving multiple models, transactions, or external concerns
- `app/Services/` also holds stateless transforms/presenters that are too big to
  sit in a view or a model accessor, e.g. `TiptapRenderer` (Tiptap JSON -> HTML)
- Use `$fillable` in models (never `$guarded = []`)
- Use route model binding where it keeps controllers cleaner

## Blade Templates
- Keep logic out of Blade - pass data from controllers, not compute in views
- NEVER declare a named PHP function inside a `@php` block. Blade includes a
  component's compiled file once per usage, and function declarations are global
  and permanent - so the second render fatals with "Cannot redeclare foo()".
  This does not show up until a page renders the component twice. Put the logic
  in a class (`app/Services/`) instead.
- Use Blade components (`resources/views/components/`) for reusable UI parts
  e.g. <x-note-card />, <x-label-chip />
- Use a class-based component (`app/View/Components/`) when a component needs
  computed data; the Blade file then stays pure markup. Anonymous components are
  fine when they only need `@props` and markup.
- Blade resolves a component to its class/view at COMPILE time and bakes the
  result into the compiled PARENT view. So converting an anonymous component to a
  class-based one requires `php artisan view:clear` - parents whose own source
  did not change are not recompiled, and keep calling the old anonymous path
  (symptom: "Undefined variable" for data the class was supposed to pass).
  Same applies on deploy, not just locally.
- Prefix layout files clearly: layouts/app.blade.php, layouts/auth.blade.php

## JavaScript (Vite)
- Vanilla JS or Alpine.js for interactivity (no full React/Vue)
- Tiptap initialized in its own module: resources/js/editor.js
- Keep JS minimal - let Blade/PHP do the heavy lifting

## CSS
- Use Tailwind CSS utility classes
- Avoid custom CSS unless Tailwind can't handle it
- Mobile-first: write base styles for mobile, override for desktop (md: lg:)
- Tiptap builds its nodes at runtime, so they have no Blade markup to put classes
  on. Style them through each extension's `HTMLAttributes.class` in
  resources/js/editor.js (Tailwind utilities) - not custom CSS, and not
  @tailwindcss/typography. Keep those classes in sync with x-note-content-preview,
  which renders the same nodes server-side, so the editor and the saved card match.
- Remember Tailwind Preflight strips list-style/margin/padding from ul and ol -
  list markers must be restored explicitly (list-disc/list-decimal + pl-5)

## Database
- Always use migrations - never edit DB manually
- Use snake_case for column names
- Soft deletes via is_archived boolean (not Laravel's SoftDeletes trait)
  because we want explicit archive UI control
- Foreign keys must have onDelete constraints defined
- Add indexes for frequently filtered or joined columns such as user_id, label_id, is_pinned, is_archived, and searchable note fields
- Use database-supported full-text indexes only when full-text search is required

## Authorization
- Use Policies for model-level authorization
- Do not perform ownership checks inline in controllers
- Validate ownership for all note and label actions

## Testing
- Add feature tests for controllers, routes, and major user workflows
- Add unit tests for Service classes and domain logic
- Use browser tests only for critical UI flows

## Formatting / Tooling
- Use Laravel Pint for PHP formatting
- Use ESLint and Prettier if JavaScript grows beyond small modules

## Security
- Escape Blade output by default
- Avoid `{!! !!}` unless the content is explicitly sanitized
- Never commit `.env` files or secrets

## Git
- Commit messages: imperative tone ("Add note pinning" not "Added note pinning")
- One feature per commit where possible
- Never commit .env files
- `backend/public/build` IS committed, deliberately against the Laravel default.
  The 1GB production VPS cannot run a Vite build (Rollup peaks 400-700MB bundling
  Tiptap/ProseMirror), so compiled assets ship with the repo instead - they are
  only ~441K. ALWAYS run `npm run build` before committing a frontend change, or
  production silently serves stale CSS/JS.

## Deployment
- Production bind-mounts ./backend over /var/www. A bind mount REPLACES the
  directory rather than merging into it, so nothing baked into the image at that
  path is visible at runtime. Keep the Dockerfile runtime-only (extensions, ini,
  composer binary); install vendor/ into the mount after `docker compose up`.
- The app sits behind Nginx Proxy Manager, which terminates TLS. Laravel must keep
  `trustProxies` in bootstrap/app.php or it generates http:// URLs on an https://
  page - the browser blocks them as mixed content and the app loads with no CSS
  and no JS at all.
- php-fpm runs as www-data (uid 33) but bind-mounted files are owned by the host
  user, so `chown -R 33:33 backend/storage backend/bootstrap/cache` is required on
  the server or Laravel cannot write its log.
- Run `php artisan optimize:clear` on every deploy. Beyond config/route caches it
  drops compiled Blade views, which the class-based component rule above requires.

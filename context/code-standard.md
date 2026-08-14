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
- Clickable cards bind their behaviour through ONE delegated listener in
  notes.js, never an inline `onclick` in Blade (logic out of Blade, one handler
  instead of one closure per card). Every such listener must first bail on the
  shared `INTERACTIVE` selector, so buttons/links/inputs inside a card cannot
  fall through to the card's own action - centralised there so no child element
  has to remember stopPropagation().
- The editor autosaves; there is no Save button. Two rules keep that safe:
  1. Capture the baseline snapshot from the fully mounted editor BEFORE arming
     the watchers. Arming first means the first keystroke compares against
     nothing and saves, which - combined with updated_at ordering - drags every
     note you merely opened to the top of the grid.
  2. One canonical `payload()`/`snapshot()` pair produces both the baseline and
     every later comparison, so normalisation differences cannot fake a diff.
- Anything a new record needs from its create response (e.g. `note_id`) is a
  CONTRACT - pin it with a test. Autosave POSTs again on every keystroke if the
  id never comes back, silently multiplying one note into dozens.
- Cross-window coordination goes through the `stickynotes` BroadcastChannel.
  Saves only MARK the grid stale; only the end of an editing session (window
  closed, modal closed) reloads it. Broadcasting a reload per save would refresh
  the grid about once a second while typing.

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
- `updated_at` is the canonical sort key for every note list (grid and archive),
  NOT `created_at`. The UI means "most recently changed first", so editing an old
  note brings it back to the top. Note that Laravel's `->latest()` defaults to
  `created_at` - always name the column: `->latest('updated_at')`.
  Always follow it with `->latest('id')`: timestamps are stored at SECOND
  precision, so without a tiebreak two notes touched in the same second come
  back in arbitrary order and the grid visibly reshuffles between reloads.
- A `belongsToMany` sync()/detach() writes only the pivot table and does NOT
  touch the parent's `updated_at`. When ordering depends on it, `touch()` the
  parent explicitly - see NoteController::update(), where a label-only edit
  would otherwise fail to reorder the note.
- PostgreSQL does NOT auto-index a foreign key column the way MySQL/InnoDB does.
  `foreignId()->constrained()` creates the CONSTRAINT only, so an FK column needs
  an explicit index. Cardinality decides whether a column deserves its own index;
  it says nothing about its worth as a member of a compound index - a boolean in
  the right position keeps an ORDER BY as a plain index range scan.
- Soft deletes via is_archived boolean (not Laravel's SoftDeletes trait)
  because we want explicit archive UI control
- Foreign keys must have onDelete constraints defined
- Add indexes for frequently filtered or joined columns such as user_id, label_id, is_pinned, is_archived, and searchable note fields
- Use database-supported full-text indexes only when full-text search is required

## Authorization
- Use Policies for model-level authorization
- Do not perform ownership checks inline in controllers
- Validate ownership for all note and label actions
- A bare `exists:table,id` is NOT an ownership check - it asks "does this row
  exist anywhere", with no `WHERE user_id`. Any rule validating an id that
  belongs to a user must scope it:
  `Rule::exists('labels', 'id')->where('user_id', $this->user()->id)`.
  Policies guard the model being acted on; they do not guard ids passed IN the
  payload, so a foreign id sails straight through to a sync() unless the
  validation rule stops it. (This bit us on `label_ids.*`: a note could be
  tagged with another user's label, exposing their label name on your card.)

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

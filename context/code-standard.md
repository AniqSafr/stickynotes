# Code Standards

## PHP / Laravel
- Follow PSR-12 coding style
- Use Laravel conventions: singular Model names (Note, Label, User)
- Controllers: one responsibility per controller method
- Prefer Eloquent and Laravel query builder over raw SQL; use raw SQL only when necessary and reviewed
- Validate all input using Form Request classes (not inline in controller)
- Never put business logic in controllers - use Service classes for workflows involving multiple models, transactions, or external concerns
- Use `$fillable` in models (never `$guarded = []`)
- Use route model binding where it keeps controllers cleaner

## Blade Templates
- Keep logic out of Blade - pass data from controllers, not compute in views
- Use Blade components (`resources/views/components/`) for reusable UI parts
  e.g. <x-note-card />, <x-label-chip />
- Prefix layout files clearly: layouts/app.blade.php, layouts/auth.blade.php

## JavaScript (Vite)
- Vanilla JS or Alpine.js for interactivity (no full React/Vue)
- Tiptap initialized in its own module: resources/js/editor.js
- Keep JS minimal - let Blade/PHP do the heavy lifting

## CSS
- Use Tailwind CSS utility classes
- Avoid custom CSS unless Tailwind can't handle it
- Mobile-first: write base styles for mobile, override for desktop (md: lg:)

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

# AI Workflow Rules

## Purpose
These rules ensure any AI agent working on this project produces
consistent, predictable output that matches the project's decisions.

## Before writing any code
1. Read project-overview.md - understand the stack and goals
2. Read code-standard.md - follow conventions exactly
3. Read ui-architecture-context.md - respect component structure
4. Check progress-tracker.md - don't rebuild what's already done

## Rules
- Never suggest switching tech stack mid-project
- Prefer Eloquent and Laravel query builder; use raw SQL only when necessary and reviewed
- Never put logic in Blade views
- Never create a new pattern without noting it in code-standard.md
- Always use Tailwind for styling - no inline styles
- Use Policies for model authorization; do not place ownership checks inline in controllers
- When generating migrations, always include rollback (down method)
- When generating a controller method, always include the Form Request
- When completing a feature, add or update relevant tests unless the change is documentation-only
- Run Laravel Pint after PHP changes when available
- Explain what you are building and WHY before writing code
- If a decision conflicts with project standards, flag it - don't silently deviate
- Do not overwrite or revert existing user changes unless explicitly asked
- Always check progress-tracker.md and update it after completing a step

## Response format for this project
- Explain concept briefly (the WHY) before showing code
- When showing generated code snippets, show complete relevant files or complete changed blocks - no placeholder shortcuts
- After each major step, summarize what was done and what comes next

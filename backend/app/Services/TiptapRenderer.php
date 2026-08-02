<?php

namespace App\Services;

/**
 * Renders a Tiptap document (stored as JSON in notes.content) into HTML
 * for the read-only note card previews.
 *
 * The Tiptap structure looks like:
 *   { type: 'doc', content: [ { type: 'paragraph', content: [...] }, ... ] }
 *
 * WHY THIS IS A CLASS AND NOT A BLADE @php FUNCTION
 * This logic used to live in a @php block inside note-content-preview.blade.php.
 * Blade includes a component's compiled file once per usage, and a PHP function
 * declaration at include scope is global and permanent — so the second note card
 * on a page fataled with "Cannot redeclare renderTiptapNode()". Private methods
 * cannot be redeclared, so moving it here makes that whole class of bug impossible.
 *
 * OUTPUT SAFETY
 * The view renders this with {!! !!}, which code-standard.md permits only for
 * explicitly sanitized content. That holds here by construction:
 *   - every text node passes through e()
 *   - every tag, class and attribute is a hardcoded string literal
 *   - no value from the document is ever interpolated into an attribute position
 * Keep it that way when adding node types.
 *
 * CLASS PARITY WITH THE EDITOR
 * The Tailwind classes below mirror resources/js/editor.js, which pushes the same
 * classes through each Tiptap extension's HTMLAttributes. Change one, change both,
 * or the card preview and the editor modal will drift apart visually.
 */
class TiptapRenderer
{
    /**
     * Hard ceiling on nesting depth. Guards against a malformed or
     * pathologically nested document exhausting the stack mid-render.
     */
    private const MAX_DEPTH = 20;

    /**
     * Entry point: render a whole document to HTML.
     * Null-safe — a note saved with an empty editor stores null.
     */
    public function toHtml(?array $doc): string
    {
        return collect($doc['content'] ?? [])
            ->map(fn ($node) => $this->node($node, 1))
            ->implode('');
    }

    /**
     * Render a single node and, recursively, its children.
     */
    private function node(mixed $node, int $depth): string
    {
        if (! is_array($node) || ! isset($node['type']) || $depth > self::MAX_DEPTH) {
            return '';
        }

        return match ($node['type']) {
            'paragraph' => "<p>{$this->children($node, $depth)}</p>",

            'text' => $this->applyMarks(
                e($node['text'] ?? ''),
                $node['marks'] ?? []
            ),

            // Shift+Enter. Without this case a hard break renders as nothing,
            // silently collapsing two lines into one.
            'hardBreak' => '<br>',

            // pl-5 (list-style-position: outside) rather than list-inside: a listItem
            // always wraps its text in a block <p>, and an inside-positioned marker
            // gets pushed onto its own line above that block.
            'bulletList' => "<ul class='list-disc pl-5'>{$this->children($node, $depth)}</ul>",

            'orderedList' => "<ol class='list-decimal pl-5'>{$this->children($node, $depth)}</ol>",

            'listItem' => "<li>{$this->children($node, $depth)}</li>",

            'taskList' => "<ul class='space-y-0.5'>{$this->children($node, $depth)}</ul>",

            'taskItem' => $this->taskItem($node, $depth),

            'blockquote' => "<blockquote class='border-l-2 border-gray-400 pl-3 italic'>{$this->children($node, $depth)}</blockquote>",

            'codeBlock' => "<pre class='bg-black/5 rounded p-2 text-xs overflow-x-auto'><code>{$this->children($node, $depth)}</code></pre>",

            'horizontalRule' => "<hr class='border-gray-400/40 my-2'>",

            // Unknown node type: render its children so text is never lost.
            default => $this->children($node, $depth),
        };
    }

    /**
     * Render a node's child nodes and join them.
     */
    private function children(array $node, int $depth): string
    {
        return collect($node['content'] ?? [])
            ->map(fn ($child) => $this->node($child, $depth + 1))
            ->implode('');
    }

    /**
     * Wrap already-escaped text in its mark tags (bold, italic, ...).
     * Marks nest, so each one wraps the result of the previous.
     */
    private function applyMarks(string $text, array $marks): string
    {
        foreach ($marks as $mark) {
            $text = match ($mark['type'] ?? null) {
                'bold' => "<strong>{$text}</strong>",
                'italic' => "<em>{$text}</em>",
                'strike' => "<s>{$text}</s>",
                'underline' => "<u>{$text}</u>",
                'code' => "<code class='bg-black/5 rounded px-1 text-xs'>{$text}</code>",
                default => $text,
            };
        }

        return $text;
    }

    /**
     * A checklist item. Checked items show a check icon and struck-through text
     * rather than a ticked checkbox — see ui-architecture-context.md.
     */
    private function taskItem(array $node, int $depth): string
    {
        $checked = (bool) ($node['attrs']['checked'] ?? false);

        $icon = $checked
            ? "<svg class='w-3.5 h-3.5 text-gray-700 inline shrink-0' fill='currentColor' viewBox='0 0 20 20'><path fill-rule='evenodd' d='M16.7 5.3a1 1 0 010 1.4l-8 8a1 1 0 01-1.4 0l-4-4a1 1 0 111.4-1.4L8 12.6l7.3-7.3a1 1 0 011.4 0z' clip-rule='evenodd'/></svg>"
            : "<span class='inline-block w-3.5 h-3.5 border border-gray-400 rounded-sm shrink-0'></span>";

        $lineClass = $checked ? 'line-through text-gray-400' : '';

        return "<li class='flex items-start gap-2 {$lineClass}'>{$icon}<span>{$this->children($node, $depth)}</span></li>";
    }
}

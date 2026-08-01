@props(['content'])

@php
    // Recursive function to render Tiptap JSON nodes as HTML
    // Tiptap content structure looks like:
    // { type: 'doc', content: [ { type: 'paragraph', content: [...] }, ... ] }
    function renderTiptapNode($node): string {
        if (!isset($node['type'])) {
            return '';
        }

        $html = '';

        switch ($node['type']) {
            case 'paragraph':
                $inner = collect($node['content'] ?? [])->map(fn($n) => renderTiptapNode($n))->implode('');
                $html = "<p>{$inner}</p>";
                break;

            case 'text':
                $text = e($node['text'] ?? '');
                foreach (($node['marks'] ?? []) as $mark) {
                    if ($mark['type'] === 'bold') $text = "<strong>{$text}</strong>";
                    if ($mark['type'] === 'italic') $text = "<em>{$text}</em>";
                }
                $html = $text;
                break;

            case 'bulletList':
                $items = collect($node['content'] ?? [])->map(fn($n) => renderTiptapNode($n))->implode('');
                $html = "<ul class='list-disc list-inside'>{$items}</ul>";
                break;

            case 'listItem':
                $inner = collect($node['content'] ?? [])->map(fn($n) => renderTiptapNode($n))->implode('');
                $html = "<li>{$inner}</li>";
                break;

            case 'taskList':
                $items = collect($node['content'] ?? [])->map(fn($n) => renderTiptapNode($n))->implode('');
                $html = "<ul class='space-y-0.5'>{$items}</ul>";
                break;

            case 'taskItem':
                $checked = ($node['attrs']['checked'] ?? false) ? 'checked' : '';
                $checkIcon = $checked
                    ? "<svg class='w-3.5 h-3.5 text-gray-700 inline shrink-0' fill='currentColor' viewBox='0 0 20 20'><path fill-rule='evenodd' d='M16.7 5.3a1 1 0 010 1.4l-8 8a1 1 0 01-1.4 0l-4-4a1 1 0 111.4-1.4L8 12.6l7.3-7.3a1 1 0 011.4 0z' clip-rule='evenodd'/></svg>"
                    : "<span class='inline-block w-3.5 h-3.5 border border-gray-400 rounded-sm shrink-0'></span>";
                $inner = collect($node['content'] ?? [])->map(fn($n) => renderTiptapNode($n))->implode('');
                $lineClass = $checked ? 'line-through text-gray-400' : '';
                $html = "<li class='flex items-start gap-2 {$lineClass}'>{$checkIcon}<span>{$inner}</span></li>";
                break;

            default:
                $html = collect($node['content'] ?? [])->map(fn($n) => renderTiptapNode($n))->implode('');
        }

        return $html;
    }

    $renderedHtml = collect($content['content'] ?? [])
        ->map(fn($node) => renderTiptapNode($node))
        ->implode('');
@endphp

<div class="tiptap-preview">
    {!! $renderedHtml !!}
</div>
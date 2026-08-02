<?php

namespace App\View\Components;

use App\Services\TiptapRenderer;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Renders a note's Tiptap JSON as read-only HTML for the card previews.
 *
 * Class-based rather than anonymous so the rendering work happens here and the
 * Blade template stays pure markup, per code-standard.md ("keep logic out of Blade").
 */
class NoteContentPreview extends Component
{
    /**
     * $content is public so it is exposed to the view; $renderer is protected
     * so it stays out of the view and is resolved from the service container.
     */
    public function __construct(
        public ?array $content,
        protected TiptapRenderer $renderer,
    ) {}

    public function render(): View
    {
        return view('components.note-content-preview', [
            'html' => $this->renderer->toHtml($this->content),
        ]);
    }
}

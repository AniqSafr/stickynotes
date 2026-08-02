{{-- Markup only. The Tiptap JSON → HTML rendering lives in App\Services\TiptapRenderer,
     reached via App\View\Components\NoteContentPreview. The {!! !!} is safe because that
     renderer escapes every text node and emits only hardcoded tags and classes. --}}
<div class="tiptap-preview">
    {!! $html !!}
</div>

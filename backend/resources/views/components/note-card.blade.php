@props(['note'])

@php
    $bgClass = match($note->color) {
        'yellow' => 'bg-note-yellow',
        'green'  => 'bg-note-green',
        'pink'   => 'bg-note-pink',
        'blue'   => 'bg-note-blue',
        'purple' => 'bg-note-purple',
        'grey'   => 'bg-note-grey',
        default  => 'bg-note-white border border-gray-200',
    };
@endphp

{{-- Click behaviour is delegated in notes.js, not bound inline here:
     single click opens the modal, double click opens the note in its own
     window, and the two need a shared timer to tell each other apart.
     select-none stops a double-click from highlighting the preview text. --}}
<div
    data-note-card
    data-note-id="{{ $note->id }}"
    title="Double-click to open in its own window"
    class="{{ $bgClass }} rounded-2xl shadow-sm hover:shadow-md transition-shadow
           p-4 cursor-pointer select-none relative group">

    {{-- Pin indicator --}}
    @if ($note->is_pinned)
        <div class="absolute top-3 right-3 text-gray-700/60">
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                <path d="M16 9V4h1a1 1 0 000-2H7a1 1 0 000 2h1v5a3 3 0 01-3 3v2h5.97v7l1 1 1-1v-7H19v-2a3 3 0 01-3-3z"/>
            </svg>
        </div>
    @endif

    {{-- Title --}}
    @if ($note->title)
        <h3 class="font-semibold text-gray-900 mb-2 pr-6">{{ $note->title }}</h3>
    @endif

    {{-- Content preview — rendered from Tiptap JSON --}}
    <div class="text-sm text-gray-800 space-y-1 max-h-40 overflow-hidden">
        <x-note-content-preview :content="$note->content" />
    </div>

    {{-- Label chips --}}
    @if ($note->labels->isNotEmpty())
        <div class="flex flex-wrap gap-1.5 mt-3">
            @foreach ($note->labels as $label)
                <x-label-chip :label="$label" :interactive="false" />
            @endforeach
        </div>
    @endif

</div>
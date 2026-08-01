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

<div class="{{ $bgClass }} rounded-2xl shadow-sm p-4 relative opacity-60 hover:opacity-80 transition-opacity">

    {{-- Title --}}
    @if ($note->title)
        <h3 class="font-semibold text-gray-700 mb-2">{{ $note->title }}</h3>
    @endif

    {{-- Content preview --}}
    <div class="text-sm text-gray-600 space-y-1 max-h-40 overflow-hidden">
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

    {{-- Actions --}}
    <div class="flex items-center gap-2 mt-4 pt-3 border-t border-gray-900/10">
        <form method="POST" action="{{ route('notes.restore', $note) }}" class="flex-1">
            @csrf
            @method('PATCH')
            <button type="submit"
                    class="w-full flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-lg
                           bg-white/70 hover:bg-white text-sm font-medium text-gray-700 transition">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                Restore
            </button>
        </form>

        <form method="POST"
              action="{{ route('notes.destroy', $note) }}"
              onsubmit="return confirm('Permanently delete this note? This cannot be undone.');">
            @csrf
            @method('DELETE')
            <button type="submit"
                    class="flex items-center justify-center px-3 py-1.5 rounded-lg
                           bg-white/70 hover:bg-red-50 hover:text-red-500 text-gray-700 transition">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
            </button>
        </form>
    </div>

</div>
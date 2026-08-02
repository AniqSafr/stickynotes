@php
    $currentRoute = request()->route()->getName();
@endphp

<div {{ $attributes->merge(['class' => 'fixed bottom-0 left-0 right-0 bg-white border-t border-gray-200 h-16 flex items-center justify-around px-1 z-20']) }}>

    <a href="{{ route('notes.index') }}"
       class="flex flex-col items-center gap-0.5 px-2 py-1
              {{ $currentRoute === 'notes.index' && !request('pinned') && !request()->query('label') ? 'text-accent-500' : 'text-gray-400' }}">
        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h7" />
        </svg>
        <span class="text-[9px] font-medium">Notes</span>
    </a>

    <a href="{{ route('notes.index', ['pinned' => 1]) }}"
       class="flex flex-col items-center gap-0.5 px-2 py-1
              {{ request('pinned') ? 'text-accent-500' : 'text-gray-400' }}">
        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M5 5v14l7-4 7 4V5a2 2 0 00-2-2H7a2 2 0 00-2 2z" />
        </svg>
        <span class="text-[9px] font-medium">Pinned</span>
    </a>

    {{-- Elevated center "+" button --}}
    <button
        type="button"
        onclick="window.dispatchEvent(new CustomEvent('open-note-editor'))"
        class="flex items-center justify-center w-12 h-12 rounded-full bg-accent-500
               text-white shadow-lg -mt-6 hover:bg-accent-600 transition shrink-0">
        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
        </svg>
    </button>

    <a href="{{ route('notes.archive') }}"
       class="flex flex-col items-center gap-0.5 px-2 py-1
              {{ $currentRoute === 'notes.archive' ? 'text-accent-500' : 'text-gray-400' }}">
        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 01-2-2V5a2 2 0 012-2h14a2 2 0 012 2v1a2 2 0 01-2 2M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8" />
        </svg>
        <span class="text-[9px] font-medium">Archive</span>
    </a>

    <a href="{{ route('labels.index') }}"
       class="flex flex-col items-center gap-0.5 px-2 py-1
              {{ $currentRoute === 'labels.index' ? 'text-accent-500' : 'text-gray-400' }}">
        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5.586a1 1 0 01.707.293l7.414 7.414a1 1 0 010 1.414l-7.586 7.586a1 1 0 01-1.414 0L4.293 12.293A1 1 0 014 11.586V5a2 2 0 012-2z" />
        </svg>
        <span class="text-[9px] font-medium">Labels</span>
    </a>

</div>
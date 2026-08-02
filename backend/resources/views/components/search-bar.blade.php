@props(['value' => ''])

<form method="GET" action="{{ route('notes.index') }}" class="flex-1 max-w-xl">
    {{-- Preserve label/pinned filters when searching --}}
    @if (request()->query('label'))
        <input type="hidden" name="label" value="{{ request()->query('label') }}">
    @endif
    @if (request('pinned'))
        <input type="hidden" name="pinned" value="{{ request('pinned') }}">
    @endif

    <div class="relative">
        <svg class="w-4 h-4 text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2"
             fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z" />
        </svg>
        <input
            type="text"
            name="search"
            value="{{ $value }}"
            placeholder="Search notes..."
            class="w-full bg-gray-100 border-none rounded-full pl-10 pr-4 py-2.5 text-sm
                   focus:outline-none focus:ring-2 focus:ring-accent-500 focus:bg-white transition" />
    </div>
</form>
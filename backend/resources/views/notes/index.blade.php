<x-layouts.app title="StickyNotes — {{ $pageTitle ?? 'All Notes' }}">

    <x-slot name="topbar">
        <div class="flex items-center justify-between w-full md:w-auto gap-3">
            <h1 class="text-xl md:text-2xl font-bold text-gray-900 shrink-0">
                {{ $pageTitle ?? 'All Notes' }}
            </h1>
            <div class="md:hidden">
                <x-view-toggle active="grid" />
            </div>
        </div>

        <x-search-bar :value="$keyword ?? ''" />

        <div class="hidden md:block">
            <x-view-toggle active="grid" />
        </div>
    </x-slot>

    @php
        $hasAnyNotes = $pinnedNotes->isNotEmpty() || $unpinnedNotes->isNotEmpty();
        $isSearching = !empty($keyword);
    @endphp

    @if (!$hasAnyNotes)
        @if ($isSearching)
            <x-empty-state title="No matching notes" message="Try a different keyword or clear your search." />
        @else
            <x-empty-state title="No notes yet" message="Tap the + button to create your first sticky note." />
        @endif
    @else

        {{-- Pinned section --}}
        @if ($pinnedNotes->isNotEmpty())
            <div class="mb-8">
                <div class="flex items-center gap-1.5 mb-3 text-xs font-semibold text-gray-400 tracking-wide">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M5 5v14l7-4 7 4V5a2 2 0 00-2-2H7a2 2 0 00-2 2z" />
                    </svg>
                    PINNED
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                    @foreach ($pinnedNotes as $note)
                        <x-note-card :note="$note" />
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Others section --}}
        @if ($unpinnedNotes->isNotEmpty())
            <div>
                @if ($pinnedNotes->isNotEmpty())
                    <div class="text-xs font-semibold text-gray-400 tracking-wide mb-3">OTHERS</div>
                @endif
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                    @foreach ($unpinnedNotes as $note)
                        <x-note-card :note="$note" />
                    @endforeach
                </div>
            </div>
        @endif

    @endif

    {{-- Floating "+" button — desktop only, mobile uses bottom-nav's FAB --}}
    <button type="button" onclick="window.dispatchEvent(new CustomEvent('open-note-editor'))" class="hidden md:flex fixed bottom-8 right-8 w-14 h-14 rounded-full bg-accent-500
               text-white shadow-lg hover:bg-accent-600 transition items-center justify-center">
        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
        </svg>
    </button>

</x-layouts.app>
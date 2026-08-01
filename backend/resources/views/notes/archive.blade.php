<x-layouts.app title="StickyNotes — Archive">

    <x-slot name="topbar">
        <h1 class="text-2xl font-bold text-gray-900 shrink-0">Archive</h1>
        <div class="flex-1"></div>
    </x-slot>

    @if ($notes->isEmpty())
        <x-empty-state
            title="Archive is empty"
            message="Notes you archive will show up here." />
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            @foreach ($notes as $note)
                <x-archived-note-card :note="$note" />
            @endforeach
        </div>
    @endif

</x-layouts.app>
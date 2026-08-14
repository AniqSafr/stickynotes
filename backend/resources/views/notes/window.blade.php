{{-- One note, filling its own browser window. Opened by double-clicking a note
     card; resize and move it with the window's own chrome.

     No note payload is embedded here on purpose: x-init calls the very same
     openEditor() the modal uses, which fetches /notes/{id}/json. One code path,
     one payload shape, nothing to keep in sync between the two hosts. --}}

<x-layouts.note-window title="{{ $note->title ?: 'Untitled note' }} — StickyNotes">

    <div x-data="noteEditor({ mode: 'standalone' })"
         x-init="openEditor({{ $note->id }})"
         class="h-dvh w-full flex flex-col overflow-hidden"
         :style="{ backgroundColor: colors[selectedColor] }">

        <x-note-editor-body :all-labels="$allLabels" :standalone="true" />

    </div>

</x-layouts.note-window>

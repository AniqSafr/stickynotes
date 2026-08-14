{{-- Modal chrome only — the editor itself lives in x-note-editor-body, shared
     with the standalone notes/window page so the two cannot drift apart. --}}

@props(['allLabels' => []])

<div id="note-editor-modal" x-data="noteEditor({ mode: 'modal' })" x-show="open" x-cloak
    @open-note-editor.window="openEditor($event.detail?.noteId)"
    class="fixed inset-0 z-50 flex items-end md:items-center justify-center md:p-4" style="display: none;">

    {{-- Backdrop. Closing this way used to discard everything typed; closeEditor()
         now flushes the autosave first. --}}
    <div class="absolute inset-0 bg-black/40" @click="closeEditor()"></div>

    {{-- Modal — full width sheet on mobile, centered card on desktop --}}
    <div class="relative bg-note-yellow w-full md:max-w-lg rounded-t-2xl md:rounded-2xl shadow-xl overflow-hidden
                max-h-[92dvh] md:max-h-[85dvh] flex flex-col" :style="{ backgroundColor: colors[selectedColor] }">

        {{-- Top border accent matches original mockup --}}
        <div class="h-1.5 shrink-0" :style="{ backgroundColor: colors[selectedColor] }"></div>

        <x-note-editor-body :all-labels="$allLabels" />

    </div>
</div>

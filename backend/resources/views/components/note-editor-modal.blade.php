<div id="note-editor-modal" x-data="noteEditor()" x-show="open" x-cloak
    @open-note-editor.window="openEditor($event.detail?.noteId)"
    class="fixed inset-0 z-50 flex items-end md:items-center justify-center md:p-4" style="display: none;">

    {{-- Backdrop --}}
    <div class="absolute inset-0 bg-black/40" @click="closeEditor()"></div>

    {{-- Modal — full width sheet on mobile, centered card on desktop --}}
    <div class="relative bg-note-yellow w-full md:max-w-lg rounded-t-2xl md:rounded-2xl shadow-xl overflow-hidden
                max-h-[92vh] md:max-h-[85vh] flex flex-col" :style="{ backgroundColor: colors[selectedColor] }">

        {{-- Top border accent matches original mockup --}}
        <div class="h-1.5" :style="{ backgroundColor: colors[selectedColor] }"></div>

        <div class="bg-white/40 backdrop-blur-sm">

            {{-- Color picker row + close --}}
            <div class="flex items-center justify-between px-5 pt-4 pb-3">
                <div class="flex items-center gap-2">
                    <template x-for="(hex, key) in colors" :key="key">
                        <button type="button" @click="selectedColor = key" class="w-6 h-6 rounded-full transition"
                            :class="selectedColor === key ? 'ring-2 ring-offset-2 ring-accent-500' : 'border border-gray-300'"
                            :style="{ backgroundColor: hex }">
                        </button>
                    </template>
                </div>
                <button type="button" @click="closeEditor()" class="text-gray-400 hover:text-gray-600">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Title input --}}
            <div class="px-5">
                <input type="text" x-model="title" placeholder="Title" class="w-full text-lg font-semibold bg-transparent border-none focus:outline-none
                           placeholder-gray-400 text-gray-900 py-1" />
            </div>

            {{-- Tiptap editor mounts here --}}
            <div class="px-5 py-3 flex-1 overflow-y-auto min-h-[100px]">
                <div id="tiptap-editor" class="prose prose-sm max-w-none focus:outline-none"></div>
            </div>

            {{-- Toolbar --}}
            <div class="flex items-center gap-1 px-5 py-2 border-t border-gray-200/60">
                <button type="button" onclick="window.tiptapEditor?.chain().focus().toggleBold().run()"
                    class="p-1.5 rounded hover:bg-gray-200/60 font-bold text-sm text-gray-700">B</button>
                <button type="button" onclick="window.tiptapEditor?.chain().focus().toggleItalic().run()"
                    class="p-1.5 rounded hover:bg-gray-200/60 italic text-sm text-gray-700">i</button>
                <div class="w-px h-4 bg-gray-300 mx-1"></div>
                <button type="button" onclick="window.tiptapEditor?.chain().focus().toggleBulletList().run()"
                    class="p-1.5 rounded hover:bg-gray-200/60 text-gray-700">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01" />
                    </svg>
                </button>
                <button type="button" onclick="window.tiptapEditor?.chain().focus().toggleTaskList().run()"
                    class="p-1.5 rounded hover:bg-gray-200/60 text-gray-700">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                    </svg>
                </button>
            </div>

            {{-- Labels --}}
            <div class="px-5 py-3 border-t border-gray-200/60">
                <p class="text-xs text-gray-500 mb-2">Labels:</p>
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($allLabels ?? [] as $label)
                        <button type="button" @click="toggleLabel({{ $label->id }})"
                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium border transition"
                            :class="selectedLabels.includes({{ $label->id }})
                                        ? 'text-white border-transparent'
                                        : 'bg-white text-gray-700 border-gray-200 hover:border-gray-300'"
                            :style="selectedLabels.includes({{ $label->id }}) ? 'background-color: {{ $label->color }}' : ''">
                            <template x-if="selectedLabels.includes({{ $label->id }})">
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                            </template>
                            <template x-if="!selectedLabels.includes({{ $label->id }})">
                                <span class="w-1.5 h-1.5 rounded-full" style="background-color: {{ $label->color }}"></span>
                            </template>
                            {{ $label->name }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Footer actions --}}
            <div class="flex items-center justify-between px-5 py-3 border-t border-gray-200/60">
                <div class="flex items-center gap-2">
                    {{-- Archive/Delete — only shown when editing an existing note --}}
                    <template x-if="noteId">
                        <button type="button" @click="archiveNote()"
                            class="p-2 rounded-lg border border-gray-200 text-gray-500 hover:bg-gray-100">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M5 8h14M5 8a2 2 0 01-2-2V5a2 2 0 012-2h14a2 2 0 012 2v1a2 2 0 01-2 2M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8" />
                            </svg>
                        </button>
                    </template>
                    <template x-if="noteId">
                        <button type="button" @click="deleteNote()"
                            class="p-2 rounded-lg border border-gray-200 text-gray-500 hover:bg-red-50 hover:text-red-500">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                        </button>
                    </template>
                </div>

                <div class="flex items-center gap-2">
                    <button type="button" @click="closeEditor()"
                        class="px-4 py-2 rounded-lg border border-gray-300 text-sm font-medium text-gray-700 hover:bg-gray-50">
                        Close
                    </button>
                    <button type="button" @click="saveNote()"
                        class="px-5 py-2 rounded-lg bg-accent-500 text-sm font-medium text-white hover:bg-accent-600">
                        Save
                    </button>
                </div>
            </div>

        </div>
    </div>
</div>
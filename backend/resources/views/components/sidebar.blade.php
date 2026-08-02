@php
    $currentRoute = request()->route()->getName();
    $activeLabelId = request()->query('label');

    // "All Notes" is only active on an UNFILTERED /notes. The pinned + label views
    // share the notes.index route, so both filters have to be excluded or their
    // nav item lights up at the same time as this one.
    $isAllNotes = $currentRoute === 'notes.index' && !$activeLabelId && !request('pinned');
@endphp

<div {{ $attributes->merge(['class' => 'w-64 bg-white border-r border-gray-200 flex flex-col shrink-0']) }}>

    {{-- Logo --}}
    <div class="flex items-center gap-3 px-5 py-5">
        <div class="w-9 h-9 bg-note-yellow rounded-xl flex items-center justify-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-800" fill="none" viewBox="0 0 24 24"
                stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
        </div>
        <span class="font-script text-xl text-gray-900">StickyNotes</span>
    </div>

    {{-- Main nav --}}
    <nav class="px-3 space-y-1">

        <a href="{{ route('notes.index') }}" class="flex items-center justify-between px-3 py-2 rounded-lg text-sm font-medium transition
                  {{ $isAllNotes
    ? 'bg-accent-500 text-white'
    : 'text-gray-700 hover:bg-gray-100' }}">
            <span class="flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h7" />
                </svg>
                All Notes
            </span>
            <span class="text-xs {{ $isAllNotes ? 'text-white/80' : 'text-gray-400' }}">
                {{ $allNotesCount ?? 0 }}
            </span>
        </a>

        <a href="{{ route('notes.index', ['pinned' => 1]) }}" class="flex items-center justify-between px-3 py-2 rounded-lg text-sm font-medium transition
                  {{ request('pinned')
    ? 'bg-accent-500 text-white'
    : 'text-gray-700 hover:bg-gray-100' }}">
            <span class="flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M5 5v14l7-4 7 4V5a2 2 0 00-2-2H7a2 2 0 00-2 2z" />
                </svg>
                Pinned
            </span>
            <span class="text-xs {{ request('pinned') ? 'text-white/80' : 'text-gray-400' }}">
                {{ $pinnedCount ?? 0 }}
            </span>
        </a>

        <a href="{{ route('notes.archive') }}" class="flex items-center justify-between px-3 py-2 rounded-lg text-sm font-medium transition
                  {{ $currentRoute === 'notes.archive'
    ? 'bg-accent-500 text-white'
    : 'text-gray-700 hover:bg-gray-100' }}">
            <span class="flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M5 8h14M5 8a2 2 0 01-2-2V5a2 2 0 012-2h14a2 2 0 012 2v1a2 2 0 01-2 2M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8" />
                </svg>
                Archive
            </span>
            <span class="text-xs {{ $currentRoute === 'notes.archive' ? 'text-white/80' : 'text-gray-400' }}">
                {{ $archiveCount ?? 0 }}
            </span>
        </a>

    </nav>

    {{-- Labels section --}}
    <div class="px-3 mt-6">
        <div class="flex items-center justify-between px-3 mb-2">
            <span class="text-xs font-semibold text-gray-400 tracking-wide">LABELS</span>
            <button type="button" onclick="document.getElementById('quick-add-label').classList.toggle('hidden')"
                class="text-gray-400 hover:text-accent-500 transition">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
            </button>
        </div>

        {{-- Quick add label form — hidden by default --}}
        <form id="quick-add-label" method="POST" action="{{ route('labels.store') }}"
            class="hidden px-3 mb-2 space-y-2">
            @csrf

            <input type="text" name="name" placeholder="Label name" required class="w-full text-sm border border-gray-200 rounded-lg px-2 py-1.5
               focus:outline-none focus:ring-2 focus:ring-accent-500" />

            {{-- Mini color picker for the new label --}}
            <div class="flex items-center gap-1.5 px-1">
                @foreach (['#3b82f6', '#22c55e', '#a855f7', '#ec4899', '#ef4444', '#f59e0b', '#64748b'] as $hex)
                    <label class="cursor-pointer">
                        <input type="radio" name="color" value="{{ $hex }}" class="hidden peer" {{ $loop->first ? 'checked' : '' }}>
                        <span
                            class="block w-4 h-4 rounded-full peer-checked:ring-2 peer-checked:ring-offset-1 peer-checked:ring-gray-400"
                            style="background-color: {{ $hex }}"></span>
                    </label>
                @endforeach
            </div>

            <button type="submit"
                class="w-full text-xs font-medium bg-accent-500 text-white rounded-lg py-1.5 hover:bg-accent-600 transition">
                Add Label
            </button>
        </form>

        <div class="space-y-0.5">
            @forelse ($sidebarLabels ?? [] as $label)
                @php $isActive = $activeLabelId == $label->id; @endphp
                <div class="flex items-center justify-between px-3 py-1.5 rounded-lg group">
                    <a href="{{ route('notes.index', ['label' => $label->id]) }}" class="flex items-center gap-2 text-sm flex-1 truncate
                          {{ $isActive ? 'text-accent-600 font-medium' : 'text-gray-600 hover:text-gray-900' }}">
                        <span class="w-2 h-2 rounded-full shrink-0"
                            style="background-color: {{ $label->color ?? '#94a3b8' }}"></span>
                        {{ $label->name }}
                    </a>

                    <div class="flex items-center gap-1.5 shrink-0">
                        {{-- Delete button — appears on row hover --}}
                        <form method="POST" action="{{ route('labels.destroy', $label) }}"
                            onsubmit="return confirm('Delete label &quot;{{ $label->name }}&quot;? Notes will keep their content but lose this label.');"
                            class="hidden group-hover:block">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-gray-400 hover:text-red-500">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                            </button>
                        </form>
                        @if ($isActive)
                            <a href="{{ route('notes.index') }}" class="text-gray-400 hover:text-gray-600">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </a>
                        @else
                            <span class="text-xs text-gray-400 group-hover:hidden">{{ $label->notes_count }}</span>
                        @endif
                    </div>
                </div>
            @empty
                <p class="px-3 text-xs text-gray-400">No labels yet</p>
            @endforelse
        </div>
    </div>

    {{-- Spacer pushes user footer to bottom --}}
    <div class="flex-1"></div>

    {{-- User footer --}}
    <div class="px-4 py-4 border-t border-gray-100 flex items-center gap-3">
        <div
            class="w-8 h-8 rounded-full bg-accent-100 text-accent-700 flex items-center justify-center text-sm font-semibold shrink-0">
            {{ strtoupper(substr(auth()->user()->name ?? '?', 0, 1)) }}
        </div>
        <div class="flex-1 min-w-0">
            <p class="text-sm font-medium text-gray-900 truncate">{{ auth()->user()->name }}</p>
            <p class="text-xs text-gray-400 truncate">{{ auth()->user()->email }}</p>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="text-gray-400 hover:text-gray-600">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
            </button>
        </form>
    </div>

</div>
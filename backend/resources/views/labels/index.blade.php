<x-layouts.app title="StickyNotes — Labels">

    <x-slot name="topbar">
        <h1 class="text-2xl font-bold text-gray-900 shrink-0">Labels</h1>
        <div class="flex-1"></div>
    </x-slot>

    {{-- Add new label --}}
    <form method="POST" action="{{ route('labels.store') }}" class="bg-white rounded-2xl p-4 mb-6 shadow-sm">
        @csrf

        <input
            type="text"
            name="name"
            placeholder="New label name"
            required
            class="w-full text-sm border border-gray-200 rounded-lg px-3 py-2 mb-3
                   focus:outline-none focus:ring-2 focus:ring-accent-500" />

        <div class="flex items-center gap-2 mb-3">
            @foreach (['#3b82f6', '#22c55e', '#a855f7', '#ec4899', '#ef4444', '#f59e0b', '#64748b'] as $hex)
                <label class="cursor-pointer">
                    <input type="radio" name="color" value="{{ $hex }}" class="hidden peer" {{ $loop->first ? 'checked' : '' }}>
                    <span class="block w-6 h-6 rounded-full peer-checked:ring-2 peer-checked:ring-offset-1 peer-checked:ring-gray-400"
                          style="background-color: {{ $hex }}"></span>
                </label>
            @endforeach
        </div>

        @error('name')
            <p class="text-xs text-red-500 mb-2">{{ $message }}</p>
        @enderror

        <button type="submit"
                class="w-full text-sm font-medium bg-accent-500 text-white rounded-lg py-2.5 hover:bg-accent-600 transition">
            Add Label
        </button>
    </form>

    {{-- Existing labels --}}
    <div class="space-y-2">
        @forelse ($labels as $label)
            <div class="flex items-center justify-between bg-white rounded-xl px-4 py-3 shadow-sm">
                <a href="{{ route('notes.index', ['label' => $label->id]) }}" class="flex items-center gap-2.5 flex-1">
                    <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $label->color }}"></span>
                    <span class="text-sm font-medium text-gray-800">{{ $label->name }}</span>
                    <span class="text-xs text-gray-400">({{ $label->notes_count }})</span>
                </a>

                <form method="POST"
                      action="{{ route('labels.destroy', $label) }}"
                      onsubmit="return confirm('Delete label &quot;{{ $label->name }}&quot;?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-gray-400 hover:text-red-500 p-1">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                    </button>
                </form>
            </div>
        @empty
            <x-empty-state title="No labels yet" message="Add one above to start organizing your notes." />
        @endforelse
    </div>

</x-layouts.app>
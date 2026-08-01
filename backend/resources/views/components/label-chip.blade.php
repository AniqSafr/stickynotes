@props(['label', 'selected' => false, 'interactive' => true])

@if ($interactive)
    {{-- Interactive version — used inside the note editor modal, toggles selection --}}
    <button
        type="button"
        data-label-id="{{ $label->id }}"
        onclick="toggleLabelSelection(this)"
        class="label-chip inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium
               border transition
               {{ $selected
                    ? 'text-white border-transparent'
                    : 'bg-white text-gray-700 border-gray-200 hover:border-gray-300' }}"
        style="{{ $selected ? 'background-color: ' . ($label->color ?? '#94a3b8') : '' }}">

        @if ($selected)
            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
        @else
            <span class="w-1.5 h-1.5 rounded-full" style="background-color: {{ $label->color ?? '#94a3b8' }}"></span>
        @endif

        {{ $label->name }}
    </button>
@else
    {{-- Static display version — used on note cards, not clickable --}}
    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-white/60 text-gray-700">
        <span class="w-1.5 h-1.5 rounded-full" style="background-color: {{ $label->color ?? '#94a3b8' }}"></span>
        {{ $label->name }}
    </span>
@endif
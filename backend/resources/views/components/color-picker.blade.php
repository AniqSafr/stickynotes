@props(['selected' => 'yellow'])

@php
    $colors = [
        'yellow' => '#FFF9C4',
        'green'  => '#CCFF90',
        'pink'   => '#F48FB1',
        'blue'   => '#81D4FA',
        'purple' => '#CE93D8',
        'white'  => '#FFFFFF',
        'grey'   => '#CFD8DC',
    ];
@endphp

<div class="flex items-center gap-2" id="color-picker">
    @foreach ($colors as $key => $hex)
        <button
            type="button"
            data-color="{{ $key }}"
            onclick="selectColor(this)"
            class="color-swatch w-6 h-6 rounded-full transition
                   {{ $selected === $key ? 'ring-2 ring-offset-2 ring-accent-500' : 'border border-gray-300' }}"
            style="background-color: {{ $hex }};">
        </button>
    @endforeach

    {{-- Hidden input that actually gets submitted with the form --}}
    <input type="hidden" name="color" id="selected-color-input" value="{{ $selected }}" />
</div>
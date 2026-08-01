<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'StickyNotes' }}</title>
    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="font-sans antialiased bg-gray-50 text-gray-900">

    @if (session('success') || session('error') || $errors->any())
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)" class="fixed top-4 left-1/2 -translate-x-1/2 z-50 px-4 py-2.5 rounded-lg shadow-lg text-sm font-medium
                   max-w-[90%] sm:max-w-sm text-center
                   {{ session('success') ? 'bg-gray-900 text-white' : 'bg-red-500 text-white' }}">
            {{ session('success') ?? session('error') ?? $errors->first() }}
        </div>
    @endif

    <div class="flex h-screen overflow-hidden">

        {{-- Sidebar — hidden on mobile, visible md and up --}}
        <x-sidebar class="hidden md:flex" />

        {{-- Main content area --}}
        <div class="flex-1 flex flex-col overflow-hidden">

            {{-- Top bar — page title, search, view toggle --}}
            <div class="px-4 md:px-8 pt-4 md:pt-6 pb-3 flex flex-wrap items-center gap-3 md:gap-4">
                {{ $topbar ?? '' }}
            </div>

            {{-- Scrollable page content --}}
            <div class="flex-1 overflow-y-auto px-4 md:px-8 pb-24 md:pb-8">
                {{ $slot }}
            </div>

        </div>

    </div>

    {{-- Bottom nav — visible only on mobile --}}
    <x-bottom-nav class="md:hidden" />

    {{-- Note editor modal — available globally, opened via 'open-note-editor' event --}}
    <x-note-editor-modal :all-labels="auth()->user()->labels()->orderBy('name')->get()" />

</body>

</html>
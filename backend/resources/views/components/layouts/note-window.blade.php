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

{{-- Deliberately bare: no sidebar, no bottom nav, and NO x-note-editor-modal.
     This page is opened in its own browser window and must not drag the whole
     app chrome along with it.

     data-note-window is the flag notes.js reads to tell a popup apart from the
     grid page — it makes this window skip the grid's card-click delegation and
     its "reload when a note changed elsewhere" listener, so a popup can never
     reload itself out from under whoever is typing in it. --}}

<body data-note-window class="font-sans antialiased text-gray-900 h-dvh overflow-hidden">

    {{ $slot }}

</body>

</html>

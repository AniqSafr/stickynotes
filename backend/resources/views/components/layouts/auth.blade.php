<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'StickyNotes' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased">

    <div class="min-h-screen relative overflow-hidden flex items-center justify-center
                bg-gradient-to-br from-amber-50 via-stone-100 to-sky-50">

        {{-- Decorative blurred sticky note shapes — purely visual, matches mockup --}}
        <div class="absolute top-24 left-1/3 w-24 h-24 bg-note-yellow rounded-2xl
                    rotate-[-8deg] blur-[1px] opacity-90"></div>

        <div class="absolute top-40 right-1/3 w-16 h-28 bg-note-green rounded-2xl
                    rotate-[4deg] blur-[1px] opacity-90"></div>

        <div class="absolute bottom-24 right-1/3 w-20 h-24 bg-note-pink rounded-2xl
                    rotate-[-4deg] blur-[1px] opacity-90"></div>

        {{-- Centered card — page content goes here --}}
        <div class="relative z-10 w-full max-w-md mx-4">
            {{ $slot }}
        </div>

    </div>

</body>
</html>
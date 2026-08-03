<x-layouts.auth title="StickyNotes — Login">

    <div class="bg-white rounded-2xl shadow-xl p-8">

        {{-- Logo --}}
        <div class="flex items-center gap-3 mb-6">
            <div class="w-10 h-10 bg-note-yellow rounded-xl flex items-center justify-center">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-gray-800" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </div>
            <span class="font-script text-2xl text-gray-900">StickyNotes</span>
        </div>

        {{-- Heading --}}
        <h1 class="text-2xl font-bold text-gray-900 mb-2">Welcome back</h1>
        <p class="text-sm text-gray-500 mb-6">
            Your notes, sorted and safe. Sign in to pick up where you left off.
        </p>

        {{-- Error message --}}
        @if (session('error'))
            <p class="text-sm text-red-500 mb-4">{{ session('error') }}</p>
        @endif

        {{-- OAuth buttons. $providers comes from the login route and lists only
             providers with credentials configured, so a provider that would dead-end
             on its own error page is never offered. --}}
        @if (in_array('google', $providers))
        <a href="{{ route('auth.redirect', 'google') }}"
           class="flex items-center justify-center gap-3 w-full border border-gray-300
                  rounded-lg py-3 mb-3 font-medium text-gray-800 hover:bg-gray-50 transition">
            <svg class="w-5 h-5" viewBox="0 0 24 24">
                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
            </svg>
            Continue with Google
        </a>
        @endif

        @if (in_array('github', $providers))
        <a href="{{ route('auth.redirect', 'github') }}"
           class="flex items-center justify-center gap-3 w-full bg-gray-900
                  rounded-lg py-3 mb-4 font-medium text-white hover:bg-gray-800 transition">
            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                <path d="M12 0C5.37 0 0 5.37 0 12c0 5.3 3.44 9.8 8.21 11.39.6.11.82-.26.82-.58 0-.29-.01-1.04-.02-2.04-3.34.73-4.04-1.61-4.04-1.61-.55-1.39-1.34-1.76-1.34-1.76-1.09-.75.08-.73.08-.73 1.21.08 1.84 1.24 1.84 1.24 1.07 1.84 2.81 1.31 3.5 1 .11-.78.42-1.31.76-1.61-2.67-.3-5.47-1.33-5.47-5.93 0-1.31.47-2.38 1.24-3.22-.12-.3-.54-1.52.12-3.18 0 0 1.01-.32 3.3 1.23a11.5 11.5 0 016 0c2.29-1.55 3.3-1.23 3.3-1.23.66 1.66.24 2.88.12 3.18.77.84 1.24 1.91 1.24 3.22 0 4.61-2.8 5.63-5.48 5.92.43.37.81 1.1.81 2.22 0 1.6-.02 2.89-.02 3.29 0 .32.22.7.83.58C20.56 21.8 24 17.3 24 12c0-6.63-5.37-12-12-12z"/>
            </svg>
            Continue with GitHub
        </a>
        @endif

        @if (empty($providers))
            <p class="text-sm text-red-500 mb-4">
                No sign-in method is configured. Set the OAuth credentials in .env.
            </p>
        @endif

        {{-- Footer --}}
        <p class="text-xs text-center text-gray-400">
            By continuing you agree to the Terms & Privacy Policy.
        </p>

    </div>

</x-layouts.auth>
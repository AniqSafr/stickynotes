@props(['active' => 'grid'])

<div class="flex items-center bg-gray-100 rounded-lg p-1 shrink-0">
    <button type="button"
            class="p-1.5 rounded-md transition
                   {{ $active === 'grid' ? 'bg-white shadow-sm text-accent-500' : 'text-gray-400' }}">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <rect x="3" y="3" width="7" height="7" rx="1" />
            <rect x="14" y="3" width="7" height="7" rx="1" />
            <rect x="3" y="14" width="7" height="7" rx="1" />
            <rect x="14" y="14" width="7" height="7" rx="1" />
        </svg>
    </button>
    <button type="button"
            class="p-1.5 rounded-md transition
                   {{ $active === 'list' ? 'bg-white shadow-sm text-accent-500' : 'text-gray-400' }}">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
        </svg>
    </button>
</div>
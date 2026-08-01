<?php

namespace App\View\Composers;

use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;

class SidebarComposer
{
    /**
     * Bind data to the sidebar view every time it's rendered.
     * This runs automatically — no need to pass this data manually
     * from every controller.
     */
    public function compose(View $view): void
    {
        $user = Auth::user();

        if (!$user) {
            return;
        }

        $allNotesCount = $user->notes()->active()->count();
        $pinnedCount   = $user->notes()->active()->pinned()->count();
        $archiveCount  = $user->notes()->archived()->count();

        $labels = $user->labels()
            ->withCount(['notes' => fn($q) => $q->where('is_archived', false)])
            ->orderBy('name')
            ->get();

        $view->with([
            'allNotesCount' => $allNotesCount,
            'pinnedCount'   => $pinnedCount,
            'archiveCount'  => $archiveCount,
            'sidebarLabels' => $labels,
        ]);
    }
}
<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLabelRequest;
use App\Models\Label;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LabelController extends Controller
{
    /**
     * List all labels for the logged-in user.
     * Route: GET /labels
     *
     * Also returns note count per label — useful for sidebar display.
     */
    public function index(): View
    {
        $labels = Auth::user()
            ->labels()
            ->withCount('notes')   // adds notes_count attribute to each label
            ->orderBy('name')
            ->get();

        return view('labels.index', compact('labels'));
    }

    /**
     * Store a new label.
     * Route: POST /labels
     */
    public function store(StoreLabelRequest $request): RedirectResponse
    {
        Auth::user()->labels()->create($request->validated());

        return back()->with('success', 'Label created.');
    }

    /**
     * Delete a label permanently.
     * Notes that had this label are NOT deleted — just untagged.
     * Route: DELETE /labels/{label}
     */
    public function destroy(Label $label): RedirectResponse
    {
        $this->authorize('delete', $label);

        // If currently viewing this label's filtered notes, redirect to
        // "All Notes" instead of back to a filter for a label that no longer exists
        $wasFilteringByThisLabel = $this->previousUrlFiltersByLabel($label);

        $label->delete();

        if ($wasFilteringByThisLabel) {
            return redirect()->route('notes.index')
                ->with('success', 'Label deleted.');
        }

        return back()->with('success', 'Label deleted.');
    }

    /**
     * Private helper — was the page the user came from filtered by this label?
     *
     * Reads the `label` query parameter out of the previous URL instead of
     * string-matching the whole URL, so it still holds when a search keyword,
     * pinned or color filter is also present.
     */
    private function previousUrlFiltersByLabel(Label $label): bool
    {
        parse_str((string) parse_url(url()->previous(), PHP_URL_QUERY), $query);

        return isset($query['label']) && (int) $query['label'] === $label->id;
    }
}

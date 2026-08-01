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
        $this->authorizeLabel($label);

        // If currently viewing this label's filtered notes, redirect to
        // "All Notes" instead of back to a filter for a label that no longer exists
        $wasViewingThisLabel = request('label') == $label->id
            || url()->previous() === route('notes.index', ['label' => $label->id]);

        $label->delete();

        if ($wasViewingThisLabel) {
            return redirect()->route('notes.index')
                ->with('success', 'Label deleted.');
        }

        return back()->with('success', 'Label deleted.');
    }

    /**
     * Private helper — ensure label belongs to logged-in user.
     * Prevents one user from deleting another user's labels.
     */
    private function authorizeLabel(Label $label): void
    {
        if ($label->user_id !== Auth::id()) {
            abort(403, 'Unauthorized.');
        }
    }
}
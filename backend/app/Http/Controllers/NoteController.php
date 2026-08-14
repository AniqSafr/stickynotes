<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreNoteRequest;
use App\Http\Requests\UpdateNoteRequest;
use App\Models\Note;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NoteController extends Controller
{
    /**
     * Display all active notes for the logged-in user.
     * Route: GET /notes
     *
     * Pinned notes are separated and shown first.
     * Supports optional search and label filtering.
     */
    public function index(): View
    {
        $user = Auth::user();
        $query = $user->notes()->active()->with('labels');

        // Search filter
        $keyword = request('search');
        if (! empty(trim((string) $keyword))) {
            $query->search($keyword);
        }

        // Label filter
        $activeLabel = null;
        if ($labelId = request()->query('label')) {
            $activeLabel = $user->labels()->find($labelId);
            $query->whereHas('labels', fn ($q) => $q->where('labels.id', $labelId));
        }

        // Pinned-only filter (from sidebar "Pinned" nav link)
        $pinnedOnly = request()->boolean('pinned');
        if ($pinnedOnly) {
            $query->pinned();
        }

        // Color filter
        if ($color = request('color')) {
            $query->where('color', $color);
        }

        // Separate pinned and unpinned for grid sections.
        // Ordered by updated_at, NOT created_at (Laravel's ->latest() default):
        // the grid means "most recently changed first", so editing an old note
        // brings it back to the top. See the composite index added in
        // add_updated_at_index_to_notes_table.
        //
        // id breaks ties: Laravel stores timestamps at SECOND precision, so two
        // notes touched in the same second would otherwise come back in whatever
        // order the database felt like — visibly reshuffling between reloads.
        $pinnedNotes = (clone $query)->pinned()->latest('updated_at')->latest('id')->get();
        $unpinnedNotes = $pinnedOnly
            ? collect()  // if viewing "Pinned" page, don't show a separate "Others" section
            : (clone $query)->where('is_pinned', false)->latest('updated_at')->latest('id')->get();

        // Labels for sidebar
        $labels = $user->labels()->orderBy('name')->get();

        // Dynamic page title
        $pageTitle = match (true) {
            $activeLabel !== null => $activeLabel->name,
            $pinnedOnly => 'Pinned',
            default => 'All Notes',
        };

        return view('notes.index', compact(
            'pinnedNotes',
            'unpinnedNotes',
            'labels',
            'keyword',
            'pageTitle'
        ));
    }

    /**
     * Store a new note.
     * Route: POST /notes
     */
    public function store(StoreNoteRequest $request)
    {
        $note = Auth::user()->notes()->create($request->validated());

        if ($request->has('label_ids')) {
            $note->labels()->sync($request->label_ids);
        }

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'note_id' => $note->id]);
        }

        return redirect()->route('notes.index')->with('success', 'Note created.');
    }

    /**
     * Update an existing note.
     * Route: PATCH /notes/{note}
     */
    public function update(UpdateNoteRequest $request, Note $note)
    {
        $this->authorize('update', $note);

        $note->update($request->validated());

        // sync()/detach() write the note_labels pivot and never touch
        // notes.updated_at, so a label-only edit would not move the note to the
        // top of the grid. Touch explicitly when the pivot actually changed —
        // sync() reports what it did, detach() returns the number of rows removed.
        if ($request->has('label_ids')) {
            $changes = $note->labels()->sync($request->label_ids);
            $pivotChanged = collect($changes)->flatten()->isNotEmpty();
        } else {
            $pivotChanged = $note->labels()->detach() > 0;
        }

        // Guarded on wasChanged() so we never write twice: update() already
        // bumped the timestamp if any attribute was dirty.
        if ($pivotChanged && ! $note->wasChanged()) {
            $note->touch();
        }

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'note_id' => $note->id]);
        }

        return redirect()->route('notes.index')->with('success', 'Note updated.');
    }

    /**
     * Toggle pin/unpin a note.
     * Route: PATCH /notes/{note}/pin
     */
    public function pin(Note $note): RedirectResponse
    {
        $this->authorize('update', $note);

        $note->update([
            'is_pinned' => ! $note->is_pinned,
        ]);

        return back()->with(
            'success',
            $note->is_pinned ? 'Note pinned.' : 'Note unpinned.'
        );
    }

    /**
     * Archive a note (soft delete).
     * Route: PATCH /notes/{note}/archive
     */
    public function archive(Note $note): RedirectResponse
    {
        $this->authorize('update', $note);

        $note->update([
            'is_archived' => true,
            'is_pinned' => false,  // unpin when archiving
        ]);

        return back()->with('success', 'Note archived.');
    }

    /**
     * Restore a note from archive.
     * Route: PATCH /notes/{note}/restore
     */
    public function restore(Note $note): RedirectResponse
    {
        $this->authorize('update', $note);

        $note->update(['is_archived' => false]);

        return redirect()->route('notes.index')
            ->with('success', 'Note restored.');
    }

    /**
     * Permanently delete a note.
     * Only allowed on archived notes.
     * Route: DELETE /notes/{note}
     */
    public function destroy(Note $note): RedirectResponse
    {
        $this->authorize('delete', $note);

        // Extra safety — only allow deleting archived notes
        if (! $note->is_archived) {
            return back()->with('error', 'Only archived notes can be permanently deleted.');
        }

        $note->delete();

        return redirect()->route('notes.archive')
            ->with('success', 'Note permanently deleted.');
    }

    /**
     * Show archived notes.
     * Route: GET /notes/archive
     */
    public function archiveIndex(): View
    {
        $notes = Auth::user()
            ->notes()
            ->archived()
            ->with('labels')
            ->latest('updated_at')   // most recently changed first, same as the grid
            ->latest('id')           // deterministic tiebreak, see index() above
            ->get();

        return view('notes.archive', compact('notes'));
    }

    /**
     * Render one note as a standalone page, meant to be opened in its own
     * browser window (double-click a note card). Resizable, movable, and
     * independent of the grid — the multi-window workflow this app exists
     * to replace relied on.
     * Route: GET /notes/{note}/window
     *
     * Authorized in its own right: the page prints the note's title, so a
     * foreign note must 403 here rather than relying on the /json fetch that
     * the page makes afterwards.
     *
     * Deliberately passes no note payload — the view calls the same
     * openEditor() path the modal uses, which fetches show() below. One code
     * path, one payload shape, nothing to keep in sync.
     */
    public function window(Note $note): View
    {
        $this->authorize('view', $note);

        return view('notes.window', [
            'note' => $note,
            'allLabels' => Auth::user()->labels()->orderBy('name')->get(),
        ]);
    }

    /**
     * Return a single note as JSON — used by the editor modal
     * to populate its fields when editing an existing note.
     * Route: GET /notes/{note}/json
     */
    public function show(Note $note)
    {
        $this->authorize('view', $note);

        return response()->json([
            'id' => $note->id,
            'title' => $note->title,
            'content' => $note->content,
            'color' => $note->color,
            'is_pinned' => $note->is_pinned,
            'is_archived' => $note->is_archived,
            'label_ids' => $note->labels->pluck('id'),
        ]);
    }
}

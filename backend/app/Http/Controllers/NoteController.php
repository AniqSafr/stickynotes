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
        if (!empty(trim((string) $keyword))) {
            $query->search($keyword);
        }

        // Label filter
        $activeLabel = null;
        if ($labelId = request('label')) {
            $activeLabel = $user->labels()->find($labelId);
            $query->whereHas('labels', fn($q) => $q->where('labels.id', $labelId));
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

        // Separate pinned and unpinned for grid sections
        $pinnedNotes = (clone $query)->pinned()->latest()->get();
        $unpinnedNotes = $pinnedOnly
            ? collect()  // if viewing "Pinned" page, don't show a separate "Others" section
            : (clone $query)->where('is_pinned', false)->latest()->get();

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
        $this->authorizeNote($note);

        $note->update($request->validated());

        if ($request->has('label_ids')) {
            $note->labels()->sync($request->label_ids);
        } else {
            $note->labels()->detach();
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
        $this->authorizeNote($note);

        $note->update([
            'is_pinned' => !$note->is_pinned,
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
        $this->authorizeNote($note);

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
        $this->authorizeNote($note);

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
        $this->authorizeNote($note);

        // Extra safety — only allow deleting archived notes
        if (!$note->is_archived) {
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
            ->latest()
            ->get();

        return view('notes.archive', compact('notes'));
    }

    /**
     * Private helper — ensure note belongs to logged-in user.
     * Prevents one user from editing another user's notes.
     * Throws 403 Forbidden if note doesn't belong to user.
     */
    private function authorizeNote(Note $note): void
    {
        if ($note->user_id !== Auth::id()) {
            abort(403, 'Unauthorized.');
        }
    }

    /**
     * Return a single note as JSON — used by the editor modal
     * to populate its fields when editing an existing note.
     * Route: GET /notes/{note}/json
     */
    public function show(Note $note)
    {
        $this->authorizeNote($note);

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
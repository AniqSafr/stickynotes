import { initTiptapEditor, getEditorJSON } from './editor';

/**
 * Note card interactions + the autosaving editor, shared by the modal on the
 * grid page and the standalone single-note window.
 */

const SAVE_DEBOUNCE = 900;   // ms of quiet typing before a save fires
const CLICK_DELAY = 220;     // ms to wait for a second click before opening the modal

const STATUS_TEXT = {
    idle: '',
    saving: 'Saving…',
    saved: 'Saved',
    error: "Couldn't save",
    expired: 'Session expired',
    unreadable: "Couldn't load note — not saving",
};

const NOTE_COLORS = {
    yellow: '#FFF9C4',
    green:  '#CCFF90',
    pink:   '#F48FB1',
    blue:   '#81D4FA',
    purple: '#CE93D8',
    white:  '#FFFFFF',
    grey:   '#CFD8DC',
};

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

/** True inside a standalone note window (see layouts/note-window.blade.php). */
const isNoteWindow = () => document.body?.dataset.noteWindow !== undefined;

/*
|--------------------------------------------------------------------------
| Cross-window bus
|--------------------------------------------------------------------------
| Saves mark the grid STALE; they never reload it. Reloading on every save
| would refresh the grid roughly once a second while you type in a popup —
| the opposite of "re-sort once editing is finished". Only the end of an
| editing session (window closed, modal closed) actually reloads.
|
| BroadcastChannel does not deliver a message back to the context that sent
| it, so a window never reacts to its own saves.
*/
const bus = 'BroadcastChannel' in window ? new BroadcastChannel('stickynotes') : null;

let needsRefresh = false;   // a note changed somewhere; grid is out of date
let editorOpen = false;     // the grid's own modal is open — do not reload under it

function markStale() {
    needsRefresh = true;
}

function refreshIfIdle() {
    // Never yank the page out from under an open editor: that would discard
    // whatever the user is still looking at.
    if (needsRefresh && !editorOpen) window.location.reload();
}

if (bus && !isNoteWindow()) {
    bus.addEventListener('message', ({ data }) => {
        if (data?.type === 'note-changed') markStale();           // stale only — NO reload
        if (data?.type === 'note-window-closed') refreshIfIdle(); // editing finished → re-sort
    });

    // Self-healing: a popup killed without firing pagehide never sends
    // note-window-closed, so the grid would sit stale forever. Coming back to
    // the grid is a natural moment to catch up.
    window.addEventListener('focus', refreshIfIdle);
}

/*
|--------------------------------------------------------------------------
| Note card: single click opens the modal, double click opens a window
|--------------------------------------------------------------------------
*/

// Controls inside a card must never fall through to "open the note".
// Centralised so no future child element has to remember stopPropagation() —
// x-archived-note-card already wraps Restore/Delete in <form><button>.
const INTERACTIVE = 'button, a, input, label, select, textarea, [data-card-action]';

function cardFrom(event) {
    if (event.target.closest(INTERACTIVE)) return null;
    return event.target.closest('[data-note-card]');
}

/**
 * Request a resizable popup window for one note.
 *
 * Window features are a HINT — the browser decides whether to honour them and
 * may open a tab instead (it always will on mobile). Naming the window
 * `note-${id}` means double-clicking the same note twice focuses the window
 * that is already open rather than spawning a duplicate.
 */
function openNoteWindow(noteId) {
    const win = window.open(
        `/notes/${noteId}/window`,
        `note-${noteId}`,
        'popup=yes,width=420,height=520,resizable=yes,scrollbars=yes'
    );

    if (win) win.focus();
    else window.location.href = `/notes/${noteId}/window`;   // popup blocked → same tab
}

if (!isNoteWindow()) {
    let clickTimer = null;

    document.addEventListener('click', (event) => {
        const card = cardFrom(event);
        if (!card) return;

        clearTimeout(clickTimer);
        const noteId = Number(card.dataset.noteId);
        clickTimer = setTimeout(() => {
            window.dispatchEvent(new CustomEvent('open-note-editor', { detail: { noteId } }));
        }, CLICK_DELAY);
    });

    document.addEventListener('dblclick', (event) => {
        const card = cardFrom(event);
        if (!card) return;

        clearTimeout(clickTimer);   // cancel the modal the first click queued
        openNoteWindow(Number(card.dataset.noteId));
    });
}

/*
|--------------------------------------------------------------------------
| The editor
|--------------------------------------------------------------------------
*/

/**
 * Alpine component powering the note editor. Registered globally so Blade's
 * x-data="noteEditor({ mode: 'modal' })" can find it.
 *
 * mode 'modal'      — the overlay on the grid page, opened by the
 *                     'open-note-editor' event.
 * mode 'standalone' — one note filling its own browser window; opened
 *                     immediately by x-init and closed by the window chrome.
 *
 * There is no Save button. Edits save themselves after a short pause, on
 * close, and as a last chance when the page goes away.
 */
window.noteEditor = function ({ mode = 'modal' } = {}) {
    return {
        standalone: mode === 'standalone',

        open: false,
        noteId: null,
        title: '',
        selectedColor: 'yellow',
        selectedLabels: [],
        isPinned: false,
        colors: NOTE_COLORS,

        // --- autosave state ---
        saveStatus: 'idle',
        statusMessage: '',
        armed: false,        // false until the note is loaded AND a baseline captured
        lastSaved: null,     // serialized payload as last persisted
        inFlight: false,
        pendingSave: false,
        saveTimer: null,
        statusTimer: null,

        init() {
            // Reassignment (not mutation) in toggleLabel keeps this watcher reliable.
            ['title', 'selectedColor', 'selectedLabels', 'isPinned'].forEach((prop) => {
                this.$watch(prop, () => this.scheduleSave());
            });

            // Last-chance saves. These are NOT equivalent to `await flushSave()` —
            // see flushOnUnload() for what that costs.
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'hidden') this.flushOnUnload();
            });

            window.addEventListener('pagehide', () => {
                this.flushOnUnload();
                // pagehide means this page is really going away (close/navigate),
                // unlike visibilitychange, which also fires on a mere minimise.
                // Only now is the editing session over, so only now may the grid
                // reload and re-sort.
                if (this.standalone) {
                    bus?.postMessage({ type: 'note-window-closed', noteId: this.noteId });
                }
            });
        },

        /**
         * Called when 'open-note-editor' fires, or from x-init in a note window.
         * If noteId is given, fetch the note; otherwise start a blank one.
         */
        async openEditor(noteId = null) {
            this.disarm();
            this.resetForm();

            if (!this.standalone) editorOpen = true;

            if (noteId) {
                this.noteId = noteId;

                try {
                    const res = await fetch(`/notes/${noteId}/json`, {
                        headers: { Accept: 'application/json' },
                    });
                    if (!res.ok) throw new Error(`HTTP ${res.status}`);
                    const data = await res.json();

                    this.title = data.title ?? '';
                    this.selectedColor = data.color ?? 'yellow';
                    this.selectedLabels = data.label_ids ?? [];
                    this.isPinned = data.is_pinned ?? false;

                    this.open = true;
                    // Wait for the DOM to render before mounting Tiptap
                    this.$nextTick(() => this.mountEditor(data.content));
                } catch {
                    // Release the refresh lock: the editor never became visible,
                    // so leaving editorOpen set would block the grid from ever
                    // reloading again.
                    if (!this.standalone) editorOpen = false;
                    this.setStatus('error');
                }
            } else {
                this.open = true;
                this.$nextTick(() => this.mountEditor(''));
            }
        },

        /**
         * ORDER HERE IS LOAD-BEARING.
         *
         * The baseline snapshot must be captured from the fully mounted editor
         * BEFORE arming, otherwise the first keystroke compares against nothing
         * and saves — and since the grid now sorts by updated_at, every note you
         * merely opened would jump to the top. `armed` alone is not enough.
         */
        mountEditor(content) {
            const editor = initTiptapEditor(content, { onUpdate: () => this.scheduleSave() });

            // Tiptap silently swaps JSON it cannot parse for an empty doc. Never
            // arm then: the first autosave would overwrite the real body with nothing.
            if (editor.isEmpty && /"type":"text"/.test(JSON.stringify(content ?? ''))) {
                editor.setEditable(false);
                this.setStatus('unreadable');

                return;
            }

            this.lastSaved = this.snapshot();
            this.armed = true;
        },

        disarm() {
            this.armed = false;
            clearTimeout(this.saveTimer);
        },

        async closeEditor() {
            await this.flushSave();   // flush BEFORE disarming — saveNote() checks `armed`
            this.disarm();
            this.open = false;

            if (!this.standalone) {
                editorOpen = false;
                refreshIfIdle();   // editing finished → re-sort now, once
            }
        },

        resetForm() {
            this.noteId = null;
            this.title = '';
            this.selectedColor = 'yellow';
            this.selectedLabels = [];
            this.isPinned = false;
            this.lastSaved = null;
            this.pendingSave = false;
            this.setStatus('idle');
        },

        toggleLabel(labelId) {
            // Reassign rather than push/splice: $watch fires reliably on
            // reassignment, which is what schedules the autosave.
            this.selectedLabels = this.selectedLabels.includes(labelId)
                ? this.selectedLabels.filter((id) => id !== labelId)
                : [...this.selectedLabels, labelId];
        },

        /**
         * Pin is staged locally, not written immediately — the autosave persists
         * it alongside the title/colour/labels. Writing it straight to
         * /notes/{id}/pin would force a reload and throw away unsaved edits.
         */
        togglePin() {
            this.isPinned = !this.isPinned;
        },

        // --- saving ------------------------------------------------------

        /**
         * The single source of truth for what a save sends. Because the SAME
         * function produces both the baseline and every later comparison,
         * normalisation differences (label order, null vs '', boolean coercion,
         * Tiptap's JSON shaping) cannot produce a phantom diff and a pointless
         * updated_at bump.
         */
        payload() {
            return {
                title: this.title ?? '',
                content: getEditorJSON(),
                color: this.selectedColor,
                is_pinned: !!this.isPinned,
                label_ids: [...this.selectedLabels].sort((a, b) => a - b),
            };
        },

        snapshot() {
            return JSON.stringify(this.payload());
        },

        /** A new note with neither title nor body should never be created. */
        isBlank() {
            const noTitle = !(this.title ?? '').trim();
            const noBody = window.tiptapEditor ? window.tiptapEditor.isEmpty : true;

            return noTitle && noBody;
        },

        setStatus(status) {
            this.saveStatus = status;
            this.statusMessage = STATUS_TEXT[status] ?? '';

            clearTimeout(this.statusTimer);
            if (status === 'saved') {
                this.statusTimer = setTimeout(() => {
                    if (this.saveStatus === 'saved') this.setStatus('idle');
                }, 2000);
            }
        },

        scheduleSave(delay = SAVE_DEBOUNCE) {
            if (!this.armed) return;

            clearTimeout(this.saveTimer);
            this.saveTimer = setTimeout(() => this.saveNote(), delay);
        },

        /** Awaitable save — used by close, archive and the Retry button. */
        async flushSave() {
            clearTimeout(this.saveTimer);

            return this.saveNote();
        },

        /**
         * Last-chance save as the page goes away. NOT interchangeable with
         * flushSave(): nothing can await an asynchronous operation during
         * pagehide, so `keepalive` hands the request to the browser to finish
         * on its own. (sendBeacon cannot issue PATCH, hence fetch+keepalive.)
         *
         * KNOWN LIFECYCLE LIMITATION, deliberately not designed around yet:
         *
         *     PATCH A  ── an autosave already in flight
         *     user types more
         *     window closes
         *     PATCH B  ── this keepalive flush, carrying the newest text
         *
         * If A reaches the server after B, the older payload overwrites the
         * newer one. The window is sub-second and both requests normally travel
         * the same connection in order. Closing it properly needs a revision
         * column on `notes` plus a conflict check in NoteController::update(),
         * i.e. a schema change — out of scope here.
         *
         * No dedupe flag is needed between the visibilitychange and pagehide
         * callers: saveNote() no-ops when the snapshot is unchanged.
         */
        flushOnUnload() {
            clearTimeout(this.saveTimer);
            this.saveNote({ keepalive: true });   // fire and forget, on purpose
        },

        async saveNote({ keepalive = false } = {}) {
            if (!this.armed) return false;

            const snapshot = this.snapshot();
            if (snapshot === this.lastSaved) return false;      // nothing actually changed
            if (!this.noteId && this.isBlank()) return false;   // never create an empty note

            // A new note has no id until its first POST returns. Without this
            // guard a second debounce firing mid-flight would POST again and
            // create a DUPLICATE note.
            if (this.inFlight) {
                this.pendingSave = true;

                return false;
            }

            this.inFlight = true;
            this.setStatus('saving');

            const url = this.noteId ? `/notes/${this.noteId}` : '/notes';
            const method = this.noteId ? 'PATCH' : 'POST';

            try {
                const res = await fetch(url, {
                    method,
                    keepalive,
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf(),
                    },
                    // snapshot IS the serialized payload — sending it directly
                    // guarantees what we compare against is what we sent.
                    body: snapshot,
                });

                // Retrying cannot fix a stale CSRF token — the page must reload.
                if (res.status === 419) {
                    this.setStatus('expired');

                    return false;
                }

                if (!res.ok) {
                    this.setStatus('error');

                    return false;
                }

                const data = await res.json().catch(() => ({}));
                // Load-bearing: without note_id every later autosave of a new
                // note would POST again. NoteController::store() returns it for
                // Accept: application/json, pinned by NoteJsonContractTest.
                if (!this.noteId && data.note_id) this.noteId = data.note_id;

                // Baseline is the payload we just sent, not the current one —
                // anything typed mid-request stays dirty and saves next round.
                this.lastSaved = snapshot;
                this.setStatus('saved');

                markStale();
                bus?.postMessage({ type: 'note-changed', noteId: this.noteId });

                return true;
            } catch {
                this.setStatus('error');

                return false;
            } finally {
                this.inFlight = false;
                if (this.pendingSave) {
                    this.pendingSave = false;
                    this.scheduleSave(0);
                }
            }
        },

        /**
         * Archive flushes first, so text typed since opening is no longer lost.
         * Archiving restructures the grid, so it reloads unconditionally.
         */
        async archiveNote() {
            if (!this.noteId) return;

            await this.flushSave();
            this.disarm();

            await fetch(`/notes/${this.noteId}/archive`, {
                method: 'PATCH',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf(),
                },
            });

            markStale();
            bus?.postMessage({ type: 'note-changed', noteId: this.noteId });

            if (this.standalone) {
                bus?.postMessage({ type: 'note-window-closed', noteId: this.noteId });
                window.close();

                return;
            }

            editorOpen = false;
            window.location.reload();
        },

        // No deleteNote() here on purpose. The editor only ever opens active
        // notes, and NoteController::destroy() rejects those. Permanent delete
        // lives on the Archive page (x-archived-note-card).
    };
};

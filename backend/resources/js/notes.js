import { initTiptapEditor, getEditorJSON } from './editor';

/**
 * Alpine.js component powering the note editor modal.
 * Registered globally so Blade's x-data="noteEditor()" can find it.
 */
window.noteEditor = function () {
    return {
        open: false,
        noteId: null,
        title: '',
        selectedColor: 'yellow',
        selectedLabels: [],
        colors: {
            yellow: '#FFF9C4',
            green:  '#CCFF90',
            pink:   '#F48FB1',
            blue:   '#81D4FA',
            purple: '#CE93D8',
            white:  '#FFFFFF',
            grey:   '#CFD8DC',
        },

        /**
         * Called when 'open-note-editor' event fires.
         * If noteId is provided, fetch existing note data.
         * Otherwise, reset to a blank note.
         */
        async openEditor(noteId = null) {
            this.resetForm();

            if (noteId) {
                this.noteId = noteId;
                const res = await fetch(`/notes/${noteId}/json`, {
                    headers: { 'Accept': 'application/json' },
                });
                const data = await res.json();

                this.title = data.title ?? '';
                this.selectedColor = data.color ?? 'yellow';
                this.selectedLabels = data.label_ids ?? [];

                this.open = true;
                // Wait for modal DOM to render before mounting Tiptap
                this.$nextTick(() => initTiptapEditor(data.content));
            } else {
                this.open = true;
                this.$nextTick(() => initTiptapEditor(''));
            }
        },

        closeEditor() {
            this.open = false;
        },

        resetForm() {
            this.noteId = null;
            this.title = '';
            this.selectedColor = 'yellow';
            this.selectedLabels = [];
        },

        toggleLabel(labelId) {
            if (this.selectedLabels.includes(labelId)) {
                this.selectedLabels = this.selectedLabels.filter(id => id !== labelId);
            } else {
                this.selectedLabels.push(labelId);
            }
        },

        /**
         * Save the note — creates a new one or updates existing,
         * depending on whether noteId is set.
         */
        async saveNote() {
            const payload = {
                title: this.title,
                content: getEditorJSON(),
                color: this.selectedColor,
                label_ids: this.selectedLabels,
            };

            const url = this.noteId ? `/notes/${this.noteId}` : '/notes';
            const method = this.noteId ? 'PATCH' : 'POST';

            const res = await fetch(url, {
                method,
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify(payload),
            });

            if (res.ok) {
                this.closeEditor();
                window.location.reload();
            } else {
                alert('Failed to save note. Please try again.');
            }
        },

        async archiveNote() {
            if (!this.noteId) return;

            await fetch(`/notes/${this.noteId}/archive`, {
                method: 'PATCH',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
            });

            this.closeEditor();
            window.location.reload();
        },

        async deleteNote() {
            if (!this.noteId) return;
            if (!confirm('Permanently delete this note? This cannot be undone.')) return;

            await fetch(`/notes/${this.noteId}`, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
            });

            this.closeEditor();
            window.location.reload();
        },
    };
};
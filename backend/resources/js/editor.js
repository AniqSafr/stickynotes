import { Editor } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import TaskList from '@tiptap/extension-task-list';
import TaskItem from '@tiptap/extension-task-item';

/**
 * Initialize a fresh Tiptap editor instance inside #tiptap-editor.
 * Called every time the modal opens — we destroy any previous
 * instance first to avoid memory leaks or duplicate editors.
 */
export function initTiptapEditor(initialContent = null) {
    // Destroy previous instance if one exists
    if (window.tiptapEditor) {
        window.tiptapEditor.destroy();
    }

    window.tiptapEditor = new Editor({
        element: document.querySelector('#tiptap-editor'),
        extensions: [
            StarterKit.configure({
                heading: false,   // we don't need headings — keep it simple like sticky notes
            }),
            TaskList,
            TaskItem.configure({
                nested: false,
            }),
        ],
        content: initialContent ?? '',
        editorProps: {
            attributes: {
                class: 'focus:outline-none min-h-[100px]',
            },
        },
    });

    return window.tiptapEditor;
}

/**
 * Get the current editor content as Tiptap JSON —
 * this is what we send to Laravel to save.
 */
export function getEditorJSON() {
    return window.tiptapEditor?.getJSON() ?? null;
}
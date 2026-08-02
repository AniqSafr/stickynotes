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

                // Tailwind's Preflight strips list-style/margin/padding from ul+ol,
                // so markers have to be put back explicitly. These classes mirror
                // note-content-preview.blade.php so the editor and the saved note
                // card render identically.
                bulletList:  { HTMLAttributes: { class: 'list-disc pl-5 space-y-0.5' } },
                orderedList: { HTMLAttributes: { class: 'list-decimal pl-5 space-y-0.5' } },
            }),
            TaskList.configure({
                HTMLAttributes: { class: 'list-none space-y-1' },
            }),
            TaskItem.configure({
                nested: false,
                // TaskItem renders <li><label><input></label><div>content</div></li>.
                // flex keeps the checkbox on the same line as its text; the child
                // selectors are needed because HTMLAttributes only reaches the <li>.
                HTMLAttributes: { class: 'flex items-start gap-2 [&>label]:shrink-0 [&>div]:flex-1' },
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
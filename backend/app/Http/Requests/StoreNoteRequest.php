<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        // User must be logged in — middleware already handles this
        // but good practice to be explicit here too
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'title'     => ['nullable', 'string', 'max:255'],
            'content'   => ['nullable', 'array'],   // Tiptap JSON
            'color'     => ['required', 'string', 'in:yellow,green,pink,blue,purple,white,grey'],
            'is_pinned' => ['boolean'],
            'label_ids' => ['nullable', 'array'],
            'label_ids.*' => ['integer', 'exists:labels,id'],
        ];
    }
}
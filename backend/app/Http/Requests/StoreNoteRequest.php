<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'title' => ['nullable', 'string', 'max:255'],
            'content' => ['nullable', 'array'],   // Tiptap JSON
            'color' => ['required', 'string', 'in:yellow,green,pink,blue,purple,white,grey'],
            'is_pinned' => ['boolean'],
            'label_ids' => ['nullable', 'array'],
            // Scoped to the owner — see the matching note in UpdateNoteRequest.
            // A bare `exists:labels,id` lets a crafted request attach another
            // user's label to your note.
            'label_ids.*' => [
                'integer',
                Rule::exists('labels', 'id')->where('user_id', $this->user()->id),
            ],
        ];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'title'       => ['nullable', 'string', 'max:255'],
            'content'     => ['nullable', 'array'],
            'color'       => ['required', 'string', 'in:yellow,green,pink,blue,purple,white,grey'],
            'is_pinned'   => ['boolean'],
            'label_ids'   => ['nullable', 'array'],
            'label_ids.*' => ['integer', 'exists:labels,id'],
        ];
    }
}
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:255'],
            'content' => ['nullable', 'array'],
            'color' => ['required', 'string', 'in:yellow,green,pink,blue,purple,white,grey'],
            'is_pinned' => ['boolean'],
            'label_ids' => ['nullable', 'array'],
            // Scoped to the owner. A bare `exists:labels,id` only asks "does
            // this label exist ANYWHERE", so a crafted request could attach
            // another user's label to your note — leaking their label name and
            // colour onto your card, and inflating the count in their sidebar.
            // authorize() has already rejected guests, so user() is never null.
            'label_ids.*' => [
                'integer',
                Rule::exists('labels', 'id')->where('user_id', $this->user()->id),
            ],
        ];
    }
}

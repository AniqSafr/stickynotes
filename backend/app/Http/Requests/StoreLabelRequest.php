<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreLabelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:50',
                // Prevent duplicate label names for the same user
                \Illuminate\Validation\Rule::unique('labels')
                    ->where('user_id', auth()->id()),
            ],
            'color' => ['nullable', 'string', 'max:20'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'You already have a label with this name.',
        ];
    }
}
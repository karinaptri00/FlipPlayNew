<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => [
                'sometimes', 'required', 'string', 'max:255',
                Rule::unique('media', 'title')->ignore($this->route('media')),
            ],
            'type' => ['sometimes', 'required', 'in:anime,drama,manga,light_novel'],
            'genre' => ['sometimes', 'required', 'string', 'max:100'],
            'synopsis' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'release_year' => ['sometimes', 'nullable', 'integer', 'between:1900,2100'],
            'cover' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}

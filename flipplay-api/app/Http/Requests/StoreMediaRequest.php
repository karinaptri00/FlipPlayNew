<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255', 'unique:media,title'],
            'type' => ['required', 'in:anime,drama,manga,light_novel'],
            'genre' => ['required', 'string', 'max:100'],
            'synopsis' => ['nullable', 'string', 'max:2000'],
            'release_year' => ['nullable', 'integer', 'between:1900,2100'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddToCollectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'media_id' => [
                'required', 'integer', 'exists:media,id',
                Rule::unique('media_user', 'media_id')
                    ->where('user_id', $this->route('user')->id),
            ],
        ];
    }
}

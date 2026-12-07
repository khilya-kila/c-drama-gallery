<?php

namespace App\Http\Requests;

use App\Models\Actor;
use Illuminate\Foundation\Http\FormRequest;

class UpdateActorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_favorite' => $this->boolean('is_favorite'),
            'remove_avatar' => $this->boolean('remove_avatar'),
            'birth_date' => $this->input('birth_date') === '' ? null : $this->input('birth_date'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:160'],
            'chinese_name' => ['nullable', 'string', 'max:160'],
            'avatar' => ['nullable', 'image', 'max:4096'],
            'remove_avatar' => ['boolean'],
            ...Actor::avatarPositionRules(),
            'nationality' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date'],
            'bio' => ['nullable', 'string', 'max:3000'],
            'is_favorite' => ['boolean'],
        ];
    }
}

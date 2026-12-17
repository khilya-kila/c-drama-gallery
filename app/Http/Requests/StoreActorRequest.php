<?php

namespace App\Http\Requests;

use App\Models\Actor;
use Illuminate\Foundation\Http\FormRequest;

class StoreActorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_favorite' => $this->boolean('is_favorite'),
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
            ...Actor::avatarPositionRules(),
            'gallery_photos' => ['nullable', 'array', 'max:12'],
            'gallery_photos.*' => [
                'file',
                'mimes:jpg,jpeg,png,gif,webp,avif,mp4,webm,mov,m4v',
                'max:25600',
            ],
            'gallery_links' => ['nullable', 'array', 'max:12'],
            'gallery_links.*' => ['required', 'url:http,https', 'max:1000'],
            'nationality' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date'],
            'bio' => ['nullable', 'string', 'max:3000'],
            'is_favorite' => ['boolean'],
        ];
    }
}

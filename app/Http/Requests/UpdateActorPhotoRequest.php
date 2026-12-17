<?php

namespace App\Http\Requests;

use App\Models\ActorPhoto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateActorPhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $photoUrl = $this->input('photo_url');
        if (is_string($photoUrl)) {
            $trimmed = trim($photoUrl);
            $this->merge([
                'photo_url' => $trimmed === '' ? null : $trimmed,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'photo' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,gif,webp,avif,mp4,webm,mov,m4v',
                'max:25600',
            ],
            'photo_url' => ['nullable', 'url:http,https', 'max:1000'],
            'media_type' => ['nullable', Rule::in(ActorPhoto::MEDIA_TYPES)],
            'caption' => ['nullable', 'string', 'max:160'],
            'layout_size' => ['nullable', Rule::in(ActorPhoto::LAYOUT_SIZES)],
        ];
    }
}

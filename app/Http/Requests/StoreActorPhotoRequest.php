<?php

namespace App\Http\Requests;

use App\Models\ActorPhoto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreActorPhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'photos' => ['required', 'array', 'min:1', 'max:12'],
            'photos.*' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,gif,webp,avif,mp4,webm,mov,m4v',
                'max:25600',
            ],
            'captions' => ['nullable', 'array'],
            'captions.*' => ['nullable', 'string', 'max:160'],
            'layout_sizes' => ['nullable', 'array'],
            'layout_sizes.*' => ['nullable', Rule::in(ActorPhoto::LAYOUT_SIZES)],
        ];
    }
}

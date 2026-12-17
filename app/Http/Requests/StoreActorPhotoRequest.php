<?php

namespace App\Http\Requests;

use App\Models\ActorPhoto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
            'photos' => ['nullable', 'array', 'max:12'],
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
            'links' => ['nullable', 'array', 'max:12'],
            'links.*.url' => ['required', 'url:http,https', 'max:1000'],
            'links.*.media_type' => ['nullable', Rule::in(ActorPhoto::MEDIA_TYPES)],
            'links.*.caption' => ['nullable', 'string', 'max:160'],
            'links.*.layout_size' => ['nullable', Rule::in(ActorPhoto::LAYOUT_SIZES)],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $photos = $this->file('photos', []);
            $links = $this->input('links', []);

            $photoCount = is_array($photos) ? count($photos) : 0;
            $linkCount = is_array($links) ? count($links) : 0;
            $total = $photoCount + $linkCount;

            if ($total === 0) {
                $validator->errors()->add('photos', 'Please select at least one file or add a valid media link.');
            } elseif ($total > 12) {
                $validator->errors()->add('photos', 'You can add up to 12 media items at once.');
            }
        });
    }
}

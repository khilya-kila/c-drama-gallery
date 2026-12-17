<?php

namespace App\Http\Requests;

use App\Models\ActorPhoto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateActorPhotoLayoutRequest extends FormRequest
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
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer'],
            'items.*.layout_size' => ['required', Rule::in(ActorPhoto::LAYOUT_SIZES)],
        ];
    }
}

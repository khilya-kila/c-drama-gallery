<?php

namespace App\Http\Requests;

use App\Models\Ost;
use Illuminate\Foundation\Http\FormRequest;

class UpdateOstRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Ost|null $ost */
        $ost = $this->route('ost');

        return $this->user() !== null && $ost !== null && $ost->user_id === $this->user()->id;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'drama_id' => $this->input('drama_id') === '' ? null : $this->input('drama_id'),
            'external_url' => $this->input('external_url') === '' ? null : $this->input('external_url'),
            'is_favorite' => $this->boolean('is_favorite'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'drama_id' => ['nullable', 'integer', 'exists:dramas,id'],
            'title' => ['required', 'string', 'max:200'],
            'chinese_title' => ['nullable', 'string', 'max:200'],
            'artist' => ['required', 'string', 'max:160'],
            'mood' => ['nullable', 'string', 'max:80'],
            'lyrics_snippet' => ['nullable', 'string', 'max:2000'],
            'external_url' => ['nullable', 'url', 'max:500'],
            'is_favorite' => ['boolean'],
        ];
    }
}

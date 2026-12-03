<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreScrapbookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'drama_id' => $this->input('drama_id') === '' ? null : $this->input('drama_id'),
            'pinned_date' => $this->input('pinned_date') === '' ? null : $this->input('pinned_date'),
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
            'caption' => ['nullable', 'string', 'max:2000'],
            'mood_tag' => ['nullable', 'string', 'max:80'],
            'pinned_date' => ['nullable', 'date'],
            'image' => ['nullable', 'image', 'max:4096'],
        ];
    }
}

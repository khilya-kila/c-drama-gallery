<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'entry_date' => $this->input('entry_date') === '' ? null : $this->input('entry_date'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'drama_id' => [
                'required',
                'integer',
                Rule::exists('library_entries', 'drama_id')->where('user_id', $userId),
            ],
            'headline' => ['required', 'string', 'max:240'],
            'content' => ['required', 'string', 'max:10000'],
            'mood_tag' => ['nullable', 'string', 'max:80'],
            'entry_date' => ['nullable', 'date'],
            'stills' => ['nullable', 'array', 'max:6'],
            'stills.*' => ['image', 'max:4096'],
        ];
    }
}

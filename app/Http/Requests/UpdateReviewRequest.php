<?php

namespace App\Http\Requests;

use App\Models\Review;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Review|null $review */
        $review = $this->route('review');

        return $this->user() !== null && $review !== null && $review->user_id === $this->user()->id;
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
            'keep_stills' => ['nullable', 'array'],
            'keep_stills.*' => ['string'],
            'stills' => ['nullable', 'array', 'max:6'],
            'stills.*' => ['image', 'max:4096'],
        ];
    }
}

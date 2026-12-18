<?php

namespace App\Http\Requests;

use App\Models\Review;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
        $stillUrls = $this->input('still_urls', []);
        if (is_array($stillUrls)) {
            $stillUrls = array_map(
                static fn ($url) => is_string($url) ? trim($url) : $url,
                $stillUrls,
            );
        }

        $this->merge([
            'entry_date' => $this->input('entry_date') === '' ? null : $this->input('entry_date'),
            'still_urls' => $stillUrls,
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
            'still_urls' => ['nullable', 'array'],
            'still_urls.*' => ['required', 'url:http,https', 'max:2000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $kept = $this->input('keep_stills', []);
            $uploads = $this->file('stills', []);
            $urls = $this->input('still_urls', []);
            $total = (is_array($kept) ? count($kept) : 0)
                + (is_array($uploads) ? count($uploads) : 0)
                + (is_array($urls) ? count($urls) : 0);

            if ($total > 6) {
                $validator->errors()->add('stills', 'You can attach up to 6 scene stills.');
            }
        });
    }
}

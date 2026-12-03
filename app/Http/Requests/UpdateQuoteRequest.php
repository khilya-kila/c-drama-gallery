<?php

namespace App\Http\Requests;

use App\Models\Quote;
use Illuminate\Foundation\Http\FormRequest;

class UpdateQuoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Quote|null $quote */
        $quote = $this->route('quote');

        return $this->user() !== null && $quote !== null && $quote->user_id === $this->user()->id;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'drama_id' => $this->input('drama_id') === '' ? null : $this->input('drama_id'),
            'episode_number' => $this->input('episode_number') === '' ? null : $this->input('episode_number'),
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
            'english_line' => ['required', 'string', 'max:2000'],
            'chinese_line' => ['nullable', 'string', 'max:2000'],
            'speaker' => ['nullable', 'string', 'max:120'],
            'episode_number' => ['nullable', 'integer', 'min:1', 'max:500'],
            'is_favorite' => ['boolean'],
        ];
    }
}

<?php

namespace App\Http\Requests;

use App\Models\ScrapbookEntry;
use Illuminate\Foundation\Http\FormRequest;

class UpdateScrapbookRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var ScrapbookEntry|null $entry */
        $entry = $this->route('scrapbook');

        return $this->user() !== null && $entry !== null && $entry->user_id === $this->user()->id;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'drama_id' => $this->input('drama_id') === '' ? null : $this->input('drama_id'),
            'pinned_date' => $this->input('pinned_date') === '' ? null : $this->input('pinned_date'),
            'remove_image' => $this->boolean('remove_image'),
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
            'remove_image' => ['boolean'],
        ];
    }
}

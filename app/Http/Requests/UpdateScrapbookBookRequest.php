<?php

namespace App\Http\Requests;

use App\Models\ScrapbookBook;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateScrapbookBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var ScrapbookBook|null $book */
        $book = $this->route('book');

        return $this->user() !== null && $book !== null && $book->user_id === $this->user()->id;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'drama_id' => $this->input('drama_id') === '' ? null : $this->input('drama_id'),
            'cover_theme' => $this->input('cover_theme') ?: 'rose-linen',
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
            'subtitle' => ['nullable', 'string', 'max:300'],
            'cover_theme' => ['required', Rule::in(ScrapbookBook::COVER_THEMES)],
        ];
    }
}

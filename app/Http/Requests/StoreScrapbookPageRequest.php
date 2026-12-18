<?php

namespace App\Http\Requests;

use App\Models\ScrapbookBook;
use App\Models\ScrapbookPage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreScrapbookPageRequest extends FormRequest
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
            'paper_theme' => $this->input('paper_theme') ?: 'cream-paper',
            'items' => $this->input('items') ?? [],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:200'],
            'paper_theme' => ['required', Rule::in(ScrapbookPage::PAPER_THEMES)],
            'items' => ['array', 'max:80'],
        ];
    }
}

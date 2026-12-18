<?php

namespace App\Http\Requests;

use App\Models\ScrapbookPage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateScrapbookPageRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var ScrapbookPage|null $page */
        $page = $this->route('page');

        return $this->user() !== null
            && $page !== null
            && $page->book()->where('user_id', $this->user()->id)->exists();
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
            'items' => ['present', 'array', 'max:80'],
            'items.*.id' => ['required', 'string', 'max:80'],
            'items.*.type' => ['required', Rule::in(ScrapbookPage::ITEM_TYPES)],
            'items.*.x' => ['required', 'numeric', 'min:-200', 'max:1400'],
            'items.*.y' => ['required', 'numeric', 'min:-200', 'max:900'],
            'items.*.width' => ['required', 'numeric', 'min:40', 'max:1100'],
            'items.*.height' => ['required', 'numeric', 'min:40', 'max:800'],
            'items.*.rotation' => ['required', 'numeric', 'min:-45', 'max:45'],
            'items.*.zIndex' => ['required', 'integer', 'min:1', 'max:1000'],
            'items.*.data' => ['required', 'array'],
        ];
    }
}

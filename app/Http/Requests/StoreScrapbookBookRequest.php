<?php

namespace App\Http\Requests;

use App\Models\ScrapbookBook;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreScrapbookBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'drama_id' => $this->input('drama_id') === '' ? null : $this->input('drama_id'),
            'cover_theme' => $this->input('cover_theme') ?: 'rose-linen',
            'auto_populate' => $this->boolean('auto_populate'),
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
            'auto_populate' => ['boolean'],
        ];
    }
}

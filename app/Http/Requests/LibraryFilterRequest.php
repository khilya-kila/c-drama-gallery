<?php

namespace App\Http\Requests;

use App\Models\Drama;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LibraryFilterRequest extends FormRequest
{
    public const SORT_OPTIONS = [
        'recently_added',
        'title_asc',
        'title_desc',
        'year_desc',
        'year_asc',
        'episodes_desc',
        'episodes_asc',
    ];

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $rawQuery = $this->input('q');
        $trimmedQuery = is_string($rawQuery) ? trim(preg_replace('/\s+/', ' ', $rawQuery) ?? '') : null;

        $genres = $this->input('genres');
        if (is_string($genres)) {
            $genres = array_values(array_filter(array_map('trim', explode(',', $genres))));
        } elseif (is_array($genres)) {
            $genres = array_values(array_filter(array_map(fn ($v) => is_string($v) ? trim($v) : '', $genres)));
        } elseif (is_string($this->input('genre')) && trim($this->input('genre')) !== '' && $this->input('genre') !== 'all') {
            $genres = [trim($this->input('genre'))];
        } else {
            $genres = [];
        }

        $year = $this->input('year');
        if ($year === 'all' || $year === '') {
            $year = null;
        }

        $this->merge([
            'q' => $trimmedQuery === '' ? null : $trimmedQuery,
            'status' => $this->input('status') ?: 'all',
            'setting' => $this->input('setting') ?: 'all',
            'genres' => $genres,
            'platform' => $this->input('platform') ?: 'all',
            'year' => $year,
            'favorites' => $this->boolean('favorites'),
            'sort' => $this->input('sort') ?: 'recently_added',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:200'],
            'status' => ['required', 'string', Rule::in(['all', ...Drama::STATUSES])],
            'setting' => ['required', 'string', 'max:80'],
            'genres' => ['nullable', 'array'],
            'genres.*' => ['string', 'max:80'],
            'platform' => ['required', 'string', 'max:100'],
            'year' => ['nullable', 'integer', 'min:1950', 'max:2035'],
            'favorites' => ['boolean'],
            'sort' => ['required', 'string', Rule::in(self::SORT_OPTIONS)],
        ];
    }

    /**
     * @return array{
     *     q: string,
     *     status: string,
     *     setting: string,
     *     genres: list<string>,
     *     platform: string,
     *     year: string,
     *     favorites: bool,
     *     sort: string
     * }
     */
    public function normalizedFilters(): array
    {
        $validated = $this->validated();

        return [
            'q' => (string) ($validated['q'] ?? ''),
            'status' => (string) $validated['status'],
            'setting' => (string) $validated['setting'],
            'genres' => array_values($validated['genres'] ?? []),
            'platform' => (string) $validated['platform'],
            'year' => isset($validated['year']) ? (string) $validated['year'] : 'all',
            'favorites' => (bool) ($validated['favorites'] ?? false),
            'sort' => (string) $validated['sort'],
        ];
    }
}

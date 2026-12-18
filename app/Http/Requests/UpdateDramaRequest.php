<?php

namespace App\Http\Requests;

use App\Models\Drama;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDramaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $posterUrl = $this->input('poster_url');
        $bannerUrl = $this->input('banner_url');

        $this->merge([
            'is_favorite' => $this->boolean('is_favorite'),
            'remove_poster' => $this->boolean('remove_poster'),
            'remove_banner' => $this->boolean('remove_banner'),
            'watched_episodes' => $this->input('watched_episodes') === '' || $this->input('watched_episodes') === null
                ? 0
                : (int) $this->input('watched_episodes'),
            'release_year' => $this->input('release_year') === '' ? null : $this->input('release_year'),
            'total_episodes' => $this->input('total_episodes') === '' ? null : $this->input('total_episodes'),
            'poster_url' => is_string($posterUrl) && trim($posterUrl) !== '' ? trim($posterUrl) : null,
            'banner_url' => is_string($bannerUrl) && trim($bannerUrl) !== '' ? trim($bannerUrl) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'english_title' => ['required', 'string', 'max:200'],
            'original_title' => ['nullable', 'string', 'max:200'],
            'chinese_title' => ['nullable', 'string', 'max:200'],
            'poster' => ['nullable', 'image', 'max:4096'],
            'banner' => ['nullable', 'image', 'max:6144'],
            'poster_url' => ['nullable', 'url:http,https', 'max:2000'],
            'banner_url' => ['nullable', 'url:http,https', 'max:2000'],
            'remove_poster' => ['boolean'],
            'remove_banner' => ['boolean'],
            'synopsis' => ['nullable', 'string', 'max:5000'],
            'release_year' => ['nullable', 'integer', 'min:1950', 'max:2035'],
            'setting' => ['nullable', 'string', 'max:80'],
            'director' => ['nullable', 'string', 'max:160'],
            'platform' => ['nullable', 'string', 'max:100'],
            'total_episodes' => ['nullable', 'integer', 'min:1', 'max:500'],
            'status' => ['required', 'string', Rule::in(Drama::STATUSES)],
            'watched_episodes' => ['nullable', 'integer', 'min:0', 'max:500'],
            'is_favorite' => ['boolean'],
            'personal_notes' => ['nullable', 'string', 'max:2000'],
            'genre_ids' => ['nullable', 'array'],
            'genre_ids.*' => ['integer', 'exists:genres,id'],
            'cast' => ['nullable', 'array'],
            'cast.*.actor_id' => ['required', 'integer', 'exists:actors,id'],
            'cast.*.character_name' => ['nullable', 'string', 'max:160'],
            'cast.*.role_type' => ['nullable', 'string', 'in:lead,supporting,guest'],
        ];
    }
}

<?php

namespace App\Http\Requests;

use App\Models\Ost;
use App\Support\SpotifyUrl;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOstRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Ost|null $ost */
        $ost = $this->route('ost');

        return $this->user() !== null && $ost !== null && $ost->user_id === $this->user()->id;
    }

    protected function prepareForValidation(): void
    {
        $externalUrl = SpotifyUrl::normalize($this->input('external_url'));
        $spotify = SpotifyUrl::parse($externalUrl);
        $entryType = $this->input('entry_type');

        if ($spotify !== null && in_array($spotify['type'], ['playlist', 'album'], true)) {
            $entryType = 'playlist';
        } elseif (! in_array($entryType, ['track', 'playlist'], true)) {
            $entryType = 'track';
        }

        $artist = $this->input('artist');
        $normalizedArtist = is_string($artist) && trim($artist) !== '' ? trim($artist) : null;

        $this->merge([
            'drama_id' => $this->input('drama_id') === '' ? null : $this->input('drama_id'),
            'entry_type' => $entryType,
            'artist' => $normalizedArtist,
            'external_url' => $externalUrl,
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
            'entry_type' => ['required', 'in:track,playlist'],
            'title' => ['required', 'string', 'max:200'],
            'chinese_title' => ['nullable', 'string', 'max:200'],
            'artist' => [
                Rule::requiredIf(fn () => $this->input('entry_type') !== 'playlist'),
                'nullable',
                'string',
                'max:160',
            ],
            'mood' => ['nullable', 'string', 'max:80'],
            'lyrics_snippet' => ['nullable', 'string', 'max:2000'],
            'external_url' => ['nullable', 'url', 'max:500'],
            'is_favorite' => ['boolean'],
        ];
    }
}

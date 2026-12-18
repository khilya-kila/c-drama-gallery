<?php

namespace App\Http\Requests\Settings;

use App\Concerns\HasAvatar;
use App\Concerns\ProfileValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class ProfileUpdateRequest extends FormRequest
{
    use ProfileValidationRules;

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $avatarUrl = $this->input('avatar_url');

        if (is_string($this->input('name'))) {
            $this->merge(['name' => $this->normalizeName($this->input('name'))]);
        }

        if (config('fortify.lowercase_usernames') && is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower($this->input('email'))]);
        }

        if ($this->has('bio')) {
            $bio = is_string($this->input('bio')) ? trim($this->input('bio')) : null;
            $this->merge(['bio' => $bio === '' ? null : $bio]);
        }

        $this->merge([
            'remove_avatar' => $this->boolean('remove_avatar'),
            'avatar_url' => is_string($avatarUrl) && trim($avatarUrl) !== '' ? trim($avatarUrl) : null,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->profileRules($this->user()->id),
            'bio' => $this->bioRules(),
            'avatar' => ['nullable', 'image', 'max:4096'],
            'avatar_url' => ['nullable', 'url:http,https', 'max:2000'],
            'remove_avatar' => ['boolean'],
            ...HasAvatar::avatarPositionRules(),
        ];
    }
}

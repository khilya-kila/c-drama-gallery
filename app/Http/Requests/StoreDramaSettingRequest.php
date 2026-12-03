<?php

namespace App\Http\Requests;

use App\Models\DramaSetting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

class StoreDramaSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name', '')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $name = (string) $this->input('name', '');
            if ($name === '') {
                return;
            }

            $slug = Str::slug($name);
            $exists = DramaSetting::query()
                ->whereRaw('LOWER(name) = ?', [Str::lower($name)])
                ->orWhere('slug', $slug)
                ->exists();

            if ($exists) {
                $validator->errors()->add('name', 'This setting already exists.');
            }
        });
    }
}

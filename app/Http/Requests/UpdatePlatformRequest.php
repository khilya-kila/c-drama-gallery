<?php

namespace App\Http\Requests;

use App\Models\Platform;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

class UpdatePlatformRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:100'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $name = (string) $this->input('name', '');
            if ($name === '') {
                return;
            }

            /** @var Platform|null $platform */
            $platform = $this->route('platform');
            $slug = Str::slug($name);

            $exists = Platform::query()
                ->when($platform, fn ($query) => $query->where('id', '!=', $platform->id))
                ->where(function ($query) use ($name, $slug): void {
                    $query->whereRaw('LOWER(name) = ?', [Str::lower($name)]);
                    if ($slug !== '') {
                        $query->orWhere('slug', $slug);
                    }
                })
                ->exists();

            if ($exists) {
                $validator->errors()->add('name', 'Another platform with this name already exists.');
            }
        });
    }
}

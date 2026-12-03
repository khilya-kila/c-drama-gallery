<?php

namespace App\Http\Requests;

use App\Models\DramaSetting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

class UpdateDramaSettingRequest extends FormRequest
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

            /** @var DramaSetting|null $setting */
            $setting = $this->route('dramaSetting');
            $slug = Str::slug($name);

            $exists = DramaSetting::query()
                ->when($setting, fn ($query) => $query->where('id', '!=', $setting->id))
                ->where(function ($query) use ($name, $slug): void {
                    $query->whereRaw('LOWER(name) = ?', [Str::lower($name)])
                        ->orWhere('slug', $slug);
                })
                ->exists();

            if ($exists) {
                $validator->errors()->add('name', 'Another setting with this name already exists.');
            }
        });
    }
}

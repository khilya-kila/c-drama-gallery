<?php

namespace App\Http\Requests;

use App\Models\Genre;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

class UpdateGenreRequest extends FormRequest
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

            /** @var Genre|null $genre */
            $genre = $this->route('genre');
            $slug = Str::slug($name);

            $exists = Genre::query()
                ->when($genre, fn ($query) => $query->where('id', '!=', $genre->id))
                ->where(function ($query) use ($name, $slug): void {
                    $query->whereRaw('LOWER(name) = ?', [Str::lower($name)])
                        ->orWhere('slug', $slug);
                })
                ->exists();

            if ($exists) {
                $validator->errors()->add('name', 'Another genre with this name already exists.');
            }
        });
    }
}

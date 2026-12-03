<?php

namespace App\Http\Requests;

use App\Enums\CategoryType;
use App\Models\Category;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $category = $this->route('category');

        return ! $category instanceof Category
            || ($category->user_id !== null && (int) $category->user_id === (int) $this->user()->id);
    }

    protected function prepareForValidation(): void
    {
        $name = $this->input('name');

        if (is_string($name)) {
            $this->merge(['name' => trim($name)]);
        }
    }

    public function rules(): array
    {
        $category = $this->route('category');
        $isUpdate = $category instanceof Category;
        $type = $isUpdate ? $category->type->value : $this->input('type');
        $userId = $this->user()->id;

        $rules = [
            'name' => [
                'required',
                'string',
                'max:60',
                function (string $attribute, mixed $value, Closure $fail) use ($type, $userId, $category, $isUpdate) {
                    if (! is_string($value) || ! in_array($type, ['income', 'expense'], true)) {
                        return;
                    }

                    $taken = Category::availableTo($userId)
                        ->where('type', $type)
                        ->whereRaw('LOWER(name) = ?', [mb_strtolower($value)])
                        ->when($isUpdate, fn ($query) => $query->whereKeyNot($category->id))
                        ->exists();

                    if ($taken) {
                        $fail('A category with this name already exists.');
                    }
                },
            ],
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ];

        // The type is fixed once a category exists.
        if (! $isUpdate) {
            $rules['type'] = ['required', Rule::enum(CategoryType::class)];
        }

        return $rules;
    }
}

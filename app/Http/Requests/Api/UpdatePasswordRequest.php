<?php

namespace App\Http\Requests\Api;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class UpdatePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Checked directly against the signed-in user: the "current_password" rule uses the session guard,
            // which API token requests do not have.
            'current_password' => [
                'required',
                'string',
                function (string $attribute, mixed $value, Closure $fail) {
                    if (! is_string($value) || ! Hash::check($value, $this->user()->password)) {
                        $fail(__('validation.current_password'));
                    }
                },
            ],
            'password' => ['required', 'confirmed', 'different:current_password', Password::defaults()],
        ];
    }
}

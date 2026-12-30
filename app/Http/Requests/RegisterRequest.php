<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge([
                'email' => Str::lower(trim($this->input('email'))),
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'max:128', Password::defaults(), 'confirmed'],
            // company_name opens a new organization; organization joins an existing one.
            'company_name' => ['nullable', 'string', 'min:2', 'max:100', 'prohibits:organization'],
            'organization' => ['nullable', 'string', 'exists:organizations,slug'],
            'organization_id' => ['missing'],
            'role' => ['missing'],
            'email_verified_at' => ['missing'],
            'remember_token' => ['missing'],
        ];
    }
}

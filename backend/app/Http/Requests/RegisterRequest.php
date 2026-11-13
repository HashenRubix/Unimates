<?php

namespace App\Http\Requests;

use App\Models\AllowedDomain;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // anyone may attempt to register
    }

    //the email BEFORE validation so "A@Uni.COM" == "a@uni.com".
    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) {
            $this->merge(['email' => Str::lower(trim($this->email))]);
        }
    }

    public function rules(): array
    {
        $trusted = is_string($this->email) && AllowedDomain::matchEmail($this->email) !== null;

        return [
            'name'     => ['required', 'string', 'max:100'],
            'email'    => ['required', 'email:rfc', 'max:150', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->mixedCase()->numbers()],

            
            'university'     => [$trusted ? 'nullable' : 'required', 'string', 'max:150'],
            //check from file contents, max 5 MB (value is in KB).
            'proof_document' => [$trusted ? 'nullable' : 'required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }
}
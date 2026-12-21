<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KosAccountRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) {
            $this->merge(['email' => strtolower(trim($this->email))]);
        }
    }

    public function rules(): array
    {
        $rules = ['email' => ['required', 'string', 'email', 'max:100']];
        if ($this->is('forgot-password')) {
            return $rules;
        }
        if ($this->is('login')) {
            return $rules + ['password' => ['required', 'string', 'max:255']];
        }
        $rules['password'] = [$this->is('profil') ? 'nullable' : 'required', 'string', 'min:8', 'max:72', 'confirmed', function (string $attribute, mixed $value, \Closure $fail): void {
            if (is_string($value) && strlen($value) > 72) {
                $fail('Kata sandi maksimal 72 byte.');
            }
        }];
        if ($this->is('reset-password')) {
            return $rules + ['token' => ['required', 'string']];
        }
        $rules['name'] = ['required', 'string', 'max:100'];
        $unique = Rule::unique('users', 'email');
        if ($this->is('profil')) {
            $rules['current_password'] = ['required', 'string', 'current_password'];
            $unique->ignore($this->user());
        }
        $rules['email'][] = $unique;

        return $rules;
    }

    public function messages(): array
    {
        return ['required' => ':attribute wajib diisi.', 'email' => 'Format email tidak valid.', 'unique' => 'Email sudah digunakan.', 'confirmed' => 'Konfirmasi kata sandi tidak cocok.', 'current_password' => 'Kata sandi saat ini salah.', 'min' => ':attribute minimal :min karakter.', 'max' => ':attribute maksimal :max karakter.'];
    }

    public function attributes(): array
    {
        return ['email' => 'Email', 'name' => 'Nama', 'password' => 'Kata sandi', 'current_password' => 'Kata sandi saat ini'];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // dibatasi middleware role:admin,petugas di route
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => strtolower(trim((string) $this->input('email'))),
            'status' => $this->input('status', 'aktif'),
        ]);
    }

    public function rules(): array
    {
        $member = $this->route('member');

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($member?->user_id)],
            'phone' => ['nullable', 'regex:/^[0-9+()\s-]{6,20}$/'],
            'address' => ['nullable', 'string', 'max:500'],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
            'password' => ['nullable', 'string', 'min:8', 'max:100'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nama', 'email' => 'email', 'phone' => 'telepon', 'address' => 'alamat', 'password' => 'kata sandi'];
    }

    public function messages(): array
    {
        return ['phone.regex' => 'Telepon hanya boleh berisi angka, spasi, +, -, dan tanda kurung (6-20 karakter).'];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreWaliKelasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'nip'      => 'nullable|string|max:30|unique:wali_kelas,nip',
            'no_hp'    => 'nullable|string|max:20|unique:wali_kelas,no_hp',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'      => 'Nama wali kelas wajib diisi.',
            'email.required'     => 'Email wajib diisi.',
            'email.unique'       => 'Email ini sudah terdaftar di sistem.',
            'password.required'  => 'Password wajib diisi.',
            'password.min'       => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'nip.unique'         => 'NIP ini sudah terdaftar untuk wali kelas lain.',
            'no_hp.unique'       => 'Nomor HP ini sudah terdaftar untuk wali kelas lain.',
        ];
    }
}

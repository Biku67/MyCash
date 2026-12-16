<?php

namespace App\Http\Requests;

use App\Models\WaliKelas;
use Illuminate\Foundation\Http\FormRequest;

class UpdateWaliKelasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id') ?? $this->route('wali_kela') ?? $this->route('wali_kelas');
        if (is_object($id)) {
            $id = $id->id;
        }

        $waliKelas = WaliKelas::find($id);
        $userId = $waliKelas?->user_id;

        return [
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|max:255|unique:users,email,' . ($userId ?? 'NULL'),
            'nip'      => 'nullable|string|max:30|unique:wali_kelas,nip,' . $id,
            'no_hp'    => 'nullable|string|max:20|unique:wali_kelas,no_hp,' . $id,
            'password' => 'nullable|string|min:8|confirmed',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'      => 'Nama wali kelas wajib diisi.',
            'email.required'     => 'Email wajib diisi.',
            'email.unique'       => 'Email ini sudah terdaftar di sistem.',
            'password.min'       => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'nip.unique'         => 'NIP ini sudah terdaftar untuk wali kelas lain.',
            'no_hp.unique'       => 'Nomor HP ini sudah terdaftar untuk wali kelas lain.',
        ];
    }
}

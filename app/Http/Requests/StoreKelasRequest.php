<?php

namespace App\Http\Requests;

use App\Models\Kelas;
use Illuminate\Foundation\Http\FormRequest;

class StoreKelasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (empty($this->kode_kelas) && $this->filled('nama_kelas')) {
            $this->merge(['kode_kelas' => Kelas::generateUniqueKodeKelas($this->nama_kelas)]);
        } elseif ($this->filled('kode_kelas')) {
            $this->merge(['kode_kelas' => strtoupper(trim((string) $this->kode_kelas))]);
        }
    }

    public function rules(): array
    {
        return [
            'kode_kelas'      => 'required|string|max:30|unique:kelas,kode_kelas',
            'nama_kelas'      => 'required|string|max:100',
            'id_wali_kelas'   => 'nullable|exists:wali_kelas,id',
            'tipe_periode'    => 'nullable|in:mingguan,bulanan',
            'nominal_standar' => 'nullable|numeric|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'kode_kelas.unique'   => 'Kode kelas ini sudah digunakan. Harap gunakan nama kelas lain atau tentukan kode yang unik.',
            'nominal_standar.min' => 'Nominal standar tidak boleh negatif.',
        ];
    }
}

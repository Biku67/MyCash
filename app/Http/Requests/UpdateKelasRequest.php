<?php

namespace App\Http\Requests;

use App\Models\Kelas;
use Illuminate\Foundation\Http\FormRequest;

class UpdateKelasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $id = $this->route('id') ?? $this->route('kela') ?? $this->route('kelas');
        if (is_object($id)) {
            $id = $id->id;
        }

        if (empty($this->kode_kelas) && $this->filled('nama_kelas')) {
            $this->merge(['kode_kelas' => Kelas::generateUniqueKodeKelas($this->nama_kelas, $id)]);
        } elseif ($this->filled('kode_kelas')) {
            $this->merge(['kode_kelas' => strtoupper(trim((string) $this->kode_kelas))]);
        }
    }

    public function rules(): array
    {
        $id = $this->route('id') ?? $this->route('kela') ?? $this->route('kelas');
        if (is_object($id)) {
            $id = $id->id;
        }

        return [
            'kode_kelas'      => 'required|string|max:30|unique:kelas,kode_kelas,' . $id,
            'nama_kelas'      => 'required|string|max:100',
            'id_wali_kelas'   => 'nullable|exists:wali_kelas,id',
            'tipe_periode'    => 'nullable|in:mingguan,bulanan',
            'nominal_standar' => 'nullable|numeric|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'kode_kelas.unique'   => 'Kode kelas ini sudah digunakan oleh kelas lain.',
            'nominal_standar.min' => 'Nominal standar tidak boleh negatif.',
        ];
    }
}

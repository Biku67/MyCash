<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $bendahara = auth()->user()?->bendahara;
        $id = $this->route('id') ?? $this->route('category');
        if (is_object($id)) {
            $id = $id->id;
        }

        return [
            'nama_kategori' => [
                'required',
                'string',
                'max:100',
                Rule::unique('kategori', 'nama_kategori')
                    ->where(function ($q) use ($bendahara) {
                        return $q->where(function ($sq) use ($bendahara) {
                            $sq->whereNull('kode_kelas')
                               ->orWhere('kode_kelas', $bendahara?->kode_kelas);
                        });
                    })
                    ->ignore($id),
            ],
            'tipe' => ['required', 'in:pemasukan,pengeluaran'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.max'      => 'Nama kategori maksimal 100 karakter.',
            'nama_kategori.unique'   => 'Kategori dengan nama ini sudah terdaftar di kelas Anda.',
            'tipe.required'          => 'Jenis kategori wajib dipilih.',
            'tipe.in'                => 'Jenis kategori harus berupa pemasukan atau pengeluaran.',
        ];
    }
}

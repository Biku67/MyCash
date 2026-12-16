<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $bendahara = auth()->user()?->bendahara;

        return [
            'type'             => 'required|in:income,expense',
            'amount'           => 'required|numeric|min:0',
            'description'      => 'required|string',
            'transaction_date' => 'required|date|before_or_equal:today',
            'category'         => 'required|string',
            'student_id'       => [
                'required_if:category,Uang Kas',
                'nullable',
                Rule::exists('siswa', 'id')->where(fn ($q) => $q->where('kode_kelas', $bendahara?->kode_kelas)),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'transaction_date.before_or_equal' => 'Tanggal transaksi tidak boleh melebihi hari ini.',
            'student_id.exists'                => 'Siswa yang dipilih tidak terdaftar pada kelas Anda.',
        ];
    }
}

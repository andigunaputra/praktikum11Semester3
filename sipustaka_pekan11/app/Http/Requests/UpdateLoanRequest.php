<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tanggal_pinjam' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'tanggal_kembali' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'status' => ['sometimes', 'required', 'in:Dipinjam,Dikembalikan'],
        ];
    }

    public function messages(): array
    {
        return [
            'tanggal_pinjam.date_format' => 'Format tanggal harus YYYY-MM-DD.',
            'tanggal_kembali.date_format' => 'Format tanggal harus YYYY-MM-DD.',
            'status.in' => 'Status harus Dipinjam atau Dikembalikan.',
        ];
    }
}

<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBarangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_barang' => ['sometimes', 'required', 'string', 'max:150'],
            'kategori_id' => ['sometimes', 'required', 'integer', 'exists:kategori,id'],
            'kondisi_barang' => ['sometimes', 'required', 'in:Sangat Baik,Baik,Cukup'],
            'lokasi' => ['sometimes', 'required', 'string', 'max:255'],
            'deskripsi' => ['sometimes', 'required', 'string', 'max:1000'],
            'status' => ['sometimes', 'in:Tersedia,Diproses,Disalurkan'],
            'foto_barang' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
            // Kirim remove_foto=1 untuk menghapus foto
            'remove_foto' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_barang.required' => 'Nama barang wajib diisi.',
            'nama_barang.max' => 'Nama barang maksimal 150 karakter.',
            'kategori_id.required' => 'Kategori barang wajib dipilih.',
            'kategori_id.exists' => 'Kategori yang dipilih tidak valid.',
            'kondisi_barang.in' => 'Kondisi barang harus Sangat Baik, Baik, atau Cukup.',
            'lokasi.required' => 'Lokasi wajib diisi.',
            'deskripsi.required' => 'Deskripsi wajib diisi.',
            'status.in' => 'Status harus Tersedia, Diproses, atau Disalurkan.',
            'foto_barang.mimes' => 'Format foto harus JPG, JPEG, atau PNG.',
            'foto_barang.max' => 'Ukuran foto maksimal 2 MB.',
            'foto_barang.uploaded' => 'Foto gagal diunggah, periksa ukuran file.',
        ];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreEvidenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'kind' => ['required', 'in:receipt,chat,photo,bank_statement,invoice'],
            'title' => ['required', 'string', 'max:150'],
            'raw_text' => ['nullable', 'string', 'max:5000'],
            'file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,txt', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kind.required' => 'Jenis bukti wajib dipilih.',
            'kind.in' => 'Jenis bukti yang dipilih tidak tersedia.',
            'title.required' => 'Judul bukti wajib diisi.',
            'file.mimes' => 'Berkas bukti hanya mendukung PDF, JPG, PNG, atau TXT.',
            'file.max' => 'Ukuran berkas bukti maksimal 5 MB.',
        ];
    }
}

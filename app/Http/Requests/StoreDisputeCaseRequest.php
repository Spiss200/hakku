<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDisputeCaseRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:180'],
            'category' => ['required', 'in:refund_ecommerce,failed_debit,auto_renew_subscription,warranty_claim'],
            'merchant_name' => ['required', 'string', 'max:150'],
            'claim_amount' => ['required', 'integer', 'min:1000', 'max:1000000000'],
            'summary' => ['required', 'string', 'min:10', 'max:3000'],
            'order_ref' => ['nullable', 'string', 'max:80'],
            'transaction_date' => ['nullable', 'date'],
            'complaint_date' => ['nullable', 'date'],
            'evidence_kind' => ['nullable', 'in:receipt,chat,photo,bank_statement,invoice'],
            'evidence_title' => ['nullable', 'string', 'max:150'],
            'evidence_text' => ['nullable', 'string', 'max:5000'],
            'evidence_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,txt', 'max:5120'],
            'evidences' => ['nullable', 'array', 'max:10'],
            'evidences.*.kind' => ['required_with:evidences', 'in:receipt,chat,photo,bank_statement,invoice'],
            'evidences.*.title' => ['required_with:evidences', 'string', 'max:150'],
            'evidences.*.raw_text' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul masalah wajib diisi.',
            'category.required' => 'Jenis masalah wajib dipilih.',
            'category.in' => 'Jenis masalah yang dipilih tidak tersedia.',
            'merchant_name.required' => 'Nama penjual atau pihak terkait wajib diisi.',
            'claim_amount.required' => 'Jumlah uang yang diminta wajib diisi.',
            'claim_amount.integer' => 'Jumlah uang yang diminta harus berupa angka bulat Rupiah.',
            'claim_amount.min' => 'Jumlah uang yang diminta minimal Rp1.000.',
            'summary.required' => 'Cerita singkat kejadian wajib diisi.',
            'summary.min' => 'Cerita singkat minimal 10 karakter.',
            'evidence_file.mimes' => 'Berkas bukti hanya mendukung PDF, JPG, PNG, atau TXT.',
            'evidence_file.max' => 'Ukuran berkas bukti maksimal 5 MB.',
        ];
    }
}

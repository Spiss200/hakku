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
            'title.required' => 'Judul sengketa wajib diisi.',
            'category.required' => 'Jenis sengketa wajib dipilih.',
            'category.in' => 'Jenis sengketa tidak dikenali.',
            'merchant_name.required' => 'Nama merchant atau penyedia wajib diisi.',
            'claim_amount.required' => 'Nominal klaim wajib diisi.',
            'claim_amount.integer' => 'Nominal klaim harus berupa angka bulat Rupiah.',
            'claim_amount.min' => 'Nominal klaim minimal Rp1.000.',
            'summary.required' => 'Kronologi singkat wajib diisi.',
            'summary.min' => 'Kronologi singkat minimal 10 karakter.',
            'evidence_file.mimes' => 'Berkas bukti hanya mendukung format PDF, JPG, PNG, atau TXT.',
            'evidence_file.max' => 'Ukuran berkas bukti maksimal 5 MB.',
        ];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ApproveComplaintRequest extends FormRequest
{
    public const CONSENT_TEXT = 'Saya sudah membaca surat ini. AI yang menyusun, saya yang menyetujui dan mengirim.';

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
            'consent' => ['required', 'accepted'],
            'complaint_id' => ['nullable', 'integer'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'consent.required' => 'Kamu perlu mencentang pernyataan persetujuan sebelum mengirim surat.',
            'consent.accepted' => 'Kamu perlu mencentang pernyataan: "Saya sudah membaca surat ini. AI yang menyusun, saya yang menyetujui dan mengirim."',
        ];
    }
}

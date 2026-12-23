<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ApproveComplaintRequest extends FormRequest
{
    public const CONSENT_TEXT = 'AI menyusun, saya yang menyetujui dan mengirim.';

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
            'consent.required' => 'Anda wajib mencentang pernyataan persetujuan sebelum menyetujui draf.',
            'consent.accepted' => 'Anda wajib mencentang pernyataan: "AI menyusun, saya yang menyetujui dan mengirim."',
        ];
    }
}

<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewDesignFileRequest extends FormRequest
{
    public const APPROVE = 'ok';

    public const APPROVE_WHATSAPP = 'whatsapp';

    public const REVISE = 'revisi';

    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('catatan'))) {
            $this->merge(['catatan' => trim($this->input('catatan')) ?: null]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'keputusan' => ['required', Rule::in([self::APPROVE, self::APPROVE_WHATSAPP, self::REVISE])],
            'catatan' => ['nullable', 'string', 'max:500', Rule::requiredIf($this->input('keputusan') === self::REVISE)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'keputusan.required' => 'Pilih hasil pengecekan: file OK atau minta revisi.',
            'keputusan.in' => 'Hasil pengecekan tidak dikenali.',
            'catatan.required' => 'Tulis apa yang perlu diperbaiki, supaya pelanggan tahu file mana yang harus dikirim ulang.',
            'catatan.max' => 'Catatan revisi maksimal 500 karakter.',
        ];
    }
}

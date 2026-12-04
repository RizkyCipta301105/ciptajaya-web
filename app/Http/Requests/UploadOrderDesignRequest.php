<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UploadOrderDesignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'design_file' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png,zip,rar',
                'extensions:pdf,jpg,jpeg,png,zip,rar',
                'max:51200',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'design_file.required' => 'Pilih file desain terlebih dahulu.',
            'design_file.mimes' => 'Format file desain harus PDF, JPG, PNG, ZIP, atau RAR.',
            'design_file.extensions' => 'Ekstensi file desain harus .pdf, .jpg, .jpeg, .png, .zip, atau .rar.',
            'design_file.max' => 'Ukuran file desain maksimal 50 MB.',
        ];
    }
}

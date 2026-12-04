<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddToCartRequest extends FormRequest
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
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')->where('is_active', true)],
            'product_variant_id' => ['nullable', 'integer'],
            'qty' => ['required', 'integer', 'min:1', 'max:100000'],
            'length' => ['nullable', 'numeric', 'min:0.1', 'max:100'],
            'width' => ['nullable', 'numeric', 'min:0.1', 'max:100'],
            'finishing_options' => ['nullable', 'array'],
            'finishing_options.*' => ['integer'],
            'notes' => ['nullable', 'string', 'max:500'],
            'upload_mode' => ['required', Rule::in(['now', 'later'])],
            'design_file' => Rule::when(
                $this->input('upload_mode') === 'now',
                ['required', 'file', 'mimes:pdf,jpg,jpeg,png,zip,rar', 'extensions:pdf,jpg,jpeg,png,zip,rar', 'max:51200'],
                ['nullable']
            ),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'design_file.required' => 'Silakan pilih file desain atau pilih opsi "Upload nanti / kirim via WhatsApp".',
            'design_file.mimes' => 'Format file desain harus PDF, JPG, PNG, ZIP, atau RAR.',
            'design_file.extensions' => 'Ekstensi file desain harus .pdf, .jpg, .jpeg, .png, .zip, atau .rar.',
            'design_file.max' => 'Ukuran file desain maksimal 50 MB.',
        ];
    }
}

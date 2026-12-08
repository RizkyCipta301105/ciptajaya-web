<?php

namespace App\Http\Requests\Admin;

use App\Models\Order;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => [
                'required',
                Rule::in(array_keys(Order::statusLabels())),
                // "Dibayar" berarti uang sudah masuk, jadi tidak bisa dipilih manual untuk pesanan yang belum lunas.
                Rule::when(! $this->route('order')?->isPaid(), Rule::notIn([Order::STATUS_PAID])),
            ],
            // Tombol cepat di halaman antrean mengirim kembali=antrean supaya admin tetap di antrean.
            'kembali' => ['nullable', Rule::in(['antrean'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.not_in' => 'Status Dibayar hanya bisa dicapai lewat pembayaran. Pakai tombol Terima pembayaran tunai, atau tunggu pembayaran online.',
        ];
    }
}

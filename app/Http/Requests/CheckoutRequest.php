<?php

namespace App\Http\Requests;

use App\Models\Order;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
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
            'delivery_method' => ['required', Rule::in([Order::DELIVERY_PICKUP, Order::DELIVERY_SHIPPING])],
            'branch_id' => Rule::when(
                $this->input('delivery_method') === Order::DELIVERY_PICKUP,
                ['required', 'integer', Rule::exists('branches', 'id')->where('is_active', true)],
                ['nullable']
            ),
            'recipient_name' => ['required', 'string', 'max:120'],
            'recipient_phone' => ['required', 'string', 'min:8', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'shipping_address' => Rule::when(
                $this->input('delivery_method') === Order::DELIVERY_SHIPPING,
                ['required', 'string', 'min:10', 'max:500'],
                ['nullable', 'string', 'max:500']
            ),
            'customer_notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'branch_id.required' => 'Silakan pilih cabang pengambilan pesanan.',
            'shipping_address.required' => 'Alamat pengiriman lengkap wajib diisi untuk metode kirim.',
            'recipient_phone.regex' => 'Nomor HP hanya boleh berisi angka, spasi, +, -, atau tanda kurung.',
        ];
    }
}

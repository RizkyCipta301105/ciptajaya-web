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
     * Toko tidak mengantar pesanan: semua diambil di toko.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'id')->where('is_active', true)],
            'payment_method' => ['required', Rule::in([Order::PAYMENT_METHOD_CASH, Order::PAYMENT_METHOD_ONLINE])],
            'recipient_name' => ['required', 'string', 'max:120'],
            'recipient_phone' => ['required', 'string', 'min:8', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'customer_notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'branch_id.required' => 'Pilih tempat pengambilan pesanan.',
            'branch_id.exists' => 'Tempat pengambilan tidak ditemukan. Muat ulang halaman lalu pilih lagi.',
            'payment_method.required' => 'Pilih cara bayar: tunai di toko atau online.',
            'payment_method.in' => 'Cara bayar tidak dikenali. Pilih tunai di toko atau online.',
            'recipient_phone.regex' => 'Nomor HP hanya boleh berisi angka, spasi, +, -, atau tanda kurung.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'recipient_name' => 'nama pemesan',
            'recipient_phone' => 'nomor HP',
            'customer_notes' => 'catatan',
        ];
    }
}

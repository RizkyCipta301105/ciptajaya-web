<?php

namespace App\Http\Requests\Admin;

use App\Models\Order;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ReceiveCashPaymentRequest extends FormRequest
{
    public const TYPE_DOWN_PAYMENT = 'dp';

    public const TYPE_SETTLE = 'lunas';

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
            'jenis' => ['required', Rule::in([self::TYPE_DOWN_PAYMENT, self::TYPE_SETTLE])],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var Order $order */
                $order = $this->route('order');

                if ($order->status === Order::STATUS_CANCELLED) {
                    $validator->errors()->add('jenis', 'Pesanan ini sudah dibatalkan, jadi tidak bisa menerima pembayaran.');

                    return;
                }

                if ($order->remainingAmount() <= 0) {
                    $validator->errors()->add('jenis', 'Pesanan ini sudah lunas.');

                    return;
                }

                if ($this->input('jenis') === self::TYPE_DOWN_PAYMENT && $order->isDownPaymentSettled()) {
                    $validator->errors()->add('jenis', 'DP pesanan ini sudah dibayar atau pesanan ini tidak memakai DP.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'jenis.required' => 'Pilih pembayaran yang diterima: DP atau pelunasan.',
            'jenis.in' => 'Jenis pembayaran tidak dikenali.',
        ];
    }

    public function amount(Order $order): int
    {
        return $this->validated('jenis') === self::TYPE_DOWN_PAYMENT
            ? $order->nextPaymentAmount()
            : $order->remainingAmount();
    }
}

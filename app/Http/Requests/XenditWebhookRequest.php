<?php

namespace App\Http\Requests;

use App\Services\XenditService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class XenditWebhookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return app(XenditService::class)->verifyWebhookToken(
            $this->header('x-callback-token'),
        );
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'id' => ['nullable', 'string', 'max:100'],
            'external_id' => ['required', 'string', 'max:100'],
            'status' => ['required', 'string', 'max:40'],
            'amount' => ['required', 'numeric'],
            'paid_amount' => ['nullable', 'numeric'],
            'payment_method' => ['nullable', 'string', 'max:60'],
            'payment_channel' => ['nullable', 'string', 'max:60'],
        ];
    }
}

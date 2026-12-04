<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateStoreSettingsRequest extends FormRequest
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
            'site_name' => ['required', 'string', 'max:100'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
            'tagline' => ['required', 'string', 'max:180'],
            'announcement' => ['nullable', 'string', 'max:255'],
            'store_address' => ['nullable', 'string', 'max:300'],
            'operational_hours' => ['required', 'string', 'max:150'],
            'support_phone' => ['required', 'string', 'max:40'],
            'support_email' => ['required', 'email', 'max:120'],
            'instagram_url' => ['nullable', 'url', 'max:255'],
            'facebook_url' => ['nullable', 'url', 'max:255'],
            'tiktok_url' => ['nullable', 'url', 'max:255'],
            'footer_about' => ['required', 'string', 'max:500'],
            'payment_methods' => ['required', 'string', 'max:500'],
            'shipping_couriers' => ['required', 'string', 'max:500'],
        ];
    }
}

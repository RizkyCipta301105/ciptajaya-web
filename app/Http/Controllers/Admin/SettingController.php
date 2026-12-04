<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateStoreSettingsRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        $settings = Setting::pluck('value', 'key');

        return view('admin.settings.edit', [
            'settings' => $settings,
        ]);
    }

    public function update(UpdateStoreSettingsRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $currentLogo = Setting::where('key', 'site_logo')->value('value');

        if ($request->boolean('remove_logo')) {
            $this->deletePublicUpload($currentLogo);
            $currentLogo = null;
        }

        if ($request->hasFile('logo')) {
            $this->deletePublicUpload($currentLogo);
            $currentLogo = '/storage/'.$request->file('logo')->store('settings', 'public');
        }

        $entries = [
            ['key' => 'site_name', 'value' => $data['site_name'], 'group' => 'general'],
            ['key' => 'site_logo', 'value' => $currentLogo, 'group' => 'general'],
            ['key' => 'tagline', 'value' => $data['tagline'], 'group' => 'general'],
            ['key' => 'announcement', 'value' => $data['announcement'] ?? null, 'group' => 'general'],
            ['key' => 'store_address', 'value' => $data['store_address'] ?? null, 'group' => 'contact'],
            ['key' => 'operational_hours', 'value' => $data['operational_hours'], 'group' => 'contact'],
            ['key' => 'support_phone', 'value' => $data['support_phone'], 'group' => 'contact'],
            ['key' => 'support_email', 'value' => $data['support_email'], 'group' => 'contact'],
            ['key' => 'instagram_url', 'value' => $data['instagram_url'] ?? null, 'group' => 'social'],
            ['key' => 'facebook_url', 'value' => $data['facebook_url'] ?? null, 'group' => 'social'],
            ['key' => 'tiktok_url', 'value' => $data['tiktok_url'] ?? null, 'group' => 'social'],
            ['key' => 'footer_about', 'value' => $data['footer_about'], 'group' => 'footer'],
            ['key' => 'payment_methods', 'value' => $data['payment_methods'], 'group' => 'footer'],
            ['key' => 'shipping_couriers', 'value' => $data['shipping_couriers'], 'group' => 'footer'],
        ];

        foreach ($entries as $entry) {
            Setting::updateOrCreate(['key' => $entry['key']], $entry);
        }

        return redirect()
            ->route('admin.settings.edit')
            ->with('success', 'Pengaturan toko berhasil disimpan.');
    }

    private function deletePublicUpload(?string $path): void
    {
        if ($path && str_starts_with($path, '/storage/')) {
            $relative = substr($path, strlen('/storage/'));
            if (Storage::disk('public')->exists($relative)) {
                Storage::disk('public')->delete($relative);
            }
        }
    }
}

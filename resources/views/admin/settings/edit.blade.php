@extends('layouts.admin')

@section('title', 'Pengaturan Toko')
@section('header', 'Pengaturan Umum Toko')

@section('content')
    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="max-w-4xl space-y-6 rounded-2xl border border-stone-200 bg-white p-6 shadow-2xs">
        @csrf
        @method('PUT')

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="site_name" class="block text-xs font-bold text-stone-700">Nama Toko *</label>
                <input id="site_name" type="text" name="site_name" value="{{ old('site_name', $settings['site_name'] ?? '') }}" required class="mt-1 w-full h-11 rounded-lg border border-stone-400 px-3 text-sm">
            </div>
            <div>
                <label for="tagline" class="block text-xs font-bold text-stone-700">Tagline *</label>
                <input id="tagline" type="text" name="tagline" value="{{ old('tagline', $settings['tagline'] ?? '') }}" required class="mt-1 w-full h-11 rounded-lg border border-stone-400 px-3 text-sm">
            </div>

            <div class="sm:col-span-2">
                <label for="announcement" class="block text-xs font-bold text-stone-700">Teks Info Top Bar</label>
                <input id="announcement" type="text" name="announcement" value="{{ old('announcement', $settings['announcement'] ?? '') }}" class="mt-1 w-full h-11 rounded-lg border border-stone-400 px-3 text-sm">
            </div>

            <div class="sm:col-span-2">
                <label for="logo" class="block text-xs font-bold text-stone-700">Logo Toko (JPG, PNG, WebP, Maks. 2 MB)</label>
                <input id="logo" type="file" name="logo" accept=".jpg,.jpeg,.png,.webp" class="mt-1.5 block min-h-11 w-full py-3 text-xs">
                @if (! empty($settings['site_logo']))
                    <div class="mt-3 flex items-center gap-4">
                        <img src="{{ $settings['site_logo'] }}" alt="Logo Toko" class="h-12 w-auto rounded-lg border border-stone-200 p-1">
                        <label class="inline-flex min-h-11 items-center gap-1.5 text-xs font-semibold text-magenta">
                            <input type="checkbox" name="remove_logo" value="1"> Hapus logo (pakai inisial teks)
                        </label>
                    </div>
                @endif
            </div>

            <div class="sm:col-span-2">
                <label for="store_address" class="block text-xs font-bold text-stone-700">Alamat Pusat (Tampil di Footer)</label>
                <input id="store_address" type="text" name="store_address" value="{{ old('store_address', $settings['store_address'] ?? '') }}" class="mt-1 w-full h-11 rounded-lg border border-stone-400 px-3 text-sm">
            </div>

            <div>
                <label for="operational_hours" class="block text-xs font-bold text-stone-700">Jam Operasional *</label>
                <input id="operational_hours" type="text" name="operational_hours" value="{{ old('operational_hours', $settings['operational_hours'] ?? '') }}" required class="mt-1 w-full h-11 rounded-lg border border-stone-400 px-3 text-sm">
            </div>

            <div>
                <label for="support_phone" class="block text-xs font-bold text-stone-700">Telepon Support *</label>
                <input id="support_phone" type="text" name="support_phone" value="{{ old('support_phone', $settings['support_phone'] ?? '') }}" required class="mt-1 w-full h-11 rounded-lg border border-stone-400 px-3 text-sm">
            </div>

            <div>
                <label for="support_email" class="block text-xs font-bold text-stone-700">Email Support *</label>
                <input id="support_email" type="email" name="support_email" value="{{ old('support_email', $settings['support_email'] ?? '') }}" required class="mt-1 w-full h-11 rounded-lg border border-stone-400 px-3 text-sm">
            </div>

            <div>
                <label for="instagram_url" class="block text-xs font-bold text-stone-700">Link Instagram</label>
                <input id="instagram_url" type="url" name="instagram_url" value="{{ old('instagram_url', $settings['instagram_url'] ?? '') }}" placeholder="https://instagram.com/..." class="mt-1 w-full h-11 rounded-lg border border-stone-400 px-3 text-sm">
            </div>

            <div>
                <label for="facebook_url" class="block text-xs font-bold text-stone-700">Link Facebook</label>
                <input id="facebook_url" type="url" name="facebook_url" value="{{ old('facebook_url', $settings['facebook_url'] ?? '') }}" placeholder="https://facebook.com/..." class="mt-1 w-full h-11 rounded-lg border border-stone-400 px-3 text-sm">
            </div>

            <div>
                <label for="tiktok_url" class="block text-xs font-bold text-stone-700">Link TikTok</label>
                <input id="tiktok_url" type="url" name="tiktok_url" value="{{ old('tiktok_url', $settings['tiktok_url'] ?? '') }}" placeholder="https://tiktok.com/@..." class="mt-1 w-full h-11 rounded-lg border border-stone-400 px-3 text-sm">
            </div>

            <div class="sm:col-span-2">
                <label for="footer_about" class="block text-xs font-bold text-stone-700">Teks Tentang Toko di Footer *</label>
                <textarea id="footer_about" name="footer_about" rows="2" required class="mt-1 w-full rounded-lg border border-stone-400 px-3 py-2 text-sm">{{ old('footer_about', $settings['footer_about'] ?? '') }}</textarea>
            </div>

            <div>
                <label for="payment_methods" class="block text-xs font-bold text-stone-700">Cara bayar di footer (pisahkan koma) *</label>
                <input id="payment_methods" type="text" name="payment_methods" value="{{ old('payment_methods', $settings['payment_methods'] ?? '') }}" required class="mt-1 w-full h-11 rounded-lg border border-stone-400 px-3 text-sm">
            </div>

            <div>
                <label for="shipping_couriers" class="block text-xs font-bold text-stone-700">Keterangan pengambilan di footer (pisahkan koma) *</label>
                <input id="shipping_couriers" type="text" name="shipping_couriers" value="{{ old('shipping_couriers', $settings['shipping_couriers'] ?? '') }}" required class="mt-1 w-full h-11 rounded-lg border border-stone-400 px-3 text-sm">
            </div>
        </div>

        <div class="pt-2">
            <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-ink px-6 text-sm font-bold text-white hover:bg-ink-deep cursor-pointer">
                Simpan Pengaturan Toko
            </button>
        </div>
    </form>
@endsection

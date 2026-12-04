@extends('layouts.admin')

@section('title', 'Kelola Banner')
@section('header', 'Daftar Banner Hero & Promo')

@section('content')
    <div class="mb-4 flex justify-end">
        <a href="{{ route('admin.banners.create') }}" class="rounded-xl bg-magenta px-4 py-2 text-xs font-bold text-white hover:bg-magenta-deep">
            + Tambah Banner
        </a>
    </div>

    <div class="overflow-x-auto rounded-2xl border border-stone-200 bg-white shadow-2xs">
        <table class="w-full border-collapse text-left text-sm">
            <thead class="border-b border-stone-200 bg-stone-50 text-xs font-bold uppercase text-stone-600">
                <tr>
                    <th class="px-4 py-3">Gambar &amp; Judul</th>
                    <th class="px-4 py-3">Posisi</th>
                    <th class="px-4 py-3">Link Tujuan</th>
                    <th class="px-4 py-3">Urutan</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse ($banners as $banner)
                    <tr class="hover:bg-stone-50/70">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <img src="{{ $banner->image_path }}" alt="{{ $banner->title }}" class="h-12 w-20 rounded-lg border border-stone-200 object-cover">
                                <div>
                                    <p class="font-bold text-stone-900">{{ $banner->title }}</p>
                                    @if ($banner->badge_text)
                                        <span class="text-xs font-semibold text-magenta">{{ $banner->badge_text }}</span>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-xs font-bold">
                            <span class="rounded-md px-2 py-0.5 {{ $banner->position === 'hero' ? 'bg-paper text-ink' : 'bg-amber-50 text-amber-800' }}">
                                {{ $banner->position === 'hero' ? 'Hero Slider' : 'Kartu Promo' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-xs text-stone-600">{{ $banner->cta_url ?: '-' }}</td>
                        <td class="px-4 py-3 text-xs font-bold">{{ $banner->sort_order }}</td>
                        <td class="px-4 py-3 text-xs">
                            <span class="rounded-full px-2.5 py-0.5 font-bold {{ $banner->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-stone-100 text-stone-500' }}">
                                {{ $banner->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="inline-flex items-center gap-2">
                                <a href="{{ route('admin.banners.edit', $banner) }}" class="rounded-lg border border-ink px-3 py-1 text-xs font-bold text-ink hover:bg-ink hover:text-white">Edit</a>
                                <form method="POST" action="{{ route('admin.banners.destroy', $banner) }}" onsubmit="return confirm('Hapus banner ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-rose-200 px-2.5 py-1 text-xs font-bold text-magenta hover:bg-rose-50 cursor-pointer">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-sm text-stone-500">Belum ada banner.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection

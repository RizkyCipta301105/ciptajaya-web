@extends('layouts.admin')

@section('title', 'Kelola Banner')
@section('header', 'Daftar Banner Utama & Promo')

@section('content')
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-stone-600">Info dan promo toko yang tampil di halaman beranda.</p>
        <a href="{{ route('admin.banners.create') }}" class="inline-flex h-11 w-fit shrink-0 items-center rounded-lg bg-magenta px-4 text-sm font-bold text-white hover:bg-magenta-deep">
            Tambah banner
        </a>
    </div>

    <div class="admin-table-wrapper rounded-lg border border-stone-300 bg-white">
        <table class="admin-responsive-table w-full border-collapse text-left text-sm">
            <thead class="border-b-2 border-ink bg-paper text-xs font-bold text-stone-700">
                <tr>
                    <th scope="col" class="px-4 py-3">Gambar &amp; judul</th>
                    <th scope="col" class="px-4 py-3">Posisi</th>
                    <th scope="col" class="px-4 py-3">Link tujuan</th>
                    <th scope="col" class="px-4 py-3">Urutan</th>
                    <th scope="col" class="px-4 py-3">Status</th>
                    <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-200">
                @forelse ($banners as $banner)
                    <tr class="hover:bg-paper/60">
                        <td data-label="Banner" class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <img
                                    src="{{ $banner->image_path }}"
                                    alt="{{ $banner->title }}"
                                    width="80"
                                    height="48"
                                    loading="lazy"
                                    class="h-12 w-20 shrink-0 rounded-md border border-stone-300 object-cover"
                                >
                                <div class="min-w-0">
                                    <p class="font-bold text-ink">{{ $banner->title }}</p>
                                    @if ($banner->badge_text)
                                        <span class="text-xs font-semibold text-magenta-deep">{{ $banner->badge_text }}</span>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td data-label="Posisi" class="px-4 py-3 text-xs font-bold">
                            <span class="inline-flex rounded-md border border-stone-300 px-2 py-0.5 {{ $banner->position === 'hero' ? 'bg-paper text-ink' : 'bg-stone-100 text-stone-700' }}">
                                {{ $banner->position === 'hero' ? 'Banner utama' : 'Kartu promo' }}
                            </span>
                        </td>
                        <td data-label="Link tujuan" class="px-4 py-3 text-xs text-stone-700">{{ $banner->cta_url ?: '-' }}</td>
                        <td data-label="Urutan" class="tabular px-4 py-3 text-xs font-bold text-stone-700">{{ $banner->sort_order }}</td>
                        <td data-label="Status" class="px-4 py-3 text-xs">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 font-bold {{ $banner->is_active ? 'bg-ink text-white' : 'bg-stone-200 text-stone-700' }}">
                                {{ $banner->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td data-actions class="px-4 py-3 text-right">
                            <div class="inline-flex items-center gap-2">
                                <a href="{{ route('admin.banners.edit', $banner) }}" class="inline-flex h-11 items-center rounded-lg border border-ink px-3 text-xs font-bold text-ink hover:bg-ink hover:text-white">Ubah</a>
                                <form
                                    method="POST"
                                    action="{{ route('admin.banners.destroy', $banner) }}"
                                    data-confirm="Hapus banner {{ $banner->title }}?"
                                    data-confirm-title="Hapus banner"
                                    data-confirm-button="Hapus banner"
                                    data-confirm-tone="danger"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex h-11 items-center rounded-lg border border-magenta px-3 text-xs font-bold text-magenta-deep hover:bg-magenta-tint cursor-pointer">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td data-empty colspan="6" class="px-4 py-10 text-center">
                            <p class="text-sm font-bold text-ink">Belum ada banner.</p>
                            <p class="mt-1 text-xs text-stone-600">Tambahkan banner jika ada info atau promo baru yang ingin ditampilkan di beranda.</p>
                            <a href="{{ route('admin.banners.create') }}" class="mt-4 inline-flex h-11 items-center rounded-lg border border-ink px-4 text-xs font-bold text-ink hover:bg-ink hover:text-white">
                                Tambah banner pertama
                            </a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection

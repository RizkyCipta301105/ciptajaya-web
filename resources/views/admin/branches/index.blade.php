@extends('layouts.admin')

@section('title', 'Kelola Cabang')
@section('header', 'Daftar Cabang & Outlet WhatsApp')

@section('content')
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-stone-600">Alamat, jam buka, WhatsApp, dan link peta yang tampil di toko.</p>
        <a href="{{ route('admin.branches.create') }}" class="inline-flex h-11 w-fit shrink-0 items-center rounded-lg bg-magenta px-4 text-sm font-bold text-white hover:bg-magenta-deep">
            Tambah cabang
        </a>
    </div>

    <div class="admin-table-wrapper rounded-lg border border-stone-300 bg-white">
        <table class="admin-responsive-table w-full border-collapse text-left text-sm">
            <thead class="border-b-2 border-ink bg-paper text-xs font-bold text-stone-700">
                <tr>
                    <th scope="col" class="px-4 py-3">Cabang</th>
                    <th scope="col" class="px-4 py-3">Alamat</th>
                    <th scope="col" class="px-4 py-3">WhatsApp &amp; telepon</th>
                    <th scope="col" class="px-4 py-3">Status</th>
                    <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-200">
                @forelse ($branches as $branch)
                    <tr class="hover:bg-paper/60">
                        <td data-label="Cabang" class="px-4 py-3">
                            <p class="font-bold text-ink">{{ $branch->name }}</p>
                            <p class="text-xs text-stone-600">
                                {{ $branch->city }}
                                @if ($branch->is_main)
                                    <span class="font-bold text-ink">, Cabang utama</span>
                                @endif
                            </p>
                        </td>
                        <td data-label="Alamat" class="px-4 py-3 text-xs text-stone-700">
                            <p>{{ $branch->address }}</p>
                            @if ($branch->google_maps_url)
                                <a href="{{ $branch->google_maps_url }}" target="_blank" rel="noopener noreferrer" class="mt-1 inline-flex min-h-11 items-center font-bold text-ink underline underline-offset-2 hover:text-magenta">
                                    Buka Maps<span class="sr-only"> {{ $branch->name }} (tab baru)</span>
                                </a>
                            @endif
                        </td>
                        <td data-label="Kontak" class="px-4 py-3 text-xs">
                            <p class="tabular font-bold text-ink">WA: {{ $branch->whatsapp }}</p>
                            <p class="tabular text-stone-600">Telp: {{ $branch->phone }}</p>
                        </td>
                        <td data-label="Status" class="px-4 py-3 text-xs">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 font-bold {{ $branch->is_active ? 'bg-ink text-white' : 'bg-stone-200 text-stone-700' }}">
                                {{ $branch->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td data-actions class="px-4 py-3 text-right">
                            <div class="inline-flex items-center gap-2">
                                <a href="{{ route('admin.branches.edit', $branch) }}" class="inline-flex h-11 items-center rounded-lg border border-ink px-3 text-xs font-bold text-ink hover:bg-ink hover:text-white">Ubah</a>
                                <form
                                    method="POST"
                                    action="{{ route('admin.branches.destroy', $branch) }}"
                                    data-confirm="Hapus cabang {{ $branch->name }}? Data cabang yang dihapus tidak bisa dikembalikan."
                                    data-confirm-title="Hapus cabang"
                                    data-confirm-button="Hapus cabang"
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
                        <td data-empty colspan="5" class="px-4 py-10 text-center">
                            <p class="text-sm font-bold text-ink">Belum ada cabang.</p>
                            <p class="mt-1 text-xs text-stone-600">Tambahkan minimal satu cabang agar alamat dan nomor WhatsApp toko tampil di storefront.</p>
                            <a href="{{ route('admin.branches.create') }}" class="mt-4 inline-flex h-11 items-center rounded-lg border border-ink px-4 text-xs font-bold text-ink hover:bg-ink hover:text-white">
                                Tambah cabang pertama
                            </a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection

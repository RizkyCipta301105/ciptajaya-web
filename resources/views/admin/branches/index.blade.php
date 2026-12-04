@extends('layouts.admin')

@section('title', 'Kelola Cabang')
@section('header', 'Daftar Cabang & Outlet WhatsApp')

@section('content')
    <div class="mb-4 flex justify-end">
        <a href="{{ route('admin.branches.create') }}" class="rounded-xl bg-magenta px-4 py-2 text-xs font-bold text-white hover:bg-magenta-deep">
            + Tambah Cabang
        </a>
    </div>

    <div class="overflow-x-auto rounded-2xl border border-stone-200 bg-white shadow-2xs">
        <table class="w-full border-collapse text-left text-sm">
            <thead class="border-b border-stone-200 bg-stone-50 text-xs font-bold uppercase text-stone-600">
                <tr>
                    <th class="px-4 py-3">Cabang</th>
                    <th class="px-4 py-3">Alamat</th>
                    <th class="px-4 py-3">WhatsApp &amp; Telepon</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse ($branches as $branch)
                    <tr class="hover:bg-stone-50/70">
                        <td class="px-4 py-3">
                            <p class="font-bold text-stone-900">{{ $branch->name }}</p>
                            <p class="text-xs text-stone-500">{{ $branch->city }} @if ($branch->is_main) &bull; <strong class="text-ink">Cabang Utama</strong> @endif</p>
                        </td>
                        <td class="px-4 py-3 text-xs text-stone-600">{{ $branch->address }}</td>
                        <td class="px-4 py-3 text-xs">
                            <p class="font-bold text-emerald-700">WA: {{ $branch->whatsapp }}</p>
                            <p class="text-stone-500">Telp: {{ $branch->phone }}</p>
                        </td>
                        <td class="px-4 py-3 text-xs">
                            <span class="rounded-full px-2.5 py-0.5 font-bold {{ $branch->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-stone-100 text-stone-500' }}">
                                {{ $branch->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="inline-flex items-center gap-2">
                                <a href="{{ route('admin.branches.edit', $branch) }}" class="rounded-lg border border-ink px-3 py-1 text-xs font-bold text-ink hover:bg-ink hover:text-white">Edit</a>
                                <form method="POST" action="{{ route('admin.branches.destroy', $branch) }}" onsubmit="return confirm('Hapus cabang ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-rose-200 px-2.5 py-1 text-xs font-bold text-magenta hover:bg-rose-50 cursor-pointer">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-sm text-stone-500">Belum ada cabang.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection

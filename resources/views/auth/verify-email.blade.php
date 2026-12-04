<x-guest-layout>
    <div class="mb-4">
        <h1 class="text-xl font-bold text-stone-900">Verifikasi Email Anda</h1>
        <p class="mt-2 text-sm text-stone-600">
            Terima kasih telah mendaftar! Silakan klik tautan verifikasi yang baru saja kami kirim ke email Anda untuk mengaktifkan akun sepenuhnya.
        </p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm font-medium text-emerald-700">
            Tautan verifikasi baru telah dikirim ke alamat email Anda.
        </div>
    @endif

    <div class="mt-5 flex items-center justify-between gap-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="rounded-lg bg-ink px-4 py-2 text-sm font-semibold text-white transition hover:bg-ink-deep cursor-pointer">
                Kirim Ulang Email Verifikasi
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="text-sm font-medium text-stone-600 underline hover:text-stone-900 cursor-pointer">
                Keluar
            </button>
        </form>
    </div>
</x-guest-layout>

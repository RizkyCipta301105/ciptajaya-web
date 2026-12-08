{{-- Pengingat verifikasi email. Tidak wajib untuk pesan, tapi dibutuhkan untuk reset kata sandi dan receipt. --}}
@auth
    @unless (auth()->user()->hasVerifiedEmail())
        <section aria-labelledby="verify-reminder-heading" class="mb-5 rounded-xl border border-stone-400 bg-white p-4 text-sm text-ink">
            <h2 id="verify-reminder-heading" class="font-bold">Email kamu belum diverifikasi</h2>
            <p class="mt-1 break-words text-stone-700">
                Pesanan tetap bisa dibuat. Verifikasi {{ auth()->user()->email }} supaya bisa reset kata sandi kalau lupa dan menerima receipt lewat email.
                Cek juga folder Spam.
            </p>
            @if (session('status') === 'verification-link-sent')
                <p role="status" class="mt-2 font-semibold text-ink">Link verifikasi baru sudah dikirim.</p>
            @else
                <form method="POST" action="{{ route('verification.send') }}" class="mt-3">
                    @csrf
                    <button type="submit" class="inline-flex h-11 items-center rounded-lg border border-ink px-4 text-sm font-bold text-ink hover:bg-ink hover:text-white cursor-pointer">
                        Kirim ulang link verifikasi
                    </button>
                </form>
            @endif
        </section>
    @endunless
@endauth

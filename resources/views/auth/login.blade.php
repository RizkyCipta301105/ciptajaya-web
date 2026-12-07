<x-guest-layout>
    <div class="mb-5">
        <h1 class="text-xl font-bold text-stone-900">Masuk ke Akun Anda</h1>
        <p class="mt-1 text-sm text-stone-600">Gunakan email dan kata sandi yang terdaftar.</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input
                id="email"
                class="mt-1 block w-full"
                type="email"
                name="email"
                :value="old('email')"
                required
                autofocus
                autocomplete="username"
                spellcheck="false"
                enterkeyhint="next"
                placeholder="nama@email.com"
            />
            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <div x-data="{ show: false }">
            <div class="flex items-center justify-between">
                <x-input-label for="password" value="Kata Sandi" />
                @if (Route::has('password.request'))
                    <a class="inline-flex min-h-11 items-center text-xs font-medium text-ink hover:underline" href="{{ route('password.request') }}">
                        Lupa kata sandi?
                    </a>
                @endif
            </div>

            <div class="relative mt-1">
                <x-text-input
                    id="password"
                    class="block w-full pr-16"
                    x-bind:type="show ? 'text' : 'password'"
                    name="password"
                    required
                    autocomplete="current-password"
                    enterkeyhint="done"
                />
                <button
                    type="button"
                    @click="show = !show"
                    class="absolute inset-y-0 right-0 h-11 rounded-r-lg px-3 text-xs font-medium text-stone-600 hover:bg-stone-100 cursor-pointer"
                    x-bind:aria-pressed="show.toString()"
                ><span x-text="show ? 'Tutup' : 'Lihat'">Lihat</span><span class="sr-only"> kata sandi</span></button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        <label for="remember_me" class="inline-flex min-h-11 items-center gap-2 text-sm text-stone-600">
            <input id="remember_me" type="checkbox" class="h-4 w-4 rounded border-stone-500 text-ink focus:ring-ink" name="remember">
            Ingat saya
        </label>

        <button type="submit" class="h-11 w-full rounded-lg bg-ink px-4 text-sm font-semibold text-white transition hover:bg-ink-deep cursor-pointer">
            Masuk
        </button>

        <p class="pt-2 text-center text-sm text-stone-600">
            Belum punya akun?
            <a href="{{ route('register') }}" class="inline-flex min-h-11 items-center font-semibold text-magenta hover:underline">Daftar sekarang</a>
        </p>
    </form>
</x-guest-layout>

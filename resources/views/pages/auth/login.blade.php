<x-layouts::auth :title="__('Masuk - PetMarket')">
    <div class="flex flex-col gap-6">
        <!-- Header Judul -->
        <div class="text-center">
            <h1 class="text-2xl font-extrabold tracking-tight text-zinc-900">
                Selamat Datang Kembali!
            </h1>
            <p class="mt-1.5 text-sm font-medium text-zinc-600">
                Masuk ke akun PetMarket kamu
            </p>
        </div>

        <x-auth-session-status class="text-center" :status="session('status')" />

        @if (session('auth_notice'))
            <div role="status" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-800">
                {{ session('auth_notice') }}
            </div>
        @endif

        <x-passkey-verify />

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-4">
            @csrf

            @if (request()->filled('redirect'))
                <input
                    type="hidden"
                    name="redirect"
                    value="{{ request()->query('redirect') }}"
                >
            @endif

            <!-- Email -->
            <div>
                <label for="email" class="mb-1.5 block text-xs font-medium text-zinc-800">
                    Email
                </label>
                <input
                    id="email"
                    name="email"
                    value="{{ old('email') }}"
                    type="email"
                    required
                    autofocus
                    autocomplete="email"
                    placeholder="Exemple@gmail.com"
                    class="w-full rounded-lg border border-zinc-400 bg-white px-3.5 py-2.5 text-sm text-zinc-900 placeholder-zinc-400 transition focus:border-[#2D1B18] focus:ring-2 focus:ring-[#2D1B18]/15 focus:outline-none"
                >
                @error('email')
                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Password + Lupa Kata Sandi -->
            <div>
                <label for="password" class="mb-1.5 block text-xs font-medium text-zinc-800">
                    Password
                </label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    autocomplete="current-password"
                    placeholder="••••••••"
                    class="w-full rounded-lg border border-zinc-400 bg-white px-3.5 py-2.5 text-sm text-zinc-900 placeholder-zinc-400 transition focus:border-[#2D1B18] focus:ring-2 focus:ring-[#2D1B18]/15 focus:outline-none"
                >
                @error('password')
                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror

                <div class="mt-1.5 flex items-center justify-between">
                    <label class="inline-flex cursor-pointer items-center gap-1.5 text-[11px] text-zinc-500">
                        <input
                            type="checkbox"
                            name="remember"
                            {{ old('remember') ? 'checked' : '' }}
                            class="h-3.5 w-3.5 rounded border-zinc-300 text-[#2D1B18] focus:ring-[#2D1B18]"
                        >
                        <span>Ingat saya</span>
                    </label>

                    @if (Route::has('password.request'))
                        <a
                            href="{{ route('password.request') }}"
                            wire:navigate
                            class="text-[11px] font-medium text-zinc-500 transition hover:text-[#2D1B18] hover:underline"
                        >
                            Lupa kata sandi?
                        </a>
                    @endif
                </div>
            </div>

            <!-- Tombol Masuk -->
            <div class="pt-2 text-center">
                <button
                    type="submit"
                    data-test="login-button"
                    class="mx-auto w-56 rounded-md bg-[#2D1B18] px-6 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-[#3f2622] active:scale-95"
                >
                    Masuk
                </button>
            </div>
        </form>

        <!-- Link Daftar -->
        <div class="text-center text-xs text-zinc-600">
            <span>Belum punya akun?</span>
            <a
                href="{{ route('register') }}"
                wire:navigate
                class="font-bold text-zinc-900 transition hover:text-[#2D1B18] hover:underline"
            >
                Daftar sekarang
            </a>
        </div>
    </div>
</x-layouts::auth>
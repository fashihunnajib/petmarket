<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-[#FAFAFA] text-zinc-900 antialiased">
        <div class="grid min-h-svh grid-cols-1 lg:grid-cols-2">
            <!-- Sisi Kiri: Ilustrasi Hewan Full-Height -->
            <div class="relative hidden overflow-hidden bg-[#F7E8D8] lg:block">
                <img
                    src="{{ asset('auth-pets.png') }}"
                    alt="Ilustrasi Hewan Peliharaan PetMarket"
                    class="h-full w-full object-cover object-center"
                >
            </div>

            <!-- Sisi Kanan: Area Form Putih Bersih -->
            <div class="relative flex flex-col justify-between bg-[#FAFAFA] px-6 py-8 sm:px-12">
                <!-- Tombol Kembali di Pojok Kanan Atas -->
                <div class="flex justify-end">
                    <a
                        href="{{ route('home') }}"
                        wire:navigate
                        class="inline-flex items-center justify-center rounded-md bg-[#2D1B18] px-5 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-[#3f2622] active:scale-95"
                    >
                        Kembali
                    </a>
                </div>

                <!-- Konten Form Tengah -->
                <div class="mx-auto my-auto flex w-full max-w-[380px] flex-col justify-center py-6">
                    {{ $slot }}
                </div>

                <!-- Spacer Bawah agar Form Seimbang di Tengah -->
                <div class="h-4"></div>
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
@extends('layouts.app')

@section('title', 'Pengaturan Akun - FFA Analytics')
@section('header', 'Kelola Akun Saya')
@section('subheader', 'Informasi profil dan pengaturan keamanan akun Anda')

@section('content')
    @php $isPlayerRole = auth()->user()->role === 'Pemain'; @endphp
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-5 lg:gap-5">
        <section class="rounded-2xl border border-slate-200 bg-white {{ $isPlayerRole ? 'p-6' : 'p-8' }} shadow-sm lg:col-span-1">
            <div class="flex flex-col items-center text-center">
                <div class="flex h-20 w-20 items-center justify-center rounded-full {{ $isPlayerRole ? 'bg-blue-100 text-blue-700 lg:bg-slate-100 lg:text-slate-500' : 'bg-slate-100 text-slate-500' }} text-3xl font-semibold">
                    {{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                </div>
                <h3 class="mt-4 text-base font-bold text-slate-800">{{ auth()->user()->name }}</h3>
                <p class="mt-1 break-all text-sm text-slate-500">{{ auth()->user()->email }}</p>
                <span class="mt-3 rounded-full border border-blue-200 bg-blue-50 px-3 py-1 text-xs font-medium text-blue-600">
                    {{ auth()->user()->role }}
                </span>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white {{ $isPlayerRole ? 'p-5 lg:p-6' : 'p-6' }} shadow-sm lg:col-span-4">
            <div class="flex items-center gap-3">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-50 text-blue-600 {{ $isPlayerRole ? 'lg:hidden' : '' }}"><i data-lucide="shield-check" class="h-4 w-4"></i></span>
                <div>
                    <h3 class="text-sm font-bold text-slate-800">Pengaturan Password</h3>
                    @if($isPlayerRole)<p class="mt-1 text-[11px] text-slate-400 lg:hidden">Perbarui kata sandi untuk menjaga keamanan akun.</p>@endif
                </div>
            </div>

            @if(session('success'))
                <div role="status" class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                    {{ session('success') }}
                </div>
            @endif

            <form action="{{ route('password.update') }}" method="POST" class="mt-5 space-y-4">
                @csrf

                @foreach([
                    'current_password' => 'Password Saat Ini',
                    'new_password' => 'Password Baru',
                    'new_password_confirmation' => 'Konfirmasi Password Baru',
                ] as $field => $label)
                    <div>
                        <label for="{{ $field }}" class="mb-2 block text-xs font-semibold text-slate-700">{{ $label }}</label>
                        <div class="relative">
                            <input
                                id="{{ $field }}"
                                name="{{ $field }}"
                                type="password"
                                @if($field === 'new_password') minlength="8" @endif
                                required
                                autocomplete="{{ $field === 'current_password' ? 'current-password' : 'new-password' }}"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 {{ $isPlayerRole ? 'py-3.5 text-base sm:py-2.5 sm:text-sm' : 'py-2.5 text-sm' }} pr-11 text-slate-800 outline-none transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-100 @error($field) border-rose-400 @enderror"
                            >
                            <button
                                type="button"
                                class="password-toggle absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-600"
                                data-target="{{ $field }}"
                                aria-label="Tampilkan {{ strtolower($label) }}"
                                aria-pressed="false"
                            >
                                <i data-lucide="eye" class="h-4 w-4"></i>
                            </button>
                        </div>
                        @error($field)
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach

                <div class="flex justify-end pt-1">
                    <button type="submit" class="{{ $isPlayerRole ? 'w-full lg:w-auto' : '' }} rounded-xl bg-blue-600 px-5 py-3 lg:py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-300 focus:ring-offset-2">
                        Perbarui Password
                    </button>
                </div>
            </form>
        </section>
    </div>

    @if($isPlayerRole)
        <section class="mt-4 rounded-2xl border border-rose-100 bg-white p-5 shadow-sm lg:hidden">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-rose-50 text-rose-600"><i data-lucide="log-out" class="h-5 w-5"></i></span>
                <div class="flex-1">
                    <h3 class="text-sm font-bold text-slate-800">Keluar Sistem</h3>
                    <p class="mt-1 text-[11px] text-slate-500">Akhiri sesi akun Anda di perangkat ini.</p>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="mt-4">
                @csrf
                <button type="submit" class="w-full rounded-xl border border-rose-200 py-3 text-xs font-bold text-rose-600 transition hover:bg-rose-50">Keluar dari Akun</button>
            </form>
        </section>
    @endif

    <script>
        document.querySelectorAll('.password-toggle').forEach((button) => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.dataset.target);
                const visible = input.type === 'password';
                input.type = visible ? 'text' : 'password';
                button.setAttribute('aria-pressed', String(visible));
                button.setAttribute('aria-label', `${visible ? 'Sembunyikan' : 'Tampilkan'} password`);
                button.innerHTML = `<i data-lucide="${visible ? 'eye-off' : 'eye'}" class="h-4 w-4"></i>`;
                if (window.lucide) lucide.createIcons();
            });
        });
    </script>
@endsection

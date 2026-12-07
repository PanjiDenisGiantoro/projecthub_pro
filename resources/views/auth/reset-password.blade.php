@extends('auth.layouts.simple')

@section('title', 'Reset Password')

@section('content')
    <div class="lgn-avatar">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1 1 21.75 8.25Z"/></svg>
    </div>

    <h1 class="text-2xl font-semibold text-gray-900">Buat Password Baru</h1>
    <p class="text-sm text-gray-500 mt-1.5 mb-6 leading-relaxed">Masukkan password baru untuk akun Anda.</p>

    @if($errors->has('email'))
        <div class="mb-4 bg-red-50 border border-red-200 text-red-700 rounded-lg px-3 py-2.5 text-sm">
            {{ $errors->first('email') }}
            <a href="{{ route('password.request') }}" class="font-semibold underline">Minta link baru</a>
        </div>
    @endif

    <form method="POST" action="{{ route('password.update') }}"
          x-data="{ showPassword: false }"
          @submit="submitting = true">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="mb-4">
            <label for="email" class="lgn-label">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email', $email) }}" required
                   placeholder="nama@perusahaan.com"
                   class="lgn-input @error('email') is-invalid @enderror">
        </div>

        <div class="mb-4">
            <label for="password" class="lgn-label">Password Baru</label>
            <div class="relative">
                <input :type="showPassword ? 'text' : 'password'" id="password" name="password" required autofocus
                       autocomplete="new-password" placeholder="Masukkan password baru"
                       style="padding-right:38px" class="lgn-input @error('password') is-invalid @enderror">
                <button type="button" @click="showPassword = !showPassword" tabindex="-1"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                    <svg x-show="!showPassword" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    <svg x-show="showPassword" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a10.025 10.025 0 012.132-3.592m3.213-2.05A9.958 9.958 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.965 9.965 0 01-1.563 3.029m-5.858.908a3 3 0 11-4.243-4.243M3 3l18 18"/>
                    </svg>
                </button>
            </div>
            @error('password')
                <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
            @enderror
            <p class="lgn-hint">Minimal 8 karakter, mengandung huruf besar, huruf kecil, angka, dan simbol.</p>
        </div>

        <div class="mb-5">
            <label for="password_confirmation" class="lgn-label">Konfirmasi Password Baru</label>
            <input :type="showPassword ? 'text' : 'password'" id="password_confirmation" name="password_confirmation" required
                   autocomplete="new-password" placeholder="Ulangi password baru" class="lgn-input">
        </div>

        <button type="submit" :disabled="submitting"
                class="fl-btn-primary w-full h-11 rounded-lg bg-blue-600 text-white font-medium text-sm flex items-center justify-center gap-2 disabled:opacity-80">
            <svg x-show="submitting" x-cloak class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
            </svg>
            <span x-text="submitting ? 'Menyimpan...' : 'Simpan Password Baru'"></span>
        </button>
    </form>
@endsection

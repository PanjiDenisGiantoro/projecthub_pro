@extends('auth.layouts.simple')

@section('title', 'Lupa Password')

@section('content')
    <div class="lgn-avatar">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/></svg>
    </div>

    <h1 class="text-2xl font-semibold text-gray-900">Lupa Password?</h1>
    <p class="text-sm text-gray-500 mt-1.5 mb-6 leading-relaxed">Masukkan email akun Anda. Kami akan mengirim link untuk membuat password baru.</p>

    @if(session('status'))
        <div class="mb-4 bg-blue-50 border border-blue-200 text-blue-700 rounded-lg px-3 py-2.5 text-sm">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" @submit="submitting = true">
        @csrf

        <div class="mb-5">
            <label for="email" class="lgn-label">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                   placeholder="nama@perusahaan.com"
                   class="lgn-input @error('email') is-invalid @enderror">
            @error('email')
                <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" :disabled="submitting"
                class="fl-btn-primary w-full h-11 rounded-lg bg-blue-600 text-white font-medium text-sm flex items-center justify-center gap-2 disabled:opacity-80">
            <svg x-show="submitting" x-cloak class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
            </svg>
            <span x-text="submitting ? 'Mengirim...' : 'Kirim Link Reset'"></span>
        </button>
    </form>
@endsection

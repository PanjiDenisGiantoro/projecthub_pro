<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Daftar — Flovig</title>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif; }
        [x-cloak] { display: none !important; }
    </style>
</head>
@php
    $registerTiers = $tiers->where('cta_type', 'register');
    $contactTiers  = $tiers->where('cta_type', '!=', 'register');
    $maxYearlySaving = $registerTiers->map(fn ($t) => $t->yearlySavingPercent())->max() ?? 0;
    $inputCls      = 'w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent';
@endphp
<body class="min-h-screen bg-slate-50 px-4 py-10 text-slate-900">

<div class="w-full max-w-[1160px] mx-auto" x-data="registerForm()">
    {{-- Header --}}
    <div class="text-center mb-10">
        <a href="/" class="inline-flex items-center mb-5">
            <img src="{{ asset('flovig_logo.png') }}" alt="Flovig" class="h-9 w-auto object-contain">
        </a>
        <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-slate-900">Buat akun baru</h1>
        <p class="text-slate-500 text-base mt-2">Coba gratis 14 hari dengan paket Basic, tanpa kartu kredit. Upgrade kapan saja.</p>
    </div>

    @if(session('status'))
        <div class="mb-5 bg-blue-50 border border-blue-200 text-blue-700 rounded-xl px-4 py-3 text-sm">
            {{ session('status') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mb-5 bg-red-50 border border-red-200 text-red-700 rounded-xl px-4 py-3 text-sm">
            <ul class="space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('register.post') }}" novalidate data-fv @submit="submitting = true">
        @csrf
        <input type="hidden" name="plan" x-model="plan">
        <input type="hidden" name="cycle" x-model="cycle">
        <input type="hidden" name="users" :value="clampedUsers">
        <template x-if="plan === 'custom'">
            <div>
                <input type="hidden" name="custom_users" :value="clampedUsers">
                <input type="hidden" name="custom_storage_gb" :value="customStorageGb">
                <input type="hidden" name="custom_projects" :value="custom.unlimited ? '' : custom.projects">
                <input type="hidden" name="custom_unlimited_projects" :value="custom.unlimited ? 1 : 0">
            </div>
        </template>
        <input type="hidden" name="promo_code" :value="isPaid && codePromo ? codePromo.code : ''">

        {{-- ── 1. Pilih paket ─────────────────────────────────────────── --}}
        <section class="mb-6">
            <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 mb-5">
                <div>
                    <h2 class="text-xl font-bold text-slate-900"><span class="text-blue-600">1.</span> Pilih paket</h2>
                    <p class="text-sm text-slate-500 mt-0.5">Harga per user, belum termasuk PPN {{ $ppnRate ? \App\Models\PpnRate::formatRate($ppnRate->rate) : '' }}.</p>
                </div>
                @include('billing._cycle-toggle', ['maxSaving' => $maxYearlySaving])
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach($registerTiers as $tier)
                    <button type="button" @click="plan = '{{ $tier->slug }}'"
                            class="relative flex flex-col text-left rounded-2xl border-2 p-5 transition-all"
                            :class="plan === '{{ $tier->slug }}' ? 'border-blue-600 bg-blue-50/50 shadow-sm' : 'border-slate-200 bg-white hover:border-slate-300'">
                        @if($tier->is_popular)
                            <span class="absolute -top-2.5 left-6 bg-blue-600 text-white text-[10px] font-semibold px-2 py-0.5 rounded-full">Paling Populer</span>
                        @endif
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="text-lg font-bold text-slate-900">{{ $tier->name }}</p>
                                <p class="text-sm text-slate-500">{{ $tier->tagline }}</p>
                            </div>
                            <span class="mt-1 w-5 h-5 shrink-0 rounded-full border-2 flex items-center justify-center"
                                  :class="plan === '{{ $tier->slug }}' ? 'border-blue-600 bg-blue-600' : 'border-slate-300'">
                                <svg x-show="plan === '{{ $tier->slug }}'" class="w-3 h-3 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                </svg>
                            </span>
                        </div>

                        <div class="mt-5">
                            @if($tier->price > 0)
                                <p class="text-3xl font-extrabold tracking-tight text-slate-900" x-text="rp(cycle === 'yearly' ? {{ $tier->pricePerUser('yearly') * 12 }} : {{ $tier->price }})">{{ $tier::rupiah($tier->price) }}</p>
                                <p class="text-xs text-slate-500 mt-0.5" x-text="cycle === 'yearly' ? '/ user / tahun' : '/ user / bulan'">/ user / bulan</p>
                                @if($tier->yearlySavingPercent())
                                    <p class="text-xs font-semibold text-emerald-600 mt-1"
                                       x-text="cycle === 'yearly' ? 'Hemat {{ $tier->yearlySavingPercent() }}% dibanding bulanan' : 'Hemat {{ $tier->yearlySavingPercent() }}% bila tahunan'">Hemat {{ $tier->yearlySavingPercent() }}% bila tahunan</p>
                                @endif
                            @else
                                <p class="text-3xl font-extrabold tracking-tight text-slate-900">{{ $tier->priceDisplay() }}</p>
                                <p class="text-xs text-slate-500 mt-0.5">selama {{ $tier->price_period }}</p>
                                <p class="text-xs font-semibold text-emerald-600 mt-1">Tanpa kartu kredit</p>
                            @endif
                        </div>

                        @include('billing._quota', ['package' => $tier])
                        @include('billing._features', ['package' => $tier])
                    </button>
                @endforeach
            </div>

            @include('billing._range-style')
            {{-- ── Paket Custom: atur sendiri user, storage & project, harga dihitung & langsung bayar ── --}}
            @if($customData)
            <div class="mt-4 rounded-2xl border-2 bg-white px-6 py-5 transition-colors"
                 :class="plan === 'custom' ? 'border-blue-600 bg-blue-50/50' : 'border-slate-200'">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <p class="text-base font-bold text-slate-900">Custom <span class="font-normal text-slate-500">· atur sendiri jumlah user, storage & project</span></p>
                        <p class="text-sm text-slate-500 mt-0.5">
                            Mulai {{ \App\Models\Package::rupiah($customData['price']) }} / user / bulan · termasuk {{ $customData['included_gb'] }} GB & {{ $customData['included_projects'] }} project
                            @if($customTemplate->support_label) · {{ \App\Models\Package::lowerLabel($customTemplate->support_label) }}@endif
                        </p>
                    </div>
                    <button type="button" @click="plan === 'custom' ? (plan = 'free') : selectCustom()"
                            class="shrink-0 px-5 py-2.5 rounded-xl border text-sm font-semibold transition-colors"
                            :class="plan === 'custom' ? 'border-blue-600 bg-blue-600 text-white hover:bg-blue-700' : 'border-blue-600 text-blue-600 hover:bg-blue-50'"
                            x-text="plan === 'custom' ? 'Custom dipilih' : 'Pilih Custom'">Pilih Custom</button>
                </div>

                <div x-show="plan === 'custom'" x-cloak>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-5">
                        <div class="rounded-xl border border-slate-200 bg-white p-4">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold text-slate-600 uppercase tracking-wide">User</span>
                                <span class="font-bold text-blue-700 bg-blue-50 rounded-full px-2.5 py-0.5" x-text="customUsers.toLocaleString('id-ID') + ' user'"></span>
                            </div>
                            <input type="range" :value="customUsers" @input="selectCustom(); setUsers($event.target.value)"
                                   :min="tiers.custom.min" :max="tiers.custom.max" step="1" class="range-slider mt-4 mb-2" :style="`--p:${((tiers.custom.max) - (tiers.custom.min)) > 0 ? ((customUsers) - (tiers.custom.min)) / ((tiers.custom.max) - (tiers.custom.min)) * 100 : 0}%`">
                            <div class="flex justify-between text-[11px] text-slate-400"><span x-text="tiers.custom.min"></span><span x-text="tiers.custom.max"></span></div>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-white p-4">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold text-slate-600 uppercase tracking-wide">Storage</span>
                                <span class="font-bold text-blue-700 bg-blue-50 rounded-full px-2.5 py-0.5" x-text="fmtGb(customStorageGb)"></span>
                            </div>
                            <input type="range" x-model.number="custom.storageIdx" min="0" :max="custom.storage_steps.length - 1" step="1" class="range-slider mt-4 mb-2" :style="`--p:${((custom.storage_steps.length - 1) - (0)) > 0 ? ((custom.storageIdx) - (0)) / ((custom.storage_steps.length - 1) - (0)) * 100 : 0}%`">
                            <div class="flex justify-between text-[11px] text-slate-400">
                                <span x-text="fmtGb(custom.storage_steps[0]) + ' (termasuk)'"></span>
                                <span x-text="fmtGb(custom.storage_steps[custom.storage_steps.length - 1])"></span>
                            </div>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-white p-4">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold text-slate-600 uppercase tracking-wide">Project</span>
                                <span class="font-bold text-blue-700 bg-blue-50 rounded-full px-2.5 py-0.5" x-text="custom.unlimited ? 'Unlimited' : custom.projects + ' project'"></span>
                            </div>
                            <input type="range" x-model.number="custom.projects" :min="custom.included_projects" :max="custom.max_projects" step="1"
                                   :disabled="custom.unlimited" class="range-slider mt-4 mb-2" :class="custom.unlimited ? 'opacity-40' : ''" :style="`--p:${((custom.max_projects) - (custom.included_projects)) > 0 ? ((custom.unlimited ? custom.max_projects : custom.projects) - (custom.included_projects)) / ((custom.max_projects) - (custom.included_projects)) * 100 : 0}%`">
                            <div class="flex justify-between items-center text-[11px] text-slate-400">
                                <span x-text="custom.included_projects + ' (termasuk)'"></span>
                                <label class="inline-flex items-center gap-1.5 text-slate-600 cursor-pointer">
                                    <input type="checkbox" x-model="custom.unlimited" class="accent-blue-600"> Unlimited
                                </label>
                            </div>
                        </div>
                    </div>
                    {{-- Estimasi bulanan (sama dengan /billing/renew) --}}
                    <div class="mt-5 grid grid-cols-1 lg:grid-cols-5 gap-5 items-end">
                        <div class="lg:col-span-3 rounded-xl bg-slate-50 border border-slate-100 p-4 text-sm space-y-1.5">
                            <p class="text-xs font-medium text-slate-500 mb-1">Estimasi bulanan</p>
                            <div class="flex justify-between gap-3 text-slate-500">
                                <span x-text="rp(custom.price) + ' × ' + customUsers + ' user'"></span>
                                <span class="text-slate-800 whitespace-nowrap" x-text="rp(custom.price * customUsers)"></span>
                            </div>
                            <div class="flex justify-between gap-3 text-slate-500">
                                <span>Tambahan storage & project</span>
                                <span class="text-slate-800 whitespace-nowrap" x-text="rp(customAddon.monthly)"></span>
                            </div>
                            <div class="flex justify-between text-slate-500" x-show="ppnRate > 0">
                                <span x-text="'PPN ' + ppnRate + '%'"></span>
                                <span class="text-slate-800" x-text="rp(Math.round(customMonthly * ppnRate / 100))"></span>
                            </div>
                            <div class="flex justify-between font-bold text-slate-900 border-t border-slate-200 pt-2 mt-1 text-base">
                                <span>Total / bulan</span>
                                <span x-text="rp(customMonthly + Math.round(customMonthly * ppnRate / 100))"></span>
                            </div>
                            <p class="text-[11px] text-slate-400">Tahunan & promo dihitung di Ringkasan. Biaya layanan dipilih di halaman pembayaran.</p>
                        </div>
                        @if($customTemplate->extraFeatures()->isNotEmpty())
                            <p class="lg:col-span-2 text-sm text-slate-500">Termasuk {{ $customTemplate->extraFeaturesSentence() }}.</p>
                        @endif
                    </div>
                </div>
            </div>
            @endif

            {{-- Paket contact-sales (mis. Enterprise) — tidak bisa dipilih langsung --}}
            @foreach($contactTiers as $tier)
                @include('billing._enterprise-banner', ['package' => $tier])
            @endforeach
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-5 gap-6 items-start">
            {{-- ── 2. Data akun ─────────────────────────────────────────── --}}
            <section class="lg:col-span-3 bg-white rounded-2xl border border-slate-200 p-6 sm:p-7 space-y-5">
                <div>
                    <h2 class="text-xl font-bold text-slate-900"><span class="text-blue-600">2.</span> Data akun</h2>
                    <p class="text-sm text-slate-500 mt-0.5">Akun ini menjadi admin perusahaan Anda.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="name" class="block text-sm font-semibold text-slate-800 mb-1.5">Nama lengkap</label>
                        <input type="text" id="name" name="name" value="{{ old('name', $prefillName) }}" required autofocus autocomplete="name"
                               data-fv-label="Nama lengkap"
                               placeholder="Budi Santoso" class="{{ $inputCls }} @error('name') fv-invalid @enderror">
                        <p class="fv-error" data-fv-error="name">@error('name'){{ $message }}@enderror</p>
                        <p class="fv-hint">Nama Anda sebagai admin perusahaan, tampil di profil & aktivitas tim.</p>
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-semibold text-slate-800 mb-1.5">Email kerja</label>
                        <input type="email" id="email" name="email" value="{{ old('email', $prefillEmail) }}" required autocomplete="email"
                               data-fv-label="Email kerja"
                               placeholder="budi@perusahaan.com" class="{{ $inputCls }} @error('email') fv-invalid @enderror">
                        <p class="fv-error" data-fv-error="email">@error('email'){{ $message }}@enderror</p>
                        <p class="fv-hint">Dipakai untuk login, verifikasi akun, dan menerima tagihan.</p>
                    </div>
                </div>

                <div>
                    <label for="company_name" class="block text-sm font-semibold text-slate-800 mb-1.5">Nama perusahaan</label>
                    <input type="text" id="company_name" name="company_name" value="{{ old('company_name') }}" required autocomplete="organization"
                           data-fv-label="Nama perusahaan"
                           placeholder="PT Maju Bersama" class="{{ $inputCls }} @error('company_name') fv-invalid @enderror">
                    <p class="fv-error" data-fv-error="company_name">@error('company_name'){{ $message }}@enderror</p>
                    <p class="fv-hint">Nama organisasi Anda di Flovig. Harus unik, belum pernah didaftarkan.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="password" class="block text-sm font-semibold text-slate-800 mb-1.5">Password</label>
                        <div class="relative">
                            <input :type="showPassword ? 'text' : 'password'" id="password" name="password" required minlength="8" autocomplete="new-password"
                                   data-fv-label="Password" data-fv-strong
                                   placeholder="Minimal 8 karakter" class="{{ $inputCls }} pr-11 @error('password') fv-invalid @enderror">
                            <button type="button" @click="showPassword = !showPassword" tabindex="-1"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                                <svg x-show="!showPassword" class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                <svg x-show="showPassword" x-cloak class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a10.025 10.025 0 012.132-3.592m3.213-2.05A9.958 9.958 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.965 9.965 0 01-1.563 3.029m-5.858.908a3 3 0 11-4.243-4.243M3 3l18 18"/>
                                </svg>
                            </button>
                        </div>
                        <p class="fv-error" data-fv-error="password">@error('password'){{ $message }}@enderror</p>
                        <x-password-strength name="password" compact />
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-sm font-semibold text-slate-800 mb-1.5">Konfirmasi password</label>
                        <div class="relative">
                            <input :type="showPasswordConfirmation ? 'text' : 'password'" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"
                                   data-fv-label="Konfirmasi password" data-fv-match="password"
                                   placeholder="Ulangi password" class="{{ $inputCls }} pr-11">
                            <button type="button" @click="showPasswordConfirmation = !showPasswordConfirmation" tabindex="-1"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                                <svg x-show="!showPasswordConfirmation" class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                <svg x-show="showPasswordConfirmation" x-cloak class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a10.025 10.025 0 012.132-3.592m3.213-2.05A9.958 9.958 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.965 9.965 0 01-1.563 3.029m-5.858.908a3 3 0 11-4.243-4.243M3 3l18 18"/>
                                </svg>
                            </button>
                        </div>
                        <p class="fv-error" data-fv-error="password_confirmation">@error('password_confirmation'){{ $message }}@enderror</p>
                        <p class="fv-hint">Ketik ulang password yang sama persis dengan kolom Password.</p>
                    </div>
                </div>

                @if($modules->isNotEmpty())
                <div class="pt-2">
                    <label class="block text-sm font-semibold text-slate-800 mb-0.5">Modul aplikasi</label>
                    <p class="text-xs text-gray-500 mb-2">Pilih modul yang ingin Anda aktifkan. Bisa diubah lagi nanti.</p>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2" data-fv-group="modules[]" data-fv-label="Pilih minimal satu modul aplikasi.">
                        @foreach($modules as $module)
                        <label class="flex items-start gap-3 rounded-xl border border-slate-200 px-4 py-3.5 cursor-pointer hover:border-slate-300 has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50/60">
                            <input type="checkbox" name="modules[]" value="{{ $module->slug }}" x-model="modules"
                                   class="mt-0.5 w-4 h-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            <span>
                                <span class="block text-sm font-semibold text-slate-900">{{ $module->name }}</span>
                                @if($module->description)
                                <span class="block text-xs text-gray-500">{{ $module->description }}</span>
                                @endif
                            </span>
                        </label>
                        @endforeach
                    </div>
                    <p class="fv-error" data-fv-error="modules[]">@error('modules'){{ $message }}@enderror</p>
                </div>
                @endif
            </section>

            {{-- ── 3. Ringkasan + kode promo ───────────────────────────── --}}
            <aside class="lg:col-span-2 lg:sticky lg:top-4 bg-white rounded-2xl border border-slate-200 p-6 sm:p-7 space-y-5">
                <div>
                    <h2 class="text-xl font-bold text-slate-900"><span class="text-blue-600">3.</span> Ringkasan</h2>
                    <p class="text-sm text-slate-500 mt-0.5">
                        Paket <span class="font-semibold text-slate-900" x-text="tier?.name ?? '-'"></span>
                        <span x-text="'· ' + (isPaid ? (cycle === 'yearly' ? 'Tahunan' : 'Bulanan') : 'masa coba')"></span>
                    </p>
                </div>

                {{-- Jumlah user — paket otomatis pindah ke yang rentang usernya cocok --}}
                <div>
                    <label for="user_count" class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-2">Jumlah user</label>
                    <div class="flex items-stretch rounded-xl border border-slate-200 overflow-hidden focus-within:ring-2 focus-within:ring-blue-500">
                        <button type="button" @click="setUsers(clampedUsers - 1)" class="w-12 bg-slate-50 text-slate-600 hover:bg-slate-100 text-lg leading-none" aria-label="Kurangi">−</button>
                        <input id="user_count" type="number" min="1" inputmode="numeric" x-model.number="users"
                               @change="setUsers(users)" @keydown.enter.prevent="$event.target.blur()"
                               class="w-full border-0 text-center text-base font-bold text-slate-900 focus:ring-0 focus:outline-none py-3">
                        <button type="button" @click="setUsers(clampedUsers + 1)" class="w-12 bg-slate-50 text-slate-600 hover:bg-slate-100 text-lg leading-none" aria-label="Tambah">+</button>
                    </div>
                    <p class="text-xs text-slate-500 mt-2">Paket menyesuaikan otomatis dengan jumlah user.</p>
                    <p x-show="usersNote" x-cloak class="text-xs text-blue-700 mt-1" x-text="usersNote"></p>
                </div>

                {{-- Paket gratis --}}
                <div x-show="!isPaid" class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3.5 text-sm text-emerald-800">
                    <p class="font-bold">Gratis 14 hari</p>
                    <p class="text-xs mt-1 leading-relaxed text-emerald-700">Tanpa kartu kredit. Setelah masa coba habis, Anda bisa upgrade ke paket berbayar.</p>
                </div>

                {{-- Paket berbayar --}}
                <div x-show="isPaid" x-cloak class="space-y-4">

                    {{-- Kode promo --}}
                    <div>
                        <label for="promo_input" class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1.5">Kode Promo</label>
                        <template x-if="!codePromo">
                            <div>
                                <div class="flex gap-2">
                                    <input id="promo_input" type="text" x-model="promoInput" @keydown.enter.prevent="applyCode()" @input="promoInput = promoInput.toUpperCase(); promoError = ''"
                                           placeholder="Masukkan kode promo" maxlength="50" autocomplete="off"
                                           class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                                           :class="promoError ? 'border-red-400' : 'border-gray-300'">
                                    <button type="button" @click="applyCode()" :disabled="!promoInput.trim() || promoLoading"
                                            class="shrink-0 px-4 py-2 rounded-lg bg-gray-900 hover:bg-gray-800 disabled:opacity-40 text-white text-sm font-semibold">
                                        <span x-show="!promoLoading">Pakai</span>
                                        <span x-show="promoLoading" x-cloak>...</span>
                                    </button>
                                </div>
                                <p x-show="promoError" x-cloak class="text-xs text-red-600 mt-1" x-text="promoError"></p>
                            </div>
                        </template>
                        <template x-if="codePromo">
                            <div class="flex items-start justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2">
                                <div class="text-sm">
                                    <p class="font-semibold text-emerald-800">
                                        <span class="font-mono" x-text="codePromo.code"></span> diterapkan
                                    </p>
                                    <p class="text-xs text-emerald-700" x-text="codePromo.name + ' · potongan ' + codePromo.label + (codePromo.duration ? ' selama ' + codePromo.duration : '')"></p>
                                    <p x-show="promo !== codePromo" class="text-xs text-amber-700 mt-0.5">Ada promo lain dengan potongan lebih besar, jadi yang itu yang dipakai.</p>
                                </div>
                                <button type="button" @click="removeCode()" class="text-emerald-700 hover:text-emerald-900 text-xs font-semibold shrink-0">Hapus</button>
                            </div>
                        </template>
                    </div>

                    {{-- Rincian harga --}}
                    <div class="text-sm space-y-1.5 border-t border-gray-100 pt-4">
                        <div class="flex justify-between gap-3 text-gray-500">
                            <span x-text="rp(perUser * months) + ' × ' + clampedUsers + ' user' + (cycle === 'yearly' ? ' (1 tahun)' : ' (1 bulan)')"></span>
                            <span class="text-gray-800 whitespace-nowrap" x-text="rp((perUser ?? 0) * clampedUsers * months)"></span>
                        </div>
                        <template x-if="plan === 'custom'">
                            <div class="flex justify-between gap-3 text-gray-500">
                                <span x-text="'Tambahan: ' + fmtGb(customStorageGb) + ' storage · ' + (custom.unlimited ? 'project unlimited' : custom.projects + ' project')"></span>
                                <span class="text-gray-800 whitespace-nowrap" x-text="rp(addonPerMonth * months)"></span>
                            </div>
                        </template>
                        <div x-show="discount > 0" class="flex justify-between gap-3 text-emerald-600">
                            <span x-text="'Promo ' + (promo?.name ?? '') + ' (' + (promo?.label ?? '') + ')'"></span>
                            <span class="whitespace-nowrap" x-text="'−' + rp(discount)"></span>
                        </div>
                        <div class="flex justify-between text-gray-500">
                            <span>PPN {{ $ppnRate ? \App\Models\PpnRate::formatRate($ppnRate->rate) : '0%' }}</span>
                            <span class="text-gray-800" x-text="rp(ppn)"></span>
                        </div>
                        <div class="flex justify-between items-baseline font-bold text-gray-900 border-t border-gray-100 pt-2 mt-1">
                            <span>Total</span>
                            <span class="text-right">
                                <span x-show="discount > 0" class="block text-xs font-normal text-gray-400 line-through" x-text="rp(gross + Math.round(gross * ppnRate / 100))"></span>
                                <span class="text-xl" x-text="rp(total)"></span>
                            </span>
                        </div>
                        <p class="text-[11px] text-gray-400">+ biaya layanan sesuai metode bayar yang dipilih di halaman pembayaran.</p>
                    </div>
                </div>

                <button type="submit" :disabled="submitting"
                        class="w-full font-bold py-3.5 rounded-xl transition-colors text-base bg-blue-600 hover:bg-blue-700 disabled:opacity-60 text-white shadow-sm">
                    <span x-text="submitting ? 'Memproses...' : (isPaid ? 'Daftar & Lanjut ke Pembayaran' : 'Buat Akun Gratis')"></span>
                </button>
                <p class="text-xs text-gray-500 text-center" x-show="isPaid" x-cloak>Setelah mendaftar, pilih metode pembayaran lalu Anda diarahkan ke DOKU. Promo ikut terbawa ke pembayaran.</p>

                <p class="text-center text-sm text-slate-500 pt-4 border-t border-slate-100">
                    Sudah punya akun?
                    <a href="{{ route('login') }}" class="text-blue-600 hover:underline font-bold">Masuk</a>
                </p>
            </aside>
        </div>
    </form>


    <p class="text-center text-xs text-slate-500 mt-8">
        Dengan mendaftar, Anda menyetujui
        <a href="{{ route('legal.terms') }}" target="_blank" class="text-blue-600 underline hover:text-blue-700">Syarat & Ketentuan</a>
        dan <a href="{{ route('legal.privacy') }}" target="_blank" class="text-blue-600 underline hover:text-blue-700">Kebijakan Privasi</a> kami.
    </p>
</div>

<script>
function registerForm() {
    return {
        tiers: @json($tierData),
        promos: @json($promoData),
        ppnRate: {{ (float) ($ppnRate?->rate ?? 0) }},
        cycle: @json(old('cycle', 'monthly')),
        users: {{ (int) old('users', 0) }},
        plan: @json(old('plan', $prefillPlan)),
        promoInput: @json(old('promo_code', request('promo', ''))),
        codePromo: null,
        promoError: '',
        promoLoading: false,
        submitting: false,
        usersNote: '',
        planFromUsers: false,
        custom: @json($customData ?? (object) []),
        init() {
            // Paket Custom ikut jadi "tier" (rentang user) supaya stepper jumlah user & harga per user ikut bekerja.
            if (this.custom.price) {
                this.tiers.custom = { name: 'Custom', price: this.custom.price, price_yearly: this.custom.price_yearly, min: this.custom.min, max: this.custom.max };
                const oldGb = @json(old('custom_storage_gb'));
                this.custom.storageIdx = Math.max(0, this.custom.storage_steps.indexOf(parseInt(oldGb)));
                this.custom.projects = parseInt(@json(old('custom_projects'))) || this.custom.included_projects;
                this.custom.unlimited = @json(old('plan') === 'custom' ? (bool) old('custom_unlimited_projects') : false);
                if (this.plan === 'custom' && @json(old('custom_users'))) this.users = parseInt(@json(old('custom_users')));
            } else if (this.plan === 'custom') {
                this.plan = 'free';
            }
            if (! this.users) this.users = this.tier?.min ?? 1;
            // Klik kartu paket → jumlah user ke minimum paket itu (kecuali paketnya dipilih otomatis dari jumlah user).
            this.$watch('plan', () => {
                if (! this.planFromUsers) { this.users = this.tier?.min ?? 1; this.usersNote = ''; }
                this.planFromUsers = false;
            });
            if (this.promoInput) this.applyCode();
        },
        /** Paket self-service yang rentang usernya mencakup n (null kalau melebihi semua → Enterprise). */
        tierForUsers(n) {
            const slug = Object.keys(this.tiers).find(s => n >= this.tiers[s].min && (! this.tiers[s].max || n <= this.tiers[s].max));
            return slug ?? null;
        },
        setUsers(value) {
            const n = Math.max(1, parseInt(value) || 0);
            let slug = this.tierForUsers(n);
            let note = '';
            if (! slug) {
                // Melebihi semua paket self-service → paket terbesar + arahkan ke Enterprise.
                slug = Object.keys(this.tiers).reduce((a, s) => (this.tiers[s].max ?? Infinity) > (this.tiers[a]?.max ?? 0) ? s : a, this.plan);
                note = 'Maksimal ' + this.tiers[slug].max + ' user untuk daftar mandiri. Lebih dari itu, hubungi sales.';
            } else if (slug !== this.plan) {
                note = 'Paket otomatis diganti ke ' + this.tiers[slug].name + ' untuk ' + n + ' user.';
            }
            if (slug !== this.plan) {
                this.planFromUsers = true;
                this.plan = slug;
            }
            this.usersNote = note;
            const t = this.tiers[slug];
            this.users = Math.min(Math.max(n, t.min), t.max ?? n);
        },
        get tier() { return this.tiers[this.plan] ?? null; },
        get isPaid() { return (this.tier?.price ?? 0) > 0; },
        get clampedUsers() {
            const t = this.tier; if (! t) return 1;
            let u = Math.max(parseInt(this.users) || 0, t.min);
            return t.max ? Math.min(u, t.max) : u;
        },
        get months() { return this.cycle === 'yearly' ? 12 : 1; },
        get perUser() { return this.cycle === 'yearly' ? this.tier?.price_yearly : this.tier?.price; },
        get gross() { return ((this.perUser ?? 0) * this.clampedUsers + this.addonPerMonth) * this.months; },
        // ── Paket Custom (rumus sama dengan Package::customAddon di server) ──
        selectCustom() {
            if (this.plan !== 'custom') { this.planFromUsers = true; this.plan = 'custom'; this.users = this.tiers.custom.min; this.usersNote = ''; }
        },
        get customUsers() { return this.plan === 'custom' ? this.clampedUsers : (this.tiers.custom?.min ?? 0); },
        get customStorageGb() { return this.custom.storage_steps?.[this.custom.storageIdx] ?? 0; },
        get customProjects() { return this.custom.unlimited ? null : this.custom.projects; },
        get customAddon() {
            const c = this.custom;
            if (! c.price) return { storage: 0, projects: 0, monthly: 0, yearly: 0 };
            const storage  = Math.max(0, this.customStorageGb - c.included_gb) * c.per_gb;
            const projects = c.unlimited ? c.unlimited_projects : Math.max(0, c.projects - c.included_projects) * c.per_project;
            const ratio    = c.price && c.price_yearly ? c.price_yearly / c.price : 1;
            return { storage, projects, monthly: storage + projects, yearly: Math.round((storage + projects) * ratio) };
        },
        get customMonthly() { return (this.custom.price ?? 0) * this.customUsers + this.customAddon.monthly; },
        get addonPerMonth() { return this.plan === 'custom' ? (this.cycle === 'yearly' ? this.customAddon.yearly : this.customAddon.monthly) : 0; },
        fmtGb(gb) { return gb >= 1024 && gb % 1024 === 0 ? (gb / 1024) + ' TB' : gb + ' GB'; },
        promoDiscount(p) {
            const d = p.type === 'percent' ? Math.round(this.gross * p.value / 100) : Math.round(p.value);
            return Math.max(0, Math.min(d, this.gross));
        },
        // Sama dengan server (Promo::bestFor): promo otomatis + promo dari kode, dipakai yang potongannya terbesar.
        get promo() {
            const list = this.codePromo ? [...this.promos, this.codePromo] : this.promos;
            return list.reduce((best, p) => (! best || this.promoDiscount(p) > this.promoDiscount(best)) ? p : best, null);
        },
        get discount() { return this.promo ? this.promoDiscount(this.promo) : 0; },
        get ppn() { return Math.round((this.gross - this.discount) * this.ppnRate / 100); },
        get total() { return this.gross - this.discount + this.ppn; },
        async applyCode() {
            const code = this.promoInput.trim().toUpperCase();
            if (! code || this.promoLoading) return;
            this.promoLoading = true;
            this.promoError = '';
            try {
                const res  = await fetch(@json(route('register.promo')) + '?code=' + encodeURIComponent(code), { headers: { Accept: 'application/json' } });
                const data = await res.json().catch(() => ({}));
                if (res.ok && data.ok) {
                    this.codePromo = data.promo;
                } else {
                    this.promoError = res.status === 429 ? 'Terlalu banyak percobaan, coba lagi sebentar.' : (data.message ?? 'Kode promo tidak valid.');
                }
            } catch (e) {
                this.promoError = 'Gagal mengecek kode promo. Coba lagi.';
            } finally {
                this.promoLoading = false;
            }
        },
        removeCode() { this.codePromo = null; this.promoInput = ''; this.promoError = ''; },
        rp(v) { return 'Rp ' + Number(v ?? 0).toLocaleString('id-ID'); },
        modules: @json(old('modules', $modules->pluck('slug')->values())),
        showPassword: false,
        showPasswordConfirmation: false,
    }
}
</script>

@include('auth.partials.form-validator')
</body>
</html>

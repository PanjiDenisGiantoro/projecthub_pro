<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') — Flovig</title>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        [x-cloak] { display: none !important; }
        body { font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif; }

        .lgn-stage {
            min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 32px 16px;
            background-color: #050d2b;
            background-image:
                radial-gradient(rgba(120, 160, 255, .35) 1px, transparent 1.5px),
                radial-gradient(ellipse at 15% 20%, rgba(40, 90, 220, .35), transparent 55%),
                radial-gradient(ellipse at 85% 85%, rgba(40, 90, 220, .30), transparent 55%);
            background-size: 14px 14px, 100% 100%, 100% 100%;
        }
        .lgn-card {
            position: relative; overflow: hidden; width: 100%; max-width: 440px; background: #fff; border-radius: 22px;
            padding: 44px 32px; box-shadow: 0 30px 80px rgba(0, 0, 0, .45);
            background-image:
                linear-gradient(rgba(15, 23, 42, .045) 1px, transparent 1px),
                linear-gradient(90deg, rgba(15, 23, 42, .045) 1px, transparent 1px);
            background-size: 32px 32px;
        }
        .lgn-card::after {
            content: ''; position: absolute; inset: 0; pointer-events: none;
            background: radial-gradient(ellipse at 50% 45%, transparent 0%, #fff 75%);
        }
        .lgn-form { position: relative; z-index: 1; width: 100%; max-width: 340px; margin: 0 auto; }
        .lgn-avatar {
            width: 64px; height: 64px; border-radius: 999px; margin: 0 auto 26px; background: #fff; color: #374151;
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 0 0 10px #f5f6f8, 0 2px 6px rgba(15, 23, 42, .08);
        }
        .lgn-input {
            width: 100%; padding: 10px 12px; border: 1px solid #e5e7eb; border-radius: 8px; font-size: 13px; color: #111827;
            background: #fff; transition: border-color .15s ease, box-shadow .15s ease;
        }
        .lgn-input::placeholder { color: #9ca3af; }
        .lgn-input:focus { outline: none; border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37, 99, 235, .15); }
        .lgn-input.is-invalid { border-color: #f87171; }
        .lgn-label { display: block; font-size: 12px; font-weight: 500; color: #374151; margin-bottom: 6px; }
        .lgn-hint { font-size: 11px; color: #6b7280; margin-top: 6px; line-height: 1.5; }

        .fl-btn-primary { transition: background-color .15s ease; }
        .fl-btn-primary:hover { background-color: #1547b8; }

        a:focus-visible, button:focus-visible, input:focus-visible {
            outline: 2px solid #1a5fe0; outline-offset: 2px;
        }
    </style>
</head>
<body class="h-full">

<div class="lgn-stage" x-data="{ submitting: false }">
    <div class="lgn-card">
        <div class="lgn-form">
            <div class="flex items-center justify-center mb-6">
                <img src="{{ asset('flovig_logo.png') }}" alt="Flovig" class="h-8 w-auto object-contain">
            </div>

            @yield('content')

            <div class="text-center text-sm text-gray-500 mt-5">
                Ingat password Anda?
                <a href="{{ route('login') }}" class="text-blue-600 font-semibold hover:underline">Kembali ke Login</a>
            </div>
        </div>
    </div>
</div>

</body>
</html>

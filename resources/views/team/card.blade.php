@php
    $firstName = $member['first_name'] ?? '';
    $lastName = $member['last_name'] ?? '';
    $fullName = $member['full_name'];
    $title = $member['title'] ?? '';
    $orgName = $company['name'] ?? '';
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>{{ $fullName }} — {{ $title }} | {{ $orgName }}</title>
    <meta name="description" content="Kartu nama digital {{ $fullName }}, {{ $title }} di {{ $orgName }}." />
    <meta property="og:title" content="{{ $fullName }} — {{ $orgName }}" />
    <meta property="og:description" content="{{ $title }} · Simpan kontak langsung ke HP Anda." />
    <meta property="og:image" content="{{ asset('arunika_logo.png') }}" />
    <meta name="theme-color" content="#FFFBF5" />
    <link rel="icon" type="image/png" href="{{ asset('images/arunika_mark.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet" />

    <style>
        :root {
            --navy: #000072;
            --orange: #EA6B2D;
            --amber: #F6A445;
            --cream: #FFFBF5;
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            background: #F4EFE8;
            color: var(--navy);
            -webkit-font-smoothing: antialiased;
        }

        ::selection {
            background: var(--orange);
            color: #fff;
        }

        .card {
            position: relative;
            width: 100%;
            max-width: 440px;
            border-radius: 26px;
            background: var(--cream);
            overflow: hidden;
            padding: 20px 20px 24px;
            box-shadow: 0 20px 50px -12px rgba(0, 0, 114, .14);
            animation: pop .45s cubic-bezier(.22, 1, .36, 1) both;
        }

        @keyframes pop {
            from {
                opacity: 0;
                transform: scale(.96) translateY(12px);
            }

            to {
                opacity: 1;
                transform: none;
            }
        }

        .glow {
            position: absolute;
            pointer-events: none;
            border-radius: 50%;
        }

        .glow.tl {
            top: -55px;
            left: -45px;
            width: 210px;
            height: 210px;
            background: radial-gradient(circle, rgba(234, 107, 45, .22) 0%, rgba(246, 164, 69, .08) 50%, transparent 72%);
        }

        .glow.mr {
            top: 34%;
            right: -65px;
            width: 240px;
            height: 260px;
            background: radial-gradient(circle, rgba(246, 164, 69, .26) 0%, rgba(234, 107, 45, .08) 55%, transparent 75%);
        }

        .glow.bl {
            bottom: -55px;
            left: -35px;
            width: 230px;
            height: 210px;
            background: radial-gradient(circle, rgba(234, 107, 45, .2) 0%, rgba(246, 164, 69, .1) 50%, transparent 75%);
        }

        .watermark {
            position: absolute;
            right: -96px;
            top: 120px;
            width: 280px;
            opacity: .07;
            pointer-events: none;
            user-select: none;
        }

        .layer {
            position: relative;
            z-index: 1;
        }

        /* Header */
        .header {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 12px;
        }

        .header img {
            height: 34px;
            width: auto;
            display: block;
        }

        /* Profile */
        .profile {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
        }

        .qr-box {
            position: relative;
            padding: 12px;
            border-radius: 18px;
            background: #fff;
            box-shadow: 0 6px 18px rgba(0, 0, 114, .10);
            margin-bottom: 16px;
        }

        #qr {
            width: 168px;
            height: 168px;
            display: block;
        }

        #qr svg {
            width: 100%;
            height: 100%;
            display: block;
        }

        .qr-badge {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 1px 4px rgba(0, 0, 0, .08);
        }

        .qr-badge img {
            width: 26px;
            height: 26px;
            object-fit: contain;
        }

        .name {
            font-size: 24px;
            font-weight: 800;
            letter-spacing: .03em;
            line-height: 1.2;
            text-transform: uppercase;
        }

        .name .first {
            color: var(--navy);
        }

        .name .last {
            color: var(--orange);
        }

        .role {
            font-size: 13px;
            font-weight: 600;
            color: rgba(0, 0, 114, .75);
            margin-top: 4px;
            letter-spacing: .02em;
        }

        .pill {
            margin-top: 10px;
            display: inline-block;
            padding: 4px 14px;
            border-radius: 999px;
            background: rgba(234, 107, 45, .15);
            color: var(--orange);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .02em;
        }

        /* Contact rows */
        .contacts {
            margin-top: 20px;
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 10px;
        }

        .row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 12px 12px 12px 16px;
            border-radius: 16px;
            background: rgba(255, 255, 255, .82);
            -webkit-backdrop-filter: blur(14px);
            backdrop-filter: blur(14px);
            box-shadow: 0 4px 16px rgba(0, 0, 114, .05);
            text-decoration: none;
            color: inherit;
            transition: transform .25s ease, box-shadow .25s ease, background .25s ease;
        }

        .row:hover {
            background: #fff;
            transform: translateY(-2px);
            box-shadow: 0 10px 24px rgba(234, 107, 45, .14);
        }

        .row-main {
            flex: 1;
            text-decoration: none;
            color: inherit;
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 0;
        }

        .row-icon {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background .2s, color .2s;
        }

        .row-icon svg {
            width: 20px;
            height: 20px;
        }

        .row-icon.orange {
            background: rgba(234, 107, 45, .15);
            color: var(--orange);
        }

        .row-icon.navy {
            background: rgba(0, 0, 114, .10);
            color: var(--navy);
        }

        .row:hover .row-icon.orange {
            background: var(--orange);
            color: #fff;
        }

        .row:hover .row-icon.navy {
            background: var(--navy);
            color: #fff;
        }

        .row-text {
            min-width: 0;
            text-align: left;
        }

        .row-label {
            font-size: 10.5px;
            font-weight: 500;
            color: rgba(0, 0, 114, .6);
        }

        .row-value {
            font-size: 13px;
            font-weight: 700;
            margin-top: 2px;
            line-height: 1.35;
            overflow-wrap: anywhere;
        }

        .copy {
            flex-shrink: 0;
            width: 34px;
            height: 34px;
            border-radius: 10px;
            border: 0;
            cursor: pointer;
            background: transparent;
            color: rgba(0, 0, 114, .45);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background .2s, color .2s;
        }

        .copy:hover {
            color: var(--orange);
            background: rgba(234, 107, 45, .1);
        }

        .copy svg {
            width: 16px;
            height: 16px;
        }

        /* Footer */
        .footer {
            margin-top: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .footer-label {
            font-size: 9.5px;
            font-weight: 700;
            letter-spacing: .2em;
            color: rgba(0, 0, 114, .6);
            text-transform: uppercase;
        }

        .circles {
            display: flex;
            gap: 14px;
            margin-top: 12px;
        }

        .circle {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #fff;
            color: var(--navy);
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 1px 3px rgba(0, 0, 0, .08);
            transition: transform .2s, background .2s, color .2s, box-shadow .2s;
        }

        .circle:hover {
            background: var(--orange);
            color: #fff;
            transform: translateY(-2px);
            box-shadow: 0 6px 14px rgba(234, 107, 45, .25);
        }

        .circle svg {
            width: 16px;
            height: 16px;
        }

        .save {
            margin-top: 16px;
            width: 100%;
            padding: 12px 16px;
            border-radius: 12px;
            background: var(--orange);
            color: #fff;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: .02em;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: background .2s, transform .1s;
        }

        .save:hover {
            background: var(--navy);
        }

        .save:active {
            transform: scale(.98);
        }

        .save svg {
            width: 16px;
            height: 16px;
        }

        /* Toast */
        .toast {
            position: fixed;
            left: 50%;
            bottom: 20px;
            z-index: 50;
            pointer-events: none;
            transform: translate(-50%, 12px);
            opacity: 0;
            transition: all .3s;
            padding: 10px 16px;
            border-radius: 999px;
            background: var(--navy);
            color: #fff;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
            display: flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 10px 30px rgba(0, 0, 114, .3);
        }

        .toast.show {
            opacity: 1;
            transform: translate(-50%, 0);
        }

        .toast::before {
            content: '';
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--orange);
        }

        @media (max-width: 360px) {
            .name {
                font-size: 21px;
            }

            #qr {
                width: 150px;
                height: 150px;
            }
        }
    </style>
</head>

<body>

    <main class="card">
        <div class="glow tl"></div>
        <div class="glow mr"></div>
        <div class="glow bl"></div>
        <img class="watermark" src="{{ asset('images/arunika_mark.png') }}" alt="" aria-hidden="true" />

        <div class="layer">
            <header class="header">
                <img src="{{ asset('arunika_logo.png') }}" alt="{{ $orgName }}" />
            </header>

            <section class="profile">
                <div class="qr-box" title="Scan untuk menyimpan kontak">
                    <div id="qr" role="img" aria-label="QR code kontak {{ $fullName }}"></div>
                    <div class="qr-badge"><img src="{{ asset('images/arunika_mark.png') }}" alt="" /></div>
                </div>

                <h1 class="name">
                    <span class="first">{{ $firstName }}</span>
                    <span class="last">{{ $lastName }}</span>
                </h1>
                @if ($title)
                    <p class="role">{{ $title }}</p>
                @endif
                <span class="pill">Scan QR untuk Simpan Kontak</span>
            </section>

            <section class="contacts">
                @if ($member['phone_e164'])
                    <div class="row">
                        <a class="row-main" href="https://wa.me/{{ ltrim($member['phone_e164'], '+') }}" target="_blank"
                            rel="noopener">
                            <div class="row-icon orange">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                    stroke-linecap="round" stroke-linejoin="round">
                                    <path
                                        d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z" />
                                </svg>
                            </div>
                            <div class="row-text">
                                <div class="row-label">WhatsApp</div>
                                <div class="row-value">{{ $member['phone_display'] }}</div>
                            </div>
                        </a>
                        <button type="button" class="copy" data-copy="{{ $member['phone_e164'] }}"
                            data-label="Nomor WhatsApp" aria-label="Salin nomor WhatsApp">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round">
                                <rect x="9" y="9" width="13" height="13" rx="2" />
                                <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1" />
                            </svg>
                        </button>
                    </div>
                @endif

                @if (!empty($member['email']))
                    <div class="row">
                        <a class="row-main" href="mailto:{{ $member['email'] }}">
                            <div class="row-icon navy">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                    stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="2" y="4" width="20" height="16" rx="2" />
                                    <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
                                </svg>
                            </div>
                            <div class="row-text">
                                <div class="row-label">Email</div>
                                <div class="row-value">{{ Str::before($member['email'], '@') }}<wbr>&#64;{{ Str::after($member['email'], '@') }}</div>
                            </div>
                        </a>
                        <button type="button" class="copy" data-copy="{{ $member['email'] }}" data-label="Email"
                            aria-label="Salin email">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round">
                                <rect x="9" y="9" width="13" height="13" rx="2" />
                                <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1" />
                            </svg>
                        </button>
                    </div>
                @endif
            </section>

            <footer class="footer">
                @php
                    $hasCompanyLinks = !empty($company['phone']) || !empty($company['email'])
                        || !empty($company['maps_url']) || !empty($company['website']);
                @endphp
                @if ($hasCompanyLinks)
                    <span class="footer-label">Hubungi Perusahaan</span>
                    <div class="circles">
                        @if (!empty($company['phone']))
                            <a class="circle" href="tel:+{{ preg_replace('/\D/', '', $company['phone']) }}"
                                aria-label="Telepon perusahaan" title="Telepon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                    stroke-linecap="round" stroke-linejoin="round">
                                    <path
                                        d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z" />
                                </svg>
                            </a>
                        @endif
                        @if (!empty($company['email']))
                            <a class="circle" href="mailto:{{ $company['email'] }}" aria-label="Email perusahaan" title="Email">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                    stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="2" y="4" width="20" height="16" rx="2" />
                                    <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
                                </svg>
                            </a>
                        @endif
                        @if (!empty($company['maps_url']))
                            <a class="circle" href="{{ $company['maps_url'] }}" target="_blank" rel="noopener"
                                aria-label="Lokasi kantor" title="{{ $company['address'] ?? 'Lokasi' }}">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                    stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" />
                                    <circle cx="12" cy="10" r="3" />
                                </svg>
                            </a>
                        @endif
                        @if (!empty($company['website']))
                            <a class="circle" href="{{ $company['website'] }}" target="_blank" rel="noopener"
                                aria-label="Website perusahaan" title="Website">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                    stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10" />
                                    <path d="M2 12h20" />
                                    <path
                                        d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z" />
                                </svg>
                            </a>
                        @endif
                    </div>
                @endif

                <a class="save" href="{{ route('team.vcard', $member['slug']) }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"
                        stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                        <polyline points="7 10 12 15 17 10" />
                        <line x1="12" y1="15" x2="12" y2="3" />
                    </svg>
                    <span>Simpan Kontak (.vcf)</span>
                </a>
            </footer>
        </div>
    </main>

    <div class="toast" id="toast" role="status" aria-live="polite"></div>

    <script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js"></script>
    <script>
        (function () {
            // ── QR code berisi vCard: kamera HP langsung menawarkan "Simpan Kontak" ──
            var VCARD = @json($vcard);
            var el = document.getElementById('qr');

            if (window.qrcode) {
                qrcode.stringToBytes = qrcode.stringToBytesFuncs['UTF-8'];
                var qr = qrcode(0, 'Q'); // level Q (25%) supaya aman tertutup logo di tengah
                qr.addData(VCARD, 'Byte');
                qr.make();

                var n = qr.getModuleCount();
                var isEyeCore = function (r, c) {
                    var inCore = function (r0, c0) { return r >= r0 + 2 && r <= r0 + 4 && c >= c0 + 2 && c <= c0 + 4; };
                    return inCore(0, 0) || inCore(0, n - 7) || inCore(n - 7, 0);
                };
                var navy = '', orange = '';
                for (var r = 0; r < n; r++) {
                    for (var c = 0; c < n; c++) {
                        if (!qr.isDark(r, c)) continue;
                        var d = 'M' + c + ' ' + r + 'h1v1h-1z';
                        if (isEyeCore(r, c)) orange += d; else navy += d;
                    }
                }
                el.innerHTML =
                    '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + n + ' ' + n + '" shape-rendering="crispEdges">' +
                    '<rect width="' + n + '" height="' + n + '" fill="#fff"/>' +
                    '<path fill="#000072" d="' + navy + '"/>' +
                    '<path fill="#EA6B2D" d="' + orange + '"/></svg>';
            }

            // ── Toast & salin ──
            var toast = document.getElementById('toast'), timer;
            function showToast(msg) {
                toast.textContent = msg;
                toast.classList.add('show');
                clearTimeout(timer);
                timer = setTimeout(function () { toast.classList.remove('show'); }, 2400);
            }

            function copyText(text) {
                if (navigator.clipboard && window.isSecureContext) {
                    return navigator.clipboard.writeText(text);
                }
                return new Promise(function (resolve, reject) {
                    var ta = document.createElement('textarea');
                    ta.value = text;
                    ta.style.cssText = 'position:fixed;opacity:0';
                    document.body.appendChild(ta);
                    ta.select();
                    document.execCommand('copy') ? resolve() : reject();
                    document.body.removeChild(ta);
                });
            }

            document.querySelectorAll('.copy').forEach(function (btn) {
                btn.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    copyText(btn.dataset.copy)
                        .then(function () { showToast(btn.dataset.label + ' disalin'); })
                        .catch(function () { showToast(btn.dataset.copy); });
                });
            });
        })();
    </script>
</body>

</html>
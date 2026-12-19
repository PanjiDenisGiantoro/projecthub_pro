{{--
    Validasi form di sisi browser untuk halaman auth (login, daftar), pengganti bubble bawaan browser.

    Pakai:
      <form novalidate data-fv ...>
        <input name="email" type="email" required data-fv-label="Email" data-fv-hint="Dipakai untuk login.">
        <p class="fv-error" data-fv-error="email">@error('email'){{ $message }}@enderror</p>
      </form>
      @include('auth.partials.form-validator')

    Aturan dibaca dari atribut input: required, type="email", minlength, data-fv-match="<name>"
    (harus sama dengan input lain), data-fv-strong (aturan Password::defaults()). Grup checkbox wajib
    pakai <div data-fv-group="modules[]" data-fv-label="..."> di sekeliling checkbox-nya.

    Pesan error tampil di bawah input + outline merah; data-fv-hint (keterangan pengisian) hanya ikut
    muncul saat field tidak valid. Server tetap memvalidasi ulang; error dari server dirender di
    elemen data-fv-error yang sama, jadi tampilannya identik.
--}}
<style>
    .fv-invalid { border-color: #f87171 !important; box-shadow: 0 0 0 1px #f87171 !important; }
    .fv-invalid:focus { box-shadow: 0 0 0 3px rgba(248, 113, 113, .35) !important; }
    .fv-group-invalid { border-radius: .75rem; box-shadow: 0 0 0 1px #f87171; }
    .fv-error { margin-top: .25rem; font-size: .75rem; line-height: 1rem; color: #dc2626; }
    .fv-error:empty { display: none; }
    .fv-error .fv-hint { display: block; color: #6b7280; margin-top: .125rem; }
</style>
<script>
(function () {
    const EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

    function errorEl(form, name) {
        return form.querySelector('[data-fv-error="' + name + '"]');
    }

    function fieldsOf(form) {
        return Array.from(form.querySelectorAll('input[name], select[name], textarea[name]'))
            .filter(el => el.type !== 'hidden' && el.type !== 'checkbox' && el.type !== 'radio' && errorEl(form, el.name));
    }

    function check(form, el) {
        const label = el.dataset.fvLabel || 'Kolom ini';
        const value = (el.value || '').trim();

        if (el.required && value === '') return label + ' wajib diisi.';
        if (value === '') return '';
        if (el.type === 'email' && !EMAIL_RE.test(value)) return 'Format email tidak valid, contoh: nama@perusahaan.com.';
        if (el.minLength > 0 && el.value.length < el.minLength) return label + ' minimal ' + el.minLength + ' karakter.';
        if (el.dataset.fvStrong !== undefined) {
            const missing = [];
            if (!/[a-z]/.test(el.value) || !/[A-Z]/.test(el.value)) missing.push('huruf besar & kecil');
            if (!/\d/.test(el.value)) missing.push('angka');
            if (!/[^A-Za-z0-9]/.test(el.value)) missing.push('simbol');
            if (missing.length) return label + ' harus mengandung ' + missing.join(', ') + '.';
        }
        if (el.dataset.fvMatch) {
            const other = form.querySelector('[name="' + el.dataset.fvMatch + '"]');
            if (other && other.value !== el.value) return label + ' tidak cocok.';
        }
        return '';
    }

    function show(form, el, message) {
        const box = errorEl(form, el.name);
        el.classList.toggle('fv-invalid', !!message);
        el.setAttribute('aria-invalid', message ? 'true' : 'false');
        if (!box) return;
        box.textContent = message;
        if (message && el.dataset.fvHint) {
            const hint = document.createElement('span');
            hint.className = 'fv-hint';
            hint.textContent = el.dataset.fvHint;
            box.appendChild(hint);
        }
    }

    function checkGroup(form, group) {
        const boxes = group.querySelectorAll('input[type="checkbox"]');
        const ok = Array.from(boxes).some(b => b.checked);
        const box = errorEl(form, group.dataset.fvGroup);
        group.classList.toggle('fv-group-invalid', !ok);
        if (box) box.textContent = ok ? '' : (group.dataset.fvLabel || 'Pilih minimal satu opsi.');
        return ok;
    }

    function validate(form, el) {
        const message = check(form, el);
        show(form, el, message);
        return !message;
    }

    function init(form) {
        form.setAttribute('novalidate', '');

        // Error dari server: beri outline merah ke input yang bersangkutan.
        fieldsOf(form).forEach(el => {
            const box = errorEl(form, el.name);
            if (box && box.textContent.trim() !== '') {
                el.classList.add('fv-invalid');
                el.setAttribute('aria-invalid', 'true');
                el.dataset.fvTouched = '1';
            }
        });

        form.addEventListener('focusout', e => {
            const el = e.target;
            if (!fieldsOf(form).includes(el)) return;
            // Jangan langsung merah saat user baru lewat field kosong tanpa mengetik.
            if (el.value === '' && !el.dataset.fvTouched) return;
            el.dataset.fvTouched = '1';
            validate(form, el);
        });

        form.addEventListener('input', e => {
            const el = e.target;
            if (fieldsOf(form).includes(el) && el.dataset.fvTouched) validate(form, el);
            // Ubah password → cek ulang konfirmasinya juga.
            form.querySelectorAll('[data-fv-match="' + el.name + '"]').forEach(m => {
                if (m.dataset.fvTouched) validate(form, m);
            });
        });

        form.addEventListener('change', e => {
            const group = e.target.closest('[data-fv-group]');
            if (group && group.dataset.fvTouched) checkGroup(form, group);
        });
    }

    // Capture di document supaya jalan sebelum handler @submit Alpine (mis. submitting = true).
    document.addEventListener('submit', e => {
        const form = e.target;
        if (!form.matches('form[data-fv]')) return;

        let firstInvalid = null;
        fieldsOf(form).forEach(el => {
            el.dataset.fvTouched = '1';
            if (!validate(form, el) && !firstInvalid) firstInvalid = el;
        });
        form.querySelectorAll('[data-fv-group]').forEach(group => {
            group.dataset.fvTouched = '1';
            if (!checkGroup(form, group) && !firstInvalid) firstInvalid = group;
        });

        if (firstInvalid) {
            e.preventDefault();
            e.stopImmediatePropagation();
            firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
            const focusable = firstInvalid.matches('input, select, textarea') ? firstInvalid : firstInvalid.querySelector('input');
            if (focusable) setTimeout(() => focusable.focus({ preventScroll: true }), 300);
        }
    }, true);

    function boot() { document.querySelectorAll('form[data-fv]').forEach(init); }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
    else boot();
})();
</script>

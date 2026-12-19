{{-- Slider range bergaya (dipakai di /daftar & /billing/renew). Isi --p (0–100%) lewat :style supaya track terisi sampai thumb. --}}
<style>
    .range-slider { -webkit-appearance: none; appearance: none; width: 100%; height: 6px; border-radius: 9999px; outline: none; cursor: pointer;
        background: linear-gradient(to right, #2563eb 0, #2563eb var(--p, 0%), #e2e8f0 var(--p, 0%), #e2e8f0 100%); }
    .range-slider::-webkit-slider-thumb { -webkit-appearance: none; appearance: none; width: 20px; height: 20px; border-radius: 9999px;
        background: #fff; border: 2px solid #2563eb; box-shadow: 0 1px 3px rgba(15, 23, 42, .25); transition: transform .15s, box-shadow .15s; }
    .range-slider::-moz-range-thumb { width: 16px; height: 16px; border-radius: 9999px; background: #fff; border: 2px solid #2563eb;
        box-shadow: 0 1px 3px rgba(15, 23, 42, .25); transition: transform .15s, box-shadow .15s; }
    .range-slider::-moz-range-track { background: transparent; height: 6px; }
    .range-slider:hover::-webkit-slider-thumb, .range-slider:active::-webkit-slider-thumb { transform: scale(1.12); }
    .range-slider:hover::-moz-range-thumb, .range-slider:active::-moz-range-thumb { transform: scale(1.12); }
    .range-slider:focus-visible::-webkit-slider-thumb { box-shadow: 0 0 0 5px rgba(37, 99, 235, .2); }
    .range-slider:focus-visible::-moz-range-thumb { box-shadow: 0 0 0 5px rgba(37, 99, 235, .2); }
    .range-slider:disabled { cursor: not-allowed; }
    .range-slider:disabled::-webkit-slider-thumb { transform: none; }
</style>

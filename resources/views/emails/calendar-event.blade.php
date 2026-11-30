<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><style>
body { font-family: Arial, sans-serif; color: #374151; background: #f9fafb; margin: 0; padding: 20px; }
.card { background: white; border-radius: 12px; padding: 32px; max-width: 520px; margin: 0 auto; border: 1px solid #e5e7eb; }
.btn { display: inline-block; background: #2563EB; color: #ffffff !important; padding: 10px 24px; border-radius: 8px; text-decoration: none; font-size: 14px; font-weight: 600; margin-top: 12px; margin-right: 8px; }
.btn-green { background: #059669; }
</style></head>
<body>
<div class="card">
    <div style="color:#2563EB;font-weight:700;font-size:18px;margin-bottom:16px;">Flovig</div>
    <h2 style="margin:0 0 8px;font-size:20px;color:#111827;">{{ $heading }}</h2>
    <p style="color:#6B7280;margin-bottom:20px;">Halo {{ $recipientName }}, {{ $intro }}</p>

    <div style="background:#F3F4F6;border-radius:8px;padding:16px;margin-bottom:16px;">
        <p style="font-weight:600;font-size:16px;margin:0 0 8px;color:#111827;">{{ $event['title'] }}</p>
        <p style="margin:0;font-size:13px;color:#6B7280;line-height:1.6;">
            Waktu: {{ $event['when'] }}<br>
            Kategori: {{ $event['category'] }}<br>
            Dibuat oleh: {{ $event['creator'] }}
        </p>
        @if (! empty($event['description']))
            <p style="margin:12px 0 0;font-size:13px;color:#374151;white-space:pre-line;">{{ $event['description'] }}</p>
        @endif
    </div>

    @if (! empty($event['meet_link']))
        <a href="{{ $event['meet_link'] }}" class="btn btn-green">Join Google Meet</a>
    @endif
    @if (! empty($event['url']))
        <a href="{{ $event['url'] }}" class="btn">Buka Kalender</a>
    @endif
</div>
</body>
</html>

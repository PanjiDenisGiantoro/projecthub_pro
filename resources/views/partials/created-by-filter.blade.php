{{-- Filter "Dibuat Oleh" (Aktivitas Kerja: task, sprint, recurring, ticket). Pakai di dalam <form method="GET">. --}}
@if(isset($creators) && $creators->isNotEmpty())
<select name="created_by" onchange="this.form.submit()" title="Dibuat oleh"
        class="text-sm border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
    <option value="">Semua Pembuat</option>
    @foreach($creators as $c)
        <option value="{{ $c->id }}" {{ (string) request('created_by') === (string) $c->id ? 'selected' : '' }}>Dibuat: {{ $c->name }}</option>
    @endforeach
</select>
@endif

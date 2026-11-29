@extends('layouts.app')
@section('title', 'Integrasi')
@section('heading', 'Integrasi & Template WA')
@section('content')
<div class="grid lg:grid-cols-2 gap-4">
    <div class="card"><h3 class="mb-2">Status integrasi</h3>
        @foreach ($integrations as $i)
            <div class="py-3 border-b border-line last:border-0">
                <div class="flex justify-between"><span class="font-semibold">{{ $i['name'] }}</span><span class="badge {{ $i['mode'] === 'mock' ? 'badge-info' : 'badge-neutral' }}">{{ $i['connected'] }}</span></div>
                <div class="text-xs text-ink2 mt-1">Mode: <code>{{ $i['env'] }}={{ $i['mode'] }}</code></div>
            </div>
        @endforeach
        <p class="help mt-3">Secret provider disimpan di <code>.env</code> dan tidak pernah ditampilkan di layar atau audit. Untuk provider nyata, buat implementasi adapter lalu ubah binding di <code>AppServiceProvider</code>.</p>
    </div>

    <div class="card"><h3 class="mb-2">Template pengingat (reminder_due)</h3>
        <form method="POST" action="{{ route('superadmin.integrations.template') }}" class="space-y-3">@csrf
            <textarea name="body" class="textarea" rows="6" required>{{ old('body', $template->body ?? '') }}</textarea>
            <p class="help">Variabel resmi: @foreach ($vars as $v)<code>{{ $v }}</code> @endforeach. Pesan tidak boleh memuat NIK atau rincian belanja.</p>
            <select name="status" class="select !w-40"><option value="active" @selected(($template->status ?? 'active')==='active')>Aktif</option><option value="inactive" @selected(($template->status ?? '')==='inactive')>Nonaktif</option></select>
            <button class="btn btn-primary w-full">Simpan template</button>
        </form></div>
</div>
@endsection

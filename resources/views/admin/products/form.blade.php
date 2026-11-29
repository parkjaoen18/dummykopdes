@extends('layouts.app')
@php($edit = (bool) $product)
@section('title', $edit ? 'Ubah Produk' : 'Produk Baru')
@section('heading', $edit ? 'Ubah Produk' : 'Produk Baru')
@section('content')
@php
    $unitsInit = old('units', $edit ? $product->units->map(fn ($u) => [
        'id' => $u->id, 'unit_name' => $u->unit_name, 'conversion_ratio' => $u->conversion_ratio,
        'sell_price' => $u->sell_price, 'barcode' => $u->barcode, 'status' => $u->status,
    ])->values()->all() : [['id' => null, 'unit_name' => '', 'conversion_ratio' => 1, 'sell_price' => 0, 'barcode' => '', 'status' => 'active']]);
    $locked = $edit && ($product->stock > 0 || \App\Models\TransactionItem::where('product_id', $product->id)->exists() || \App\Models\PurchaseItem::where('product_id', $product->id)->exists());
@endphp
<form method="POST" action="{{ $edit ? route('admin.products.update', $product) : route('admin.products.store') }}" class="space-y-4 max-w-4xl"
      x-data="{ units: @js($unitsInit), base: @js(old('base_unit', $product->base_unit ?? '')) }">
    @csrf @if($edit) @method('PUT') @endif

    <div class="card grid sm:grid-cols-2 gap-4">
        <div class="sm:col-span-2"><label class="label" for="nm">Nama produk</label><input id="nm" name="name" class="input" value="{{ old('name', $product->name ?? '') }}" required></div>
        <div><label class="label" for="ct">Kategori</label>
            <select id="ct" name="category_id" class="select"><option value="">— tanpa kategori —</option>
                @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $product->category_id ?? null) == $c->id)>{{ $c->name }}</option>@endforeach
            </select></div>
        <div><label class="label" for="ic">Kode internal</label><input id="ic" name="internal_code" class="input font-mono" value="{{ old('internal_code', $product->internal_code ?? '') }}" required>
            <p class="help">Dipakai untuk barang tanpa barcode / barcode rusak.</p></div>
        <div><label class="label" for="bu">Satuan dasar (terkecil)</label>
            <input id="bu" name="base_unit" class="input" x-model="base" @input="units[0] && units[0].conversion_ratio == 1 && (units[0].unit_name = base)" @if($locked) readonly @endif required>
            @if($locked)<p class="help">Tidak dapat diubah karena sudah ada stok/transaksi.</p>@endif</div>
        <div><label class="label" for="ms">Batas stok minimum (satuan dasar)</label><input id="ms" name="min_stock" type="number" min="0" class="input" value="{{ old('min_stock', $product->min_stock ?? 0) }}" required></div>
        <div><label class="label" for="st">Status</label>
            <select id="st" name="status" class="select"><option value="active" @selected(old('status', $product->status ?? 'active') === 'active')>Aktif</option><option value="inactive" @selected(old('status', $product->status ?? '') === 'inactive')>Nonaktif</option></select></div>
        @if ($edit)
            <div class="bg-bg rounded-md p-3 text-sm"><div class="text-ink2">Stok saat ini</div><div class="font-bold text-lg">{{ $product->stock }} {{ $product->base_unit }}</div>
                <div class="text-ink2 mt-1">HPP acuan: <b>{{ $product->hpp_reference !== null ? rupiah($product->hpp_reference).' / '.$product->base_unit : 'belum ada' }}</b></div>
                <p class="help">Stok & HPP berubah lewat Barang Masuk / Penyesuaian Stok.</p></div>
        @endif
    </div>

    <div class="card">
        <div class="flex items-center justify-between mb-3"><h3>Satuan jual</h3>
            <button type="button" class="btn btn-secondary btn-sm" @click="units.push({ id: null, unit_name: '', conversion_ratio: 2, sell_price: 0, barcode: '', status: 'active' })">+ Satuan</button></div>
        <p class="help mb-3">Satu satuan harus berrasio 1 (satuan dasar). Contoh: bungkus = 1, renceng = 10, dus = 40. Barcode harus unik lintas produk/satuan.</p>
        <div class="space-y-3">
            <template x-for="(u, i) in units" :key="i">
                <div class="grid grid-cols-2 md:grid-cols-12 gap-2 items-end p-3 border border-line rounded-md">
                    <input type="hidden" :name="`units[${i}][id]`" :value="u.id">
                    <div class="md:col-span-3"><label class="label">Satuan</label><input class="input" :name="`units[${i}][unit_name]`" x-model="u.unit_name" required></div>
                    <div class="md:col-span-2"><label class="label">= … satuan dasar</label><input type="number" min="1" class="input" :name="`units[${i}][conversion_ratio]`" x-model.number="u.conversion_ratio" required></div>
                    <div class="md:col-span-3"><label class="label">Harga jual (Rp)</label><input type="number" min="0" class="input input-money" :name="`units[${i}][sell_price]`" x-model.number="u.sell_price" required></div>
                    <div class="md:col-span-3"><label class="label">Barcode / kode</label><input class="input font-mono" :name="`units[${i}][barcode]`" x-model="u.barcode"></div>
                    <div class="md:col-span-1 flex items-center gap-1">
                        <input type="hidden" :name="`units[${i}][status]`" :value="u.status">
                        <button type="button" class="btn btn-ghost btn-sm" @click="units.splice(i,1)" x-show="units.length > 1" aria-label="Hapus satuan">✕</button></div>
                </div>
            </template>
        </div>
    </div>

    <div class="flex gap-2">
        <button class="btn btn-primary">Simpan produk</button>
        <a href="{{ route('admin.products.index') }}" class="btn btn-secondary">Batal</a>
    </div>
</form>
@endsection

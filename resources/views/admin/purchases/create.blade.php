@extends('layouts.app')
@section('title', 'Catat Barang Masuk')
@section('heading', 'Catat Barang Masuk')
@section('content')
@php
    $catalog = $products->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'base' => $p->base_unit,
        'units' => $p->units->where('status', 'active')->map(fn ($u) => ['name' => $u->unit_name, 'ratio' => $u->conversion_ratio])->values()])->values();
@endphp
<form method="POST" action="{{ route('admin.purchases.store') }}" class="space-y-4 max-w-5xl"
      x-data="{ catalog: @js($catalog), items: [{ product_id: '', qty: 1, unit_name: '', conversion_ratio: 1, total_buy_amount: 0 }],
        prod(i){ return this.catalog.find(p => p.id == i.product_id) },
        pick(i){ const p = this.prod(i); if(!p) return; const u = p.units[p.units.length-1] || {name:p.base, ratio:1}; i.unit_name = u.name; i.conversion_ratio = u.ratio; },
        setUnit(i){ const p = this.prod(i); const u = p?.units.find(x => x.name === i.unit_name); if(u) i.conversion_ratio = u.ratio; },
        base(i){ return (i.qty||0) * (i.conversion_ratio||0) },
        hpp(i){ const b = this.base(i); return b > 0 ? Math.floor((2*(i.total_buy_amount||0) + b) / (2*b)) : 0 },
        rp(n){ return 'Rp' + Math.round(n||0).toLocaleString('id-ID') },
        total(){ return this.items.reduce((s,i) => s + (i.total_buy_amount||0), 0) } }">
    @csrf <x-idem/>

    <div class="card grid sm:grid-cols-3 gap-4">
        <div><label class="label" for="dt">Tanggal</label><input id="dt" type="date" name="purchase_date" class="input" value="{{ old('purchase_date', local_now()->toDateString()) }}" required></div>
        <div class="sm:col-span-2"><label class="label" for="sp">Supplier / sumber</label><input id="sp" name="supplier_name" class="input" value="{{ old('supplier_name') }}" required></div>
        <div class="sm:col-span-3"><label class="label" for="nt">Catatan</label><input id="nt" name="notes" class="input" value="{{ old('notes') }}"></div>
    </div>

    <div class="card">
        <div class="flex justify-between items-center mb-3"><h3>Item barang masuk</h3>
            <button type="button" class="btn btn-secondary btn-sm" @click="items.push({ product_id: '', qty: 1, unit_name: '', conversion_ratio: 1, total_buy_amount: 0 })">+ Item</button></div>
        <div class="space-y-3">
            <template x-for="(it, i) in items" :key="i">
                <div class="grid grid-cols-2 md:grid-cols-12 gap-2 p-3 border border-line rounded-md items-end">
                    <div class="col-span-2 md:col-span-4"><label class="label">Produk</label>
                        <select class="select" :name="`items[${i}][product_id]`" x-model="it.product_id" @change="pick(it)" required>
                            <option value="">— pilih —</option><template x-for="p in catalog" :key="p.id"><option :value="p.id" x-text="p.name"></option></template></select></div>
                    <div class="md:col-span-1"><label class="label">Qty</label><input type="number" min="1" class="input" :name="`items[${i}][qty]`" x-model.number="it.qty" required></div>
                    <div class="md:col-span-2"><label class="label">Satuan masuk</label>
                        <input class="input" list="units-list" :name="`items[${i}][unit_name]`" x-model="it.unit_name" @change="setUnit(it)" required></div>
                    <div class="md:col-span-2"><label class="label">Rasio → dasar</label><input type="number" min="1" class="input" :name="`items[${i}][conversion_ratio]`" x-model.number="it.conversion_ratio" required></div>
                    <div class="col-span-2 md:col-span-3"><label class="label">Total harga beli (Rp)</label><input type="number" min="0" class="input input-money" :name="`items[${i}][total_buy_amount]`" x-model.number="it.total_buy_amount" required></div>
                    <div class="col-span-2 md:col-span-12 text-sm text-ink2 flex flex-wrap gap-4 justify-between">
                        <span>Konversi: <b class="text-ink" x-text="base(it) + ' ' + (prod(it)?.base || 'satuan dasar')"></b></span>
                        <span>HPP per satuan dasar: <b class="text-ink" x-text="rp(hpp(it))"></b></span>
                        <button type="button" class="text-danger" x-show="items.length > 1" @click="items.splice(i,1)">Hapus item</button>
                    </div>
                </div>
            </template>
        </div>
        <datalist id="units-list"><option value="dus"><option value="renceng"><option value="pak"><option value="karung"><option value="bungkus"><option value="pcs"><option value="botol"></datalist>
        <div class="flex justify-end mt-4 text-lg">Total: <b class="ml-2" x-text="rp(total())"></b></div>
    </div>

    <div class="flex gap-2"><button class="btn btn-primary btn-lg">Simpan barang masuk</button><a href="{{ route('admin.purchases.index') }}" class="btn btn-secondary btn-lg">Batal</a></div>
</form>
@endsection

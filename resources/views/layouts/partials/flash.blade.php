@if (session('success'))
    <div class="banner banner-ok mb-4" role="status"><span aria-hidden="true">✓</span><div>{{ session('success') }}</div></div>
@endif
@if (session('error'))
    <div class="banner banner-danger mb-4" role="alert"><span aria-hidden="true">✕</span><div>{{ session('error') }}</div></div>
@endif
@if (session('warnings'))
    <div class="banner banner-warn mb-4" role="alert"><span aria-hidden="true">!</span>
        <div><div class="font-semibold">Perhatian margin:</div>
            <ul class="list-disc ml-5">@foreach (session('warnings') as $w)<li>{{ $w }}</li>@endforeach</ul></div></div>
@endif
@if ($errors->any())
    <div class="banner banner-danger mb-4" role="alert"><span aria-hidden="true">✕</span>
        <div><div class="font-semibold">Periksa kembali isian:</div>
            <ul class="list-disc ml-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

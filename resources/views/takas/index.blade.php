@extends('layouts.app')
@section('title', 'Takas · Piyasa fiyatı · Cardino')
@php use App\Support\Para; $pg = ['dusuk' => 'düşük', 'orta' => 'orta', 'yuksek' => 'yüksek']; @endphp
@push('head')
<style>
    .wrap { display: grid; gap: 18px; max-width: 600px; }
    form.sorgu { padding: 18px; display: grid; gap: 14px; }
    .sorgu label { display: block; }
    .sorgu .etk { display: block; font-size: 13px; color: var(--muted); margin-bottom: 4px; }
    .sorgu input { width: 100%; box-sizing: border-box; padding: .75rem .8rem; border: 1px solid var(--line);
        border-radius: 9px; font: 16px var(--font); background: #fff; color: var(--ink); }
    .sorgu .ikili { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
    .sorgu .err { font-size: 13px; color: var(--danger); margin-top: 4px; }
    .btn-sorgu { width: 100%; background: var(--brand); color: #fff; border: 0; border-radius: 10px;
        padding: .95rem; font: 700 17px var(--font); cursor: pointer; }
    .fiyat-kart { padding: 26px 22px; text-align: center; }
    .fiyat-kart .baslik { color: var(--muted); margin-bottom: 10px; }
    .fiyat-kart .k { font-size: 13px; text-transform: uppercase; letter-spacing: .05em; color: var(--muted); }
    .fiyat-kart .medyan { font-size: 42px; font-weight: 900; color: var(--brand); margin: 2px 0 6px; line-height: 1.1; }
    .fiyat-kart .aralik { font-size: 16px; color: var(--ink); font-variant-numeric: tabular-nums; }
    .fiyat-kart .alt { font-size: 13px; color: var(--muted); margin-top: 10px; }
    .fiyat-kart.bos .medyan { font-size: 22px; color: var(--muted); }
    @media (max-width: 480px) { .sorgu .ikili { grid-template-columns: 1fr; } }
</style>
@endpush
@section('content')
<div class="page-head">
    <div><h1>Takas — piyasa fiyatı</h1><div class="muted">Aracı gir, KKTC piyasa ortalamasını gör</div></div>
</div>

@if ($errors->any())
    <div class="error" role="alert" style="margin-bottom:14px">Marka ve modeli yazın.</div>
@endif

<div class="wrap">
<form class="panel sorgu" method="POST" action="{{ route('takas.hesapla') }}" novalidate>
    @csrf
    <div class="ikili">
        <label><span class="etk">Marka *</span><input name="make" list="markalar" value="{{ old('make', $girdi['make'] ?? '') }}" placeholder="Toyota" required></label>
        <label><span class="etk">Model *</span><input name="model" list="modeller" autocomplete="off" value="{{ old('model', $girdi['model'] ?? '') }}" placeholder="markayı yazınca çıkar" required></label>
    </div>
    <div class="ikili">
        <label><span class="etk">Yıl</span><input name="model_year" type="number" inputmode="numeric" value="{{ old('model_year', $girdi['model_year'] ?? '') }}" placeholder="2018"></label>
        <label><span class="etk">Kilometre</span><input name="mileage_km" type="number" inputmode="numeric" value="{{ old('mileage_km', $girdi['mileage_km'] ?? '') }}" placeholder="120000"></label>
    </div>
    <button class="btn-sorgu" type="submit">Piyasa fiyatını göster</button>
</form>

@isset($piyasa)
    @php $b = trim(($girdi['model_year'] ?? '').' '.($girdi['make'] ?? '').' '.($girdi['model'] ?? '')); @endphp
    @if ($piyasa['yeterli'] ?? false)
        <section class="panel box fiyat-kart">
            <div class="baslik">{{ $b }} için KKTC piyasa ortalaması</div>
            <div class="k">ortalama (medyan)</div>
            <div class="medyan">{{ Para::format($piyasa['medyan'], 'GBP') }}</div>
            <div class="aralik">{{ Para::format($piyasa['min'], 'GBP') }} – {{ Para::format($piyasa['max'], 'GBP') }}</div>
            @if (! empty($piyasa['km_ayarli']) && ! empty($girdi['mileage_km']))
                <div style="margin-top:12px;padding-top:12px;border-top:1px solid var(--line)">
                    <div class="k">senin km'ne göre (~{{ number_format($girdi['mileage_km'], 0, ',', '.') }} km)</div>
                    <div style="font-size:30px;font-weight:800;color:var(--ink);margin-top:2px">{{ Para::format($piyasa['km_ayarli'], 'GBP') }}</div>
                    <div class="alt" style="margin-top:2px">piyasa ortanca km'i ~{{ number_format($piyasa['km_medyan'], 0, ',', '.') }}; farka göre ayarlandı</div>
                </div>
            @endif
            <div class="alt">{{ $piyasa['adet'] }} ilana göre · güven {{ $pg[$piyasa['guven']] ?? $piyasa['guven'] }}@if (! empty($piyasa['kapsam'])) · {{ $piyasa['kapsam'] }}@endif<br>
                İlan fiyatlarının ortalaması; donanıma göre de değişir, gerçek satış genelde biraz altında olur.</div>
        </section>
    @else
        <section class="panel box fiyat-kart bos">
            <div class="baslik">{{ $b }}</div>
            <div class="medyan">Yeterli veri yok</div>
            <div class="alt">Bu yazımla kayıt bulunamadı. <strong>Model kutusuna dokun</strong> — markana göre arşivdeki gerçek yazımlar çıkar (ör. “C Serisi”, “GLC”), onu seç. Yine çıkmazsa veri biriktikçe gelecek.</div>
        </section>
    @endif
@endisset
</div>

<datalist id="markalar">
    @foreach (['Toyota','Honda','Nissan','Mazda','Mitsubishi','Subaru','Suzuki','Lexus','Mercedes-Benz','BMW','Audi','Volkswagen','Land Rover','Jaguar','MINI','Volvo','Ford','Peugeot','Renault','Kia','Hyundai','Fiat'] as $m)
        <option value="{{ $m }}">
    @endforeach
</datalist>
<datalist id="modeller"></datalist>
<script>
(function () {
    var mk = document.querySelector('input[name=make]');
    var dl = document.getElementById('modeller');
    if (!mk || !dl) return;
    var son = '';
    function yukle() {
        var v = mk.value.trim();
        if (v.length < 2 || v === son) return;
        son = v;
        fetch(@json(route('takas.modeller')) + '?make=' + encodeURIComponent(v))
            .then(function (r) { return r.json(); })
            .then(function (list) {
                dl.innerHTML = (list || []).map(function (m) {
                    return '<option value="' + String(m).replace(/"/g, '&quot;') + '">';
                }).join('');
            }).catch(function () {});
    }
    mk.addEventListener('change', yukle);
    mk.addEventListener('blur', yukle);
})();
</script>
@endsection

@extends('layouts.app')
@section('title', 'Takas değerleme · Cardino')
@php use App\Support\Para; @endphp
@push('head')
<style>
    .wrap { display: grid; gap: 18px; max-width: 640px; }
    form.takas { padding: 18px; display: grid; gap: 14px; }
    .takas label.alan { display: block; }
    .takas .etk { display: block; font-size: 13px; color: var(--muted); margin-bottom: 4px; }
    .takas input, .takas select { width: 100%; box-sizing: border-box; padding: .7rem .8rem; border: 1px solid var(--line);
        border-radius: 9px; font: 16px var(--font); background: #fff; color: var(--ink); }
    .takas .ikili { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
    .takas .para { display: grid; grid-template-columns: 1.5fr 1fr; gap: 8px; }
    .takas .err { font-size: 13px; color: var(--danger); margin-top: 4px; }
    .hesapla { width: 100%; background: var(--brand); color: #fff; border: 0; border-radius: 10px; padding: .9rem; font: 700 16px var(--font); cursor: pointer; }
    .sonuc { padding: 20px; }
    .azami { text-align: center; margin-bottom: 16px; }
    .azami .k { font-size: 13px; color: var(--muted); text-transform: uppercase; letter-spacing: .04em; }
    .azami .v { font-size: 34px; font-weight: 900; color: #166534; margin-top: 4px; }
    table.dk { width: 100%; border-collapse: collapse; }
    table.dk td { padding: .5rem .3rem; border-bottom: 1px solid var(--line); font-size: 14px; }
    table.dk td.sag { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    table.dk tr.topl td { border-top: 2px solid var(--ink); font-weight: 800; font-size: 16px; border-bottom: 0; }
    .neg { color: #b91c1c; } .muted2 { color: var(--muted); }
    .teklif-kutu { margin-top: 16px; padding: 14px 16px; border-radius: 10px; background: #eff6ff; border: 1px solid #bfdbfe; }
    .teklif-kutu.koti { background: #fef2f2; border-color: #fecaca; }
    @media (max-width: 520px) { .takas .ikili { grid-template-columns: 1fr; } }
</style>
@endpush
@section('content')
<div class="page-head">
    <div><h1>Takas değerleme</h1><div class="muted">Müşterinin aracına azami ne verebilirsin?</div></div>
</div>

@if ($errors->any())
    <div class="error" role="alert" style="margin-bottom:14px">İşaretli alanları kontrol edin.</div>
@endif

<div class="wrap">
<form class="panel takas" method="POST" action="{{ route('takas.hesapla') }}" novalidate>
    @csrf
    <div class="ikili">
        <label class="alan"><span class="etk">Marka</span><input name="make" value="{{ old('make') }}" placeholder="Toyota"></label>
        <label class="alan"><span class="etk">Model</span><input name="model" value="{{ old('model') }}" placeholder="Corolla"></label>
    </div>
    <div class="ikili">
        <label class="alan"><span class="etk">Yıl</span><input name="model_year" type="number" inputmode="numeric" value="{{ old('model_year') }}"></label>
        <label class="alan"><span class="etk">Kilometre</span><input name="mileage_km" type="number" inputmode="numeric" value="{{ old('mileage_km') }}"></label>
    </div>

    <label class="alan">
        <span class="etk">Bu aracı kaça satarsın? (beklenen satış) *</span>
        <div class="para">
            <input name="beklenen_satis" type="number" step="0.01" inputmode="decimal" value="{{ old('beklenen_satis') }}" required>
            <select name="para">
                @foreach (Para::CURRENCIES as $k => $t)
                    <option value="{{ $k }}" @selected(old('para','GBP')===$k)>{{ $k }}</option>
                @endforeach
            </select>
        </div>
    </label>

    <div class="ikili">
        <label class="alan"><span class="etk">Hazırlık / tamir masrafı</span><input name="hazirlik" type="number" step="0.01" inputmode="decimal" value="{{ old('hazirlik') }}" placeholder="0"></label>
        <label class="alan"><span class="etk">Hedef kâr marjı (%) *</span><input name="kar_marji" type="number" step="0.1" inputmode="decimal" value="{{ old('kar_marji', $varsayilanMarj) }}" required></label>
    </div>

    <div class="ikili">
        <label class="alan"><span class="etk">Risk / bekleme payı (%)</span><input name="risk" type="number" step="0.1" inputmode="decimal" value="{{ old('risk', 5) }}" placeholder="5"></label>
        <label class="alan"><span class="etk">Vermeyi düşündüğün değer (ops.)</span><input name="teklif" type="number" step="0.01" inputmode="decimal" value="{{ old('teklif') }}" placeholder="kârını görmek için"></label>
    </div>

    <button class="hesapla" type="submit">Değerle</button>
</form>

@include('partials.piyasa')

@if ($sonuc)
    @php $p = $sonuc['para']; @endphp
    <section class="panel sonuc">
        @if ($sonuc['baslik'])<div class="muted" style="margin-bottom:10px">{{ $sonuc['baslik'] }}</div>@endif
        <div class="azami">
            <div class="k">Azami takas değeri</div>
            <div class="v {{ $sonuc['azami'] < 0 ? 'neg' : '' }}">{{ Para::format($sonuc['azami'], $p) }}</div>
            <div class="muted2" style="font-size:13px;margin-top:4px">Bundan fazlasını verirsen hedef kârın altına düşersin.</div>
        </div>

        <table class="dk">
            <tr><td>Beklenen satış</td><td class="sag">{{ Para::format($sonuc['satis'], $p) }}</td></tr>
            <tr><td>− Hazırlık / tamir</td><td class="sag">{{ Para::format($sonuc['hazirlik'], $p) }}</td></tr>
            <tr><td>− Hedef kâr</td><td class="sag">{{ Para::format($sonuc['kar'], $p) }}</td></tr>
            <tr><td>− Risk / bekleme payı (%{{ rtrim(rtrim(number_format($sonuc['riskYuzde'],1,',','.'),'0'),',') }})</td><td class="sag">{{ Para::format($sonuc['risk'], $p) }}</td></tr>
            <tr class="topl"><td>= Azami takas</td><td class="sag">{{ Para::format($sonuc['azami'], $p) }}</td></tr>
        </table>

        @if ($sonuc['teklif'] !== null)
            <div class="teklif-kutu {{ $sonuc['teklifDurum'] === 'koti' ? 'koti' : '' }}">
                <strong>{{ Para::format($sonuc['teklif'], $p) }} verirsen:</strong>
                kârın <strong class="{{ $sonuc['teklifKar'] < 0 ? 'neg' : '' }}">{{ Para::format($sonuc['teklifKar'], $p) }}</strong>
                (%{{ rtrim(rtrim(number_format($sonuc['teklifMarj'],1,',','.'),'0'),',') }}).
                @if ($sonuc['teklifDurum'] === 'iyi')
                    Hedef kâr + risk payı korunuyor. ✓
                @elseif ($sonuc['teklifDurum'] === 'dikkat')
                    <span style="color:#92400e">Risk payına giriyorsun ama hedef kâr hâlâ duruyor.</span>
                @else
                    <span class="neg">Hedef kârın altına düşüyorsun.</span>
                @endif
            </div>
        @endif
        <p class="muted" style="font-size:12px;margin:12px 0 0">Takas aracı yurt içi/plakalı (2. el) kabul edilir; ithalat/gümrük hesaba katılmaz. Marj ve risk payı ayardan değiştirilebilir.</p>
    </section>
@endif
</div>
@endsection

@extends('layouts.app')
@section('title', 'Sermaye / Stok · Cardino')
@php use App\Support\Para; use App\Models\Vehicle; @endphp
@push('head')
<style>
    .ozet { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 12px; margin-bottom: 18px; }
    .kutu { border: 1px solid var(--line); border-radius: 12px; padding: 14px 16px; background: #fff; }
    .kutu.vurgu { background: #eff6ff; border-color: #bfdbfe; }
    .kutu.uyari { background: #fff7ed; border-color: #fed7aa; }
    .kutu .k { font-size: 12px; color: var(--muted); text-transform: uppercase; letter-spacing: .04em; }
    .kutu .v { font-size: 22px; font-weight: 800; font-variant-numeric: tabular-nums; margin-top: 4px; }
    .kutu .alt { font-size: 12px; color: var(--muted); margin-top: 2px; }
    table.tbl { width: 100%; border-collapse: collapse; }
    table.tbl th, table.tbl td { padding: .6rem .55rem; border-bottom: 1px solid var(--line); font-size: 14px; text-align: left; vertical-align: middle; }
    table.tbl th { font-size: 12px; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); }
    .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    a.t { font-weight: 700; color: var(--ink); text-decoration: none; }
    tr.yaslanan td { background: #fff7ed; }
    .gun-pill { font-weight: 700; font-variant-numeric: tabular-nums; }
    .gun-pill.kirmizi { color: #b91c1c; }
    .rozet { font-size: 11px; font-weight: 700; padding: .12rem .5rem; border-radius: 999px; }
    .rozet.antrepo { background: #e0e7ff; color: #3730a3; } .rozet.plakali { background: #dcfce7; color: #166534; }
    .chips { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 14px; }
    .chip { text-decoration: none; border: 1px solid var(--line); border-radius: 999px; padding: .3rem .75rem; font-size: 13px; color: var(--ink); }
    .chip.on { background: var(--brand); color: #fff; border-color: var(--brand); }
    .durum-k { font-size: 12px; color: var(--muted); }
</style>
@endpush
@section('content')
<div class="page-head">
    <div><h1>Sermaye / Stok</h1><div class="muted">Galeride bağlı para ve bekleyen araçlar</div></div>
    <a class="btn" href="{{ route('araclar.hizli') }}">+ Hızlı giriş</a>
</div>

<div class="ozet">
    <div class="kutu vurgu">
        <div class="k">Bağlı sermaye</div>
        <div class="v">{{ Para::format($ozet['sermaye'], 'GBP') }}</div>
        <div class="alt">şu an galeride kilitli para</div>
    </div>
    <div class="kutu">
        <div class="k">Satışta ödenecek</div>
        <div class="v">{{ Para::format($ozet['satista'], 'GBP') }}</div>
        <div class="alt">antrepo vergileri + plaka</div>
    </div>
    <div class="kutu">
        <div class="k">Toplam maliyet</div>
        <div class="v">{{ Para::format($ozet['toplam'], 'GBP') }}</div>
        <div class="alt">{{ $ozet['adet'] }} araç</div>
    </div>
    <div class="kutu {{ $ozet['yaslanan'] ? 'uyari' : '' }}">
        <div class="k">Yaşlanan stok</div>
        <div class="v">{{ $ozet['yaslanan'] }}</div>
        <div class="alt">{{ $yaslananGun }} günü geçen · en yaşlı {{ $ozet['en_yasli'] }} gün</div>
    </div>
</div>

<div class="chips">
    <a class="chip @if(!$durum) on @endif" href="{{ route('stok.index') }}">Tümü</a>
    @foreach (['stokta' => 'Teşhirde', 'gumrukte' => 'Gümrükte', 'yolda' => 'Yolda'] as $k => $v)
        <a class="chip @if($durum===$k) on @endif" href="{{ route('stok.index', ['durum' => $k]) }}">{{ $v }}</a>
    @endforeach
</div>

<section class="panel box" style="padding:0;overflow:hidden">
    @if ($satirlar->isEmpty())
        <div style="text-align:center;padding:40px 16px" class="muted">Bekleyen araç yok.</div>
    @else
        <table class="tbl">
            <thead><tr>
                <th>Araç</th><th>Durum</th><th class="num">Gün</th>
                <th class="num">Bağlı sermaye</th><th class="num">Satışta ödenecek</th><th class="num">Toplam maliyet</th>
            </tr></thead>
            <tbody>
            @foreach ($satirlar as $s)
                @php $v = $s['arac']; @endphp
                <tr class="{{ $s['yaslanan'] ? 'yaslanan' : '' }}">
                    <td>
                        <a class="t" href="{{ route('araclar.show', $v) }}">{{ $v->title() }}</a>
                        <div class="durum-k">{{ $v->label('origin') }} · <span class="rozet {{ $v->odeme_durumu }}">{{ $v->odeme_durumu === 'antrepo' ? 'Yeni · plakasız' : '2. el · plakalı' }}</span></div>
                    </td>
                    <td>{{ $v->label('status') }}</td>
                    <td class="num"><span class="gun-pill {{ $s['yaslanan'] ? 'kirmizi' : '' }}">{{ $s['gun'] }}</span></td>
                    <td class="num">{{ Para::format($s['sermaye'], 'GBP') }}</td>
                    <td class="num">{{ $s['satista'] > 0 ? Para::format($s['satista'], 'GBP') : '—' }}</td>
                    <td class="num">{{ Para::format($s['toplam'], 'GBP') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</section>
<p class="muted" style="font-size:13px;margin-top:12px">Yeni/plakasız (antrepo) araçlarda gümrük + vergiler + ruhsat/plaka satışta <strong>müşteri adına</strong> ödenir; “bağlı sermaye” bunları içermez. Araç galeri adına plakalanırsa piyasada “2. el”e düşer ve tüm maliyet bağlı sayılır.</p>
@endsection

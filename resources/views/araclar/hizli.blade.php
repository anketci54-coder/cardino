@extends('layouts.app')
@section('title', 'Hızlı giriş · Cardino')
@php use App\Models\Vehicle; use App\Models\Firsat; use App\Support\Para; @endphp
@push('head')
<style>
    form.hizli { padding: 18px; display: grid; gap: 14px; max-width: 640px; }
    .hizli label.alan { display: block; }
    .hizli .etk { display: block; font-size: 13px; color: var(--muted); margin-bottom: 4px; }
    .hizli input, .hizli select { width: 100%; box-sizing: border-box; padding: .75rem .8rem; border: 1px solid var(--line);
        border-radius: 9px; font: 16px var(--font); background: #fff; color: var(--ink); }
    .hizli .ikili { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
    .hizli .para { display: grid; grid-template-columns: 1.5fr 1fr; gap: 8px; }
    .hizli .is-invalid { border-color: var(--danger) !important; }
    .hizli .err { font-size: 13px; color: var(--danger); margin-top: 4px; }
    .foto-kutu { border: 1.5px dashed var(--line); border-radius: 12px; padding: 16px; text-align: center; color: var(--muted); }
    .foto-kutu input { border: 0; padding: 8px 0; }
    .kaydet { width: 100%; background: var(--brand); color: #fff; border: 0; border-radius: 10px;
        padding: .95rem; font: 700 17px var(--font); cursor: pointer; }
    .sonkayit { background:#e6f4ea; border:1px solid #b7e1c3; border-radius:12px; padding:16px; margin-bottom:16px; }
    .sonkayit .maliyet { font-size: 22px; font-weight: 800; color:#1e6b37; margin-top:4px; }
    .sonkayit .baglar { display:flex; gap:10px; flex-wrap:wrap; margin-top:12px; }
    @media (max-width: 520px) { .hizli .ikili { grid-template-columns: 1fr; } }
</style>
@endpush
@section('content')
@php $v = $vehicle; $admin = auth()->user()->isAdmin(); @endphp
<div class="page-head">
    <div><h1>Hızlı giriş</h1><div class="muted">Aracı hızlıca gir — maliyet otomatik hesaplanır</div></div>
    <a class="btn btn-ghost" href="{{ route('araclar.index') }}">Araçlar</a>
</div>

@if ($sonKayit)
    <div class="sonkayit">
        <strong style="color:#1e6b37">✓ {{ $sonKayit['baslik'] }} eklendi@if($sonKayit['foto']) · {{ $sonKayit['foto'] }} foto @endif</strong>
        <div class="maliyet">Gümrüklü maliyet ≈ {{ Para::format($sonKayit['toplam'], 'GBP') }}</div>
        <div class="baglar">
            <a class="btn" href="{{ route('araclar.show', $sonKayit['id']) }}">Araç kartı</a>
            <span class="btn btn-ghost" style="pointer-events:none">Aşağıdan yenisini ekle ↓</span>
        </div>
    </div>
@endif

@if ($errors->any())
    <div class="error" role="alert" style="margin-bottom:14px">Kaydedilemedi, işaretli alanları kontrol edin.</div>
@endif

<form class="panel hizli" method="POST" action="{{ route('araclar.hizli.kaydet') }}" enctype="multipart/form-data" novalidate>
    @csrf

    @if ($admin)
    <label class="alan">
        <span class="etk">Galeri</span>
        <select name="gallery_id" @class(['is-invalid' => $errors->has('gallery_id')])>
            <option value="">Seçin</option>
            @foreach ($galleries as $g)
                <option value="{{ $g->id }}" @selected(old('gallery_id') == $g->id)>{{ $g->name }}</option>
            @endforeach
        </select>
        @error('gallery_id')<div class="err">{{ $message }}</div>@enderror
    </label>
    @endif

    <label class="alan">
        <span class="etk">Şasi no *</span>
        <input name="chassis_no" type="text" class="mono @error('chassis_no') is-invalid @enderror" value="{{ old('chassis_no') }}" autocapitalize="characters" autocomplete="off" required>
        @error('chassis_no')<div class="err">{{ $message }}</div>@enderror
    </label>

    <div class="ikili">
        <label class="alan">
            <span class="etk">Marka *</span>
            <input name="make" type="text" list="markalar" value="{{ old('make') }}" @class(['is-invalid' => $errors->has('make')]) required>
            @error('make')<div class="err">{{ $message }}</div>@enderror
        </label>
        <label class="alan">
            <span class="etk">Model *</span>
            <input name="model" type="text" value="{{ old('model') }}" @class(['is-invalid' => $errors->has('model')]) placeholder="ör. GLC 220d, Prius" required>
            @error('model')<div class="err">{{ $message }}</div>@enderror
        </label>
    </div>

    <div class="ikili">
        <label class="alan">
            <span class="etk">Model yılı *</span>
            <input name="model_year" type="number" inputmode="numeric" value="{{ old('model_year') }}" @class(['is-invalid' => $errors->has('model_year')]) placeholder="2022" required>
            @error('model_year')<div class="err">{{ $message }}</div>@enderror
        </label>
        <label class="alan">
            <span class="etk">İlk kayıt (varsa)</span>
            <input name="first_registration" type="date" value="{{ old('first_registration') }}">
            @error('first_registration')<div class="err">{{ $message }}</div>@enderror
        </label>
    </div>

    <div class="ikili">
        <label class="alan">
            <span class="etk">Motor (cc) *</span>
            <input name="engine_cc" type="number" inputmode="numeric" value="{{ old('engine_cc') }}" @class(['is-invalid' => $errors->has('engine_cc')]) placeholder="1993" required>
            @error('engine_cc')<div class="err">{{ $message }}</div>@enderror
        </label>
        <label class="alan">
            <span class="etk">Yakıt *</span>
            <select name="fuel">
                @foreach (Vehicle::FUELS as $k => $t)
                    <option value="{{ $k }}" @selected(old('fuel','benzin')===$k)>{{ $t }}</option>
                @endforeach
            </select>
        </label>
    </div>

    <div class="ikili">
        <label class="alan">
            <span class="etk">Kilometre (varsa)</span>
            <input name="mileage_km" type="number" inputmode="numeric" value="{{ old('mileage_km') }}">
        </label>
        <label class="alan">
            <span class="etk">Kullanım *</span>
            <select name="kullanim">
                <option value="ozel" @selected(old('kullanim','ozel')==='ozel')>Özel</option>
                <option value="ticari" @selected(old('kullanim')==='ticari')>Ticari (T)</option>
            </select>
        </label>
    </div>

    <label class="alan">
        <span class="etk">Alış fiyatı *</span>
        <div class="para">
            <input name="alis_fiyat" type="number" step="0.01" inputmode="decimal" value="{{ old('alis_fiyat') }}" @class(['is-invalid' => $errors->has('alis_fiyat')]) required>
            <select name="alis_para">
                @foreach (Para::CURRENCIES as $k => $t)
                    <option value="{{ $k }}" @selected(old('alis_para', $v->origin==='japonya'?'JPY':($v->origin==='ingiltere'?'GBP':'GBP'))===$k)>{{ $k }}</option>
                @endforeach
            </select>
        </div>
        @error('alis_fiyat')<div class="err">{{ $message }}</div>@enderror
    </label>

    <label class="alan">
        <span class="etk">Plaka / statü * <small style="color:var(--muted)">(yeni-plakasız = antrepoda, daha değerli)</small></span>
        <select name="odeme_durumu">
            @foreach (Vehicle::ODEME_DURUMLARI as $k => $t)
                <option value="{{ $k }}" @selected(old('odeme_durumu','antrepo')===$k)>{{ $t }}</option>
            @endforeach
        </select>
    </label>

    <div class="ikili">
        <label class="alan">
            <span class="etk">Menşe</span>
            <select name="origin">
                @foreach (Vehicle::ORIGINS as $k => $t)
                    <option value="{{ $k }}" @selected(old('origin', $v->origin)===$k)>{{ $t }}</option>
                @endforeach
            </select>
        </label>
        <label class="alan">
            <span class="etk">Rota</span>
            <select name="shipping_route">
                @foreach (Vehicle::ROUTES as $k => $t)
                    <option value="{{ $k }}" @selected(old('shipping_route', $v->shipping_route)===$k)>{{ $t }}</option>
                @endforeach
            </select>
        </label>
    </div>

    <label class="alan foto-kutu">
        <span class="etk">Fotoğraflar (kameradan çekebilirsin)</span>
        <input name="files[]" type="file" accept="image/*" capture="environment" multiple>
        @error('files.*')<div class="err">{{ $message }}</div>@enderror
    </label>

    <button class="kaydet" type="submit">Kaydet ve yeni araç ekle</button>
</form>

<datalist id="markalar">
    @foreach (['Toyota','Honda','Nissan','Mazda','Mitsubishi','Subaru','Suzuki','Lexus','Mercedes-Benz','BMW','Audi','Volkswagen','Land Rover','Jaguar','MINI','Volvo','Ford','Peugeot','Renault','Kia','Hyundai','Fiat'] as $m)
        <option value="{{ $m }}">
    @endforeach
</datalist>
@endsection

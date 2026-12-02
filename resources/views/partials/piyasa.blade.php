@php use App\Support\Para; $pg = ['dusuk' => 'düşük', 'orta' => 'orta', 'yuksek' => 'yüksek']; @endphp
@isset($piyasa)
    @if ($piyasa['yeterli'] ?? false)
        <section class="panel box" style="border-left:4px solid var(--brand)">
            <div style="font-size:12px;text-transform:uppercase;letter-spacing:.04em;color:var(--muted)">Piyasa referansı · KKTC</div>
            <div style="font-size:26px;font-weight:800;margin-top:4px">{{ Para::format($piyasa['medyan'], 'GBP') }}
                <span style="font-size:14px;color:var(--muted);font-weight:600">medyan</span></div>
            <div style="color:var(--muted);font-variant-numeric:tabular-nums">
                {{ Para::format($piyasa['min'], 'GBP') }} – {{ Para::format($piyasa['max'], 'GBP') }}
                · {{ $piyasa['adet'] }} ilan · güven {{ $pg[$piyasa['guven']] ?? $piyasa['guven'] }}@if (! empty($piyasa['kapsam'])) · {{ $piyasa['kapsam'] }}@endif
            </div>
            <div style="font-size:12px;color:var(--muted);margin-top:6px">İlan (asking) fiyatlarının medyanı; gerçek satış genelde biraz altında olur. Veri biriktikçe keskinleşir.</div>
        </section>
    @else
        <section class="panel box" style="border-left:4px solid var(--line)">
            <div style="font-size:12px;text-transform:uppercase;letter-spacing:.04em;color:var(--muted)">Piyasa referansı · KKTC</div>
            <div style="color:var(--muted);margin-top:4px">Bu model için henüz yeterli veri yok — havuz büyüdükçe gelecek.</div>
        </section>
    @endif
@endisset

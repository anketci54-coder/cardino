// Cardino Yakala — sayfa okuyucu
// Amaç: ilan sayfasından aracın alanlarını "en iyi çaba" ile çıkarmak.
// Sıra: site özel okuyucu > JSON-LD (schema.org) > etiket-tablo taraması > OpenGraph/meta.
// Hiçbiri tam olmayabilir; eksikleri galerici onay penceresinde elle doldurur/düzeltir.

(function () {
  'use strict';

  // ---- yardımcılar ----
  const temiz = (x) => (x == null ? '' : String(x).replace(/\s+/g, ' ').trim());

  // Metinden ilk sayıyı çıkar ("1,993 cc" -> 1993 ; "¥4,900,000" -> 4900000 ; "£32,000" -> 32000)
  function sayi(x) {
    if (x == null) return null;
    const m = String(x).replace(/[, ]/g, '').match(/-?\d+(\.\d+)?/);
    return m ? parseFloat(m[0]) : null;
  }

  function paraBirimi(x) {
    const t = String(x || '').toUpperCase();
    if (/JPY|YEN|¥/.test(t)) return 'JPY';
    if (/GBP|STG|£/.test(t)) return 'GBP';
    if (/EUR|€/.test(t)) return 'EUR';
    if (/USD|US\$|\$/.test(t)) return 'USD';
    if (/TRY|TL|₺/.test(t)) return 'TRY';
    return '';
  }

  function yil(x) {
    const n = sayi(x);
    if (n && n >= 1990 && n <= new Date().getFullYear() + 1) return Math.trunc(n);
    const m = String(x || '').match(/(19|20)\d{2}/);
    return m ? parseInt(m[0], 10) : null;
  }

  // ---- 1) JSON-LD (schema.org Car/Vehicle/Product) ----
  function jsonLd() {
    const cik = {};
    const parcalar = document.querySelectorAll('script[type="application/ld+json"]');
    const dallar = [];
    parcalar.forEach((p) => {
      try {
        const v = JSON.parse(p.textContent);
        Array.isArray(v) ? dallar.push(...v) : dallar.push(v);
      } catch (_) {}
    });
    // iç içe @graph
    const hepsi = [];
    dallar.forEach((d) => {
      hepsi.push(d);
      if (d && Array.isArray(d['@graph'])) hepsi.push(...d['@graph']);
    });
    const arac = hepsi.find((d) => {
      const t = d && (Array.isArray(d['@type']) ? d['@type'].join(',') : d['@type']);
      return t && /Car|Vehicle|Product|Motorcycle/i.test(t);
    });
    if (!arac) return cik;

    cik.model = temiz(arac.name || arac.model);
    const marka = arac.brand || arac.manufacturer;
    cik.make = temiz(marka && (marka.name || marka)) || '';
    cik.model_year = yil(arac.vehicleModelDate || arac.productionDate || arac.modelDate || arac.releaseDate);
    cik.chassis_no = temiz(arac.vehicleIdentificationNumber || arac.vin || arac.sku);
    const motor = arac.vehicleEngine;
    if (motor) cik.engine_cc = sayi(motor.engineDisplacement && (motor.engineDisplacement.value || motor.engineDisplacement));
    cik.fuel = temiz(arac.fuelType || (motor && motor.fuelType));
    if (arac.mileageFromOdometer) cik.mileage = sayi(arac.mileageFromOdometer.value || arac.mileageFromOdometer);

    const teklif = Array.isArray(arac.offers) ? arac.offers[0] : arac.offers;
    if (teklif) {
      cik.buy_price = sayi(teklif.price || (teklif.priceSpecification && teklif.priceSpecification.price));
      cik.buy_currency = paraBirimi(teklif.priceCurrency || (teklif.priceSpecification && teklif.priceSpecification.priceCurrency));
    }
    const resim = arac.image;
    if (resim) cik.images = (Array.isArray(resim) ? resim : [resim]).map((r) => (r && (r.url || r)) || '').filter(Boolean);
    return cik;
  }

  // ---- 2) Etiket-değer taraması (tablo / dl / "ad: değer") ----
  // SBT gibi tablo ağırlıklı siteler için güçlü. Tüm satırlardan etiket->değer sözlüğü kurar.
  function etiketSozlugu() {
    const ciftler = [];
    document.querySelectorAll('tr').forEach((tr) => {
      const h = tr.querySelector('th');
      const hucreler = tr.querySelectorAll('td');
      if (h && hucreler.length >= 1) ciftler.push([h.textContent, hucreler[0].textContent]);
      else if (hucreler.length >= 2) ciftler.push([hucreler[0].textContent, hucreler[1].textContent]);
    });
    document.querySelectorAll('dl').forEach((dl) => {
      const dt = dl.querySelectorAll('dt');
      const dd = dl.querySelectorAll('dd');
      for (let i = 0; i < Math.min(dt.length, dd.length); i++) ciftler.push([dt[i].textContent, dd[i].textContent]);
    });
    const soz = {};
    ciftler.forEach(([a, b]) => {
      const ad = temiz(a).toLowerCase().replace(/[:：]\s*$/, '');
      const deg = temiz(b);
      if (ad && deg && !(ad in soz)) soz[ad] = deg;
    });
    return soz;
  }

  function etiketleDoldur(cik) {
    const soz = etiketSozlugu();
    const bul = (anahtarlar) => {
      for (const k of Object.keys(soz)) {
        if (anahtarlar.some((a) => k.includes(a))) return soz[k];
      }
      return null;
    };
    cik.make = cik.make || temiz(bul(['make', 'brand', 'manufacturer', 'marka']));
    cik.model = cik.model || temiz(bul(['model name', 'car name', 'grade', 'model', 'variant']));
    cik.model_year = cik.model_year || yil(bul(['reg year', 'registration year', 'model year', 'mfg year', 'manufacture year', 'year', 'yıl', 'yil']));
    cik.chassis_no = cik.chassis_no || temiz(bul(['chassis', 'vin', 'frame', 'şasi', 'sasi']));
    cik.engine_cc = cik.engine_cc || sayi(bul(['engine size', 'displacement', 'engine', 'cc', 'motor']));
    cik.fuel = cik.fuel || temiz(bul(['fuel', 'yakıt', 'yakit']));
    cik.mileage = cik.mileage || sayi(bul(['mileage', 'odometer', 'km', 'kilometer']));
    cik.steering = cik.steering || temiz(bul(['steering', 'direksiyon']));
    if (cik.buy_price == null) {
      const f = bul(['price', 'fob', 'fiyat', 'total']);
      if (f) { cik.buy_price = sayi(f); cik.buy_currency = cik.buy_currency || paraBirimi(f); }
    }
    return cik;
  }

  // ---- 3) OpenGraph / meta yedeği ----
  function ogMeta(cik) {
    const meta = (s) => { const el = document.querySelector(s); return el ? el.getAttribute('content') : null; };
    if (!cik.model) cik.model = temiz(meta('meta[property="og:title"]') || document.title);
    if (!cik.images || !cik.images.length) {
      const og = meta('meta[property="og:image"]');
      if (og) cik.images = [og];
    }
    if (cik.buy_price == null) {
      const p = meta('meta[property="product:price:amount"]') || meta('meta[property="og:price:amount"]');
      if (p) { cik.buy_price = sayi(p); }
      const c = meta('meta[property="product:price:currency"]') || meta('meta[property="og:price:currency"]');
      if (c) cik.buy_currency = cik.buy_currency || paraBirimi(c);
    }
    return cik;
  }

  // ---- site özel ipuçları ----
  function siteVarsayilan(cik) {
    const host = location.hostname;
    if (/sbtjapan\.com$/.test(host)) {
      cik.origin = 'japonya';
      cik.buy_currency = cik.buy_currency || 'USD'; // SBT genelde FOB USD
    } else if (/autotrader\.co\.uk$/.test(host)) {
      cik.origin = 'ingiltere';
      cik.buy_currency = cik.buy_currency || 'GBP';
    }
    return cik;
  }

  // ---- ana okuyucu ----
  function oku() {
    let cik = {};
    try { cik = jsonLd() || {}; } catch (_) { cik = {}; }
    try { cik = etiketleDoldur(cik); } catch (_) {}
    try { cik = ogMeta(cik); } catch (_) {}
    try { cik = siteVarsayilan(cik); } catch (_) {}

    // görselleri kısalt + mutlak yap
    if (cik.images) {
      cik.images = [...new Set(cik.images.map((u) => { try { return new URL(u, location.href).href; } catch { return u; } }))].slice(0, 20);
    }
    cik.kaynak = location.href;
    // boş stringleri temizle
    Object.keys(cik).forEach((k) => { if (cik[k] === '' || cik[k] == null) delete cik[k]; });
    return cik;
  }

  globalThis.CardinoOkuyucu = { oku, _paraBirimi: paraBirimi, _sayi: sayi };
})();

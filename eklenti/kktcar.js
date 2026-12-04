// Cardino Yakala — kktcar modu.
// Galerici kktcar.com'da KENDİ oturumunda gezerken, gördüğü sayfadaki araçları
// (yalnızca marka/model/yıl/km/fiyat) tek tıkla Cardino piyasa arşivine ekler.
// Sunucu kendi gidip kazımaz; veri burada, galericinin tarayıcısında, onun tıklamasıyla toplanır.
// KİŞİSEL VERİ (satıcı adı/telefon) ASLA okunmaz/gönderilmez.
(function () {
  'use strict';
  if (window.__cardinoKktcar) return;
  window.__cardinoKktcar = true;

  // Çok kelimeli markalar (başlık/slug'dan marka-model ayırmak için)
  const COK_KELIME = [
    'mercedes-benz', 'mercedes benz', 'land rover', 'range rover', 'alfa romeo',
    'aston martin', 'great wall', 'mini cooper',
  ];

  function fiyatSayi(t) {
    // "£8.950" / "£59.000" → 8950 / 59000 (nokta binlik ayracı)
    const m = String(t || '').replace(/[^\d]/g, '');
    return m ? parseInt(m, 10) : 0;
  }

  function slugId(url) {
    const m = String(url || '').match(/\/listing\/([a-z0-9-]+)/i);
    return m ? m[1] : null;
  }

  // "2021 BMW 840d" / "2004 Mercedes-Benz S 320" → {yil, make, model}
  function basligiAyir(baslik) {
    const t = String(baslik || '').replace(/\s+/g, ' ').trim();
    if (!t) return null;
    const ym = t.match(/\b(19|20)\d{2}\b/);
    const yil = ym ? parseInt(ym[0], 10) : null;
    let kalan = (ym ? t.replace(ym[0], ' ') : t).replace(/\s+/g, ' ').trim();
    if (!kalan) return null;
    const kucuk = kalan.toLowerCase();
    let make = '';
    for (const c of COK_KELIME) {
      if (kucuk.startsWith(c)) { make = kalan.slice(0, c.length); break; }
    }
    if (!make) make = kalan.split(' ')[0];
    let model = kalan.slice(make.length).replace(/\s+/g, ' ').trim();
    if (!model) return null;
    return { model_year: yil, make: make.trim(), model: model };
  }

  // Bir ilan kartı için görünen başlığı bul (yıl içeren metin)
  function kartBaslik(box, anchor) {
    const adaylar = [];
    box.querySelectorAll('h1,h2,h3,h4,[class*="title" i],[class*="name" i]').forEach((e) => adaylar.push(e.textContent));
    adaylar.push(anchor.getAttribute('title') || '');
    adaylar.push(anchor.textContent || '');
    adaylar.push(box.getAttribute('aria-label') || '');
    for (const a of adaylar) {
      const t = String(a || '').replace(/\s+/g, ' ').trim();
      if (/\b(19|20)\d{2}\b/.test(t) && t.length <= 80) return t;
    }
    // yıl yoksa en kısa makul başlık
    for (const a of adaylar) {
      const t = String(a || '').replace(/\s+/g, ' ').trim();
      if (t && t.length <= 60) return t;
    }
    return '';
  }

  // Sayfadaki ld+json ağacını düz listeye aç
  function ldjsonlar() {
    const out = [];
    document.querySelectorAll('script[type="application/ld+json"]').forEach((s) => {
      try {
        const d = JSON.parse(s.textContent);
        (Array.isArray(d) ? d : [d]).forEach((x) => {
          out.push(x);
          if (x && Array.isArray(x['@graph'])) x['@graph'].forEach((g) => out.push(g));
        });
      } catch (_) {}
    });
    return out;
  }

  // Tekil ilan sayfası → ld+json Car'dan tam kayıt (km dahil)
  function tekilIlan() {
    const sid = slugId(location.pathname);
    if (!sid) return null;
    for (const d of ldjsonlar()) {
      const t = d && d['@type'] ? (Array.isArray(d['@type']) ? d['@type'].join(',') : String(d['@type'])) : '';
      if (!/Car|Vehicle|Product/i.test(t)) continue;
      const marka = d.brand || d.manufacturer || null;
      const make = (marka && typeof marka === 'object' ? marka.name : marka) || '';
      const ad = String(d.name || '').replace(/\s+/g, ' ').trim();
      let model = ad.replace(/\b(19|20)\d{2}\b/g, '').replace(/\bmodel\b/ig, '');
      if (make) model = model.split(make).join(' ');
      model = model.replace(/\s+/g, ' ').trim();
      const yil = String(d.vehicleModelDate || d.productionDate || ad).match(/\b(19|20)\d{2}\b/);
      const od = d.mileageFromOdometer;
      const km = od && typeof od === 'object' ? od.value : od;
      let teklif = d.offers; if (Array.isArray(teklif)) teklif = teklif[0];
      const fiyat = teklif ? fiyatSayi(teklif.price) : 0;
      const para = (teklif && String(teklif.priceCurrency || '').toUpperCase()) || 'GBP';
      if ((make || model) && fiyat > 0) {
        return [{
          harici_id: sid,
          make: String(make).trim(),
          model: model || ad,
          model_year: yil ? parseInt(yil[0], 10) : null,
          mileage_km: km ? parseInt(String(km).replace(/[^\d]/g, ''), 10) : null,
          price: fiyat,
          currency: para === 'GBP' ? 'GBP' : para,
        }];
      }
    }
    return null;
  }

  // Liste/grid sayfası → her /listing/ kartından başlık + £fiyat
  function gridTopla() {
    const bulunan = {};
    document.querySelectorAll('a[href*="/listing/"]').forEach((a) => {
      const sid = slugId(a.getAttribute('href') || '');
      if (!sid || bulunan[sid]) return;
      // fiyat içeren en yakın kutuyu bul
      let node = a, box = null, enBuyuk = 0;
      for (let i = 0; i < 6 && node; i++) {
        node = node.parentElement;
        if (!node) break;
        const fiyatlar = (node.textContent || '').match(/£\s?[\d.,]+/g);
        if (fiyatlar) {
          for (const f of fiyatlar) { const n = fiyatSayi(f); if (n > enBuyuk) enBuyuk = n; }
          box = node;
          break;
        }
      }
      if (!box || enBuyuk < 500) return;
      const baslik = kartBaslik(box, a);
      const parca = basligiAyir(baslik);
      if (!parca) return;
      bulunan[sid] = { harici_id: sid, make: parca.make, model: parca.model, model_year: parca.model_year, price: enBuyuk, currency: 'GBP' };
    });
    return Object.values(bulunan);
  }

  function topla() {
    return tekilIlan() || gridTopla();
  }

  // ---- arayüz: yüzen buton + küçük durum balonu ----
  const buton = document.createElement('button');
  Object.assign(buton.style, {
    position: 'fixed', right: '18px', bottom: '18px', zIndex: 2147483646,
    background: '#1f6feb', color: '#fff', border: '0', borderRadius: '999px',
    padding: '11px 16px', font: '600 14px system-ui, sans-serif',
    boxShadow: '0 6px 20px rgba(0,0,0,.25)', cursor: 'pointer',
  });

  function sayiGuncelle() {
    const n = topla().length;
    buton.textContent = n ? `Cardino: ${n} aracı arşive ekle` : 'Cardino: araç bulunamadı';
    buton.disabled = !n;
    buton.style.opacity = n ? '1' : '.6';
    return n;
  }

  function balon(metin, hata) {
    let b = document.getElementById('crd-piy-balon');
    if (!b) {
      b = document.createElement('div');
      b.id = 'crd-piy-balon';
      Object.assign(b.style, {
        position: 'fixed', right: '18px', bottom: '64px', zIndex: 2147483646,
        background: hata ? '#fee2e2' : '#dcfce7', color: hata ? '#991b1b' : '#166534',
        padding: '10px 14px', borderRadius: '10px', font: '600 13px system-ui, sans-serif',
        boxShadow: '0 6px 20px rgba(0,0,0,.2)', maxWidth: '280px',
      });
      document.documentElement.appendChild(b);
    }
    b.style.background = hata ? '#fee2e2' : '#dcfce7';
    b.style.color = hata ? '#991b1b' : '#166534';
    b.textContent = metin;
    clearTimeout(b.__t);
    b.__t = setTimeout(() => b.remove(), 6000);
  }

  buton.addEventListener('click', () => {
    const araclar = topla();
    if (!araclar.length) { balon('Bu sayfada araç bulunamadı.', true); return; }
    buton.disabled = true;
    const eski = buton.textContent;
    buton.textContent = 'Gönderiliyor…';
    chrome.runtime.sendMessage({ tip: 'piyasa', veri: { kaynak: 'kktcar', araclar } }, (c) => {
      buton.disabled = false;
      buton.textContent = eski;
      if (!c || !c.ok) {
        let m = (c && c.hata) ? c.hata : 'Bağlantı hatası.';
        if (c && c.kod === 401) m += ' (Eklentiye giriş yapın: araç çubuğundaki Cardino simgesi.)';
        balon(m, true);
        return;
      }
      balon(`✓ ${c.veri.yazilan} araç arşive eklendi` + (c.veri.elenen ? ` · ${c.veri.elenen} elendi` : '') + '. Diğer sayfaya geçip tekrar bas.');
    });
  });

  document.documentElement.appendChild(buton);
  setTimeout(sayiGuncelle, 1200);
  // kktcar SPA — sayfa içeriği değişince sayacı tazele
  let zaman = null;
  new MutationObserver(() => { clearTimeout(zaman); zaman = setTimeout(sayiGuncelle, 800); })
    .observe(document.body, { childList: true, subtree: true });
})();

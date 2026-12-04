// Cardino Yakala — içerik scripti (buton + onay penceresi + sonuç)
(function () {
  'use strict';
  if (window.__cardinoYuklendi) return;
  window.__cardinoYuklendi = true;

  const PARALAR = { GBP: '£ Sterlin', JPY: '¥ Yen', USD: '$ Dolar', EUR: '€ Euro', TRY: '₺ TL' };
  const YAKITLAR = { benzin_dizel: 'Benzin / Dizel', hibrit: 'Hibrit', elektrik: 'Elektrik' };
  const MENSE = { japonya: 'Japonya', ingiltere: 'İngiltere', diger: 'Diğer' };

  function yakitTahmin(t) {
    const s = String(t || '').toLowerCase();
    if (/elek|electr|\bev\b|bev/.test(s)) return 'elektrik';
    if (/hib|hyb|phev/.test(s)) return 'hibrit';
    return 'benzin_dizel';
  }

  const el = (tag, ozel = {}, ...cocuk) => {
    const d = document.createElement(tag);
    Object.entries(ozel).forEach(([k, v]) => {
      if (k === 'class') d.className = v;
      else if (k === 'text') d.textContent = v;
      else d.setAttribute(k, v);
    });
    cocuk.forEach((c) => d.appendChild(typeof c === 'string' ? document.createTextNode(c) : c));
    return d;
  };

  function secim(ad, harita, secili) {
    const s = el('select', { name: ad });
    Object.entries(harita).forEach(([k, v]) => {
      const o = el('option', { value: k, text: v });
      if (k === secili) o.setAttribute('selected', 'selected');
      s.appendChild(o);
    });
    return s;
  }

  function alan(etiket, input, ipucu) {
    const w = el('label', { class: 'crd-alan' }, el('span', { class: 'crd-etk', text: etiket }), input);
    if (ipucu) w.appendChild(el('small', { class: 'crd-ipucu', text: ipucu }));
    return w;
  }

  let kok = null;
  function kapat() { if (kok) { kok.remove(); kok = null; } }

  function panelAc(veri) {
    kapat();
    kok = el('div', { class: 'crd-kok' });
    const panel = el('div', { class: 'crd-panel' });
    kok.appendChild(el('div', { class: 'crd-perde' }));
    kok.appendChild(panel);

    panel.appendChild(el('div', { class: 'crd-bas' },
      el('b', { text: 'Cardino’ya aktar' }),
      el('button', { class: 'crd-x', title: 'Kapat', text: '✕' })));

    const form = el('div', { class: 'crd-form' });

    const i = (ad, deger, tip = 'text', adim) => {
      const inp = el('input', { name: ad, type: tip, value: deger == null ? '' : String(deger) });
      if (adim) inp.setAttribute('step', adim);
      return inp;
    };

    const fModel = i('model', veri.model);
    const fMake = i('make', veri.make);
    const fYil = i('model_year', veri.model_year, 'number');
    const fCc = i('engine_cc', veri.engine_cc, 'number');
    const fSasi = i('chassis_no', veri.chassis_no);
    const fFiyat = i('buy_price', veri.buy_price, 'number', '0.01');
    const fSatis = i('expected_sale', veri.expected_sale, 'number', '0.01');
    const fIlkKayit = i('first_registration', '', 'date');
    const fNot = el('textarea', { name: 'notes' }); fNot.value = veri.notes || '';
    const sYakit = secim('fuel', YAKITLAR, yakitTahmin(veri.fuel));
    const sPara = secim('buy_currency', PARALAR, veri.buy_currency || 'GBP');
    const sMense = secim('origin', MENSE, veri.origin || 'diger');
    const sKullanim = secim('usage', { ozel: 'Özel', ticari: 'Ticari (T)' }, 'ozel');
    const sRota = secim('shipping_route', { direkt: 'Doğrudan', mersin: 'Mersin aktarmalı' }, 'direkt');

    form.appendChild(alan('Model *', fModel));
    form.appendChild(el('div', { class: 'crd-ikili' }, alan('Marka', fMake), alan('Model yılı *', fYil)));
    form.appendChild(el('div', { class: 'crd-ikili' }, alan('Motor (cc) *', fCc), alan('Yakıt', sYakit)));
    form.appendChild(alan('Şasi no', fSasi));
    form.appendChild(el('div', { class: 'crd-ikili' }, alan('Alış fiyatı *', fFiyat), alan('Para', sPara)));
    form.appendChild(alan('Beklenen satış (GBP)', fSatis, 'AL/GEÇ kararı için gir — kâr buradan çıkar.'));
    form.appendChild(el('div', { class: 'crd-ikili' }, alan('İlk kayıt', fIlkKayit), alan('Kullanım', sKullanim)));
    form.appendChild(el('div', { class: 'crd-ikili' }, alan('Menşe', sMense), alan('Rota', sRota)));
    form.appendChild(alan('Not', fNot));

    const gorselSayi = (veri.images && veri.images.length) || 0;
    if (gorselSayi) form.appendChild(el('div', { class: 'crd-gorsel', text: gorselSayi + ' görsel bulundu (nota eklenecek).' }));

    const dugme = el('button', { class: 'crd-gonder', text: 'Değerlendir' });
    const durum = el('div', { class: 'crd-durum' });
    const sonucKutu = el('div', { class: 'crd-sonuc' });

    form.appendChild(dugme);
    form.appendChild(durum);
    form.appendChild(sonucKutu);
    panel.appendChild(form);
    document.documentElement.appendChild(kok);

    kok.querySelector('.crd-x').addEventListener('click', kapat);
    kok.querySelector('.crd-perde').addEventListener('click', kapat);

    dugme.addEventListener('click', () => {
      sonucKutu.innerHTML = '';
      const al = (n) => { const e = form.querySelector(`[name="${n}"]`); return e ? e.value.trim() : ''; };
      const veriYolla = {
        kaynak: veri.kaynak || location.href,
        make: al('make'), model: al('model'), chassis_no: al('chassis_no'),
        origin: al('origin'), shipping_route: al('shipping_route'),
        model_year: al('model_year') ? Number(al('model_year')) : null,
        first_registration: al('first_registration') || null,
        engine_cc: al('engine_cc') ? Number(al('engine_cc')) : null,
        fuel: al('fuel'), usage: al('usage'),
        buy_price: al('buy_price') ? Number(al('buy_price')) : null,
        buy_currency: al('buy_currency'),
        expected_sale: al('expected_sale') ? Number(al('expected_sale')) : null,
        notes: al('notes') || null,
        images: veri.images || [],
      };
      if (!veriYolla.model || !veriYolla.model_year || !veriYolla.engine_cc || !veriYolla.buy_price) {
        durum.className = 'crd-durum crd-hata';
        durum.textContent = 'Model, model yılı, motor (cc) ve alış fiyatı zorunlu.';
        return;
      }
      durum.className = 'crd-durum';
      durum.textContent = 'Değerlendiriliyor…';
      dugme.disabled = true;

      chrome.runtime.sendMessage({ tip: 'yakala', veri: veriYolla }, (c) => {
        dugme.disabled = false;
        if (!c || !c.ok) {
          durum.className = 'crd-durum crd-hata';
          durum.textContent = (c && c.hata) ? c.hata : 'Bağlantı hatası.';
          if (c && c.kod === 401) durum.textContent += ' (Eklentiye giriş yapın: araç çubuğundaki Cardino simgesi.)';
          return;
        }
        durum.textContent = '';
        sonucGoster(sonucKutu, c.veri.firsat, c.veri.yeni);
      });
    });
  }

  function paraFmt(n, para) {
    if (n == null) return '—';
    const sym = { GBP: '£', JPY: '¥', USD: '$', EUR: '€', TRY: '₺' }[para] || ((para || '') + ' ');
    return sym + Number(n).toLocaleString('tr-TR', { maximumFractionDigits: 0 });
  }

  function sonucGoster(kutu, f, yeni) {
    kutu.innerHTML = '';
    const sinif = { al: 'crd-al', gec: 'crd-gec', dusun: 'crd-dusun' }[f.karar] || '';
    kutu.appendChild(el('div', { class: 'crd-rozet ' + sinif, text: f.karar_etiket }));

    // Azami teklif — Motor 1 vurgusu (alış para biriminde)
    if (f.azami_teklif != null && f.ithal_edilebilir) {
      const az = el('div', { class: 'crd-azami' });
      az.appendChild(el('div', { class: 'crd-azami-k', text: 'Azami teklif (hedef kârı korur)' }));
      az.appendChild(el('div', { class: 'crd-azami-v', text: paraFmt(f.azami_teklif, f.alis_para) }));
      kutu.appendChild(az);
    }

    const bilgi = el('div', { class: 'crd-bilgi' });
    const sat = (a, b) => bilgi.appendChild(el('div', {}, el('span', { class: 'crd-k', text: a }), el('b', { text: b })));
    const gbp = (n) => (n == null ? '—' : '£' + Number(n).toLocaleString('tr-TR', { maximumFractionDigits: 0 }));
    if (f.piyasa_medyan != null) sat('KKTC piyasası', gbp(f.piyasa_medyan) + ' · ' + (f.piyasa_adet || 0) + ' ilan');
    if (f.beklenen_satis != null) sat('Beklenen satış', gbp(f.beklenen_satis) + (f.beklenen_kaynak === 'piyasa' ? ' (piyasa)' : ''));
    sat('Gümrüklü maliyet', gbp(f.gumruklu_maliyet));
    if (f.beklenen_kar != null) sat('Beklenen kâr', gbp(f.beklenen_kar) + (f.marj != null ? ' (%' + f.marj + ')' : ''));
    sat('5 yaş sınırı', f.ithal_edilebilir ? (f.son_tarih + ' · ' + f.gun_kalan + ' gün') : 'DOLMUŞ — ithal edilemez');
    kutu.appendChild(bilgi);
    kutu.appendChild(el('div', { class: 'crd-not', text: yeni ? 'Yeni fırsat kaydedildi.' : 'Mevcut fırsat güncellendi.' }));
    const link = el('a', { class: 'crd-ac', href: f.url, target: '_blank', text: 'Fırsatı Cardino’da aç →' });
    kutu.appendChild(link);
  }

  // yüzen buton
  const buton = el('button', { class: 'crd-fab', title: 'Cardino’ya aktar', text: 'Cardino' });
  buton.addEventListener('click', () => {
    let veri = {};
    try { veri = (globalThis.CardinoOkuyucu && globalThis.CardinoOkuyucu.oku()) || {}; } catch (_) {}
    panelAc(veri);
  });
  document.documentElement.appendChild(buton);
})();

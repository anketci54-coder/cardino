// Cardino Yakala — arka plan (service worker)
// İçerik scriptinden gelen isteği alır, kayıtlı sunucu + token ile Cardino'ya yollar.
// Fetch'i burada yapıyoruz ki sayfanın CORS kısıtları devreye girmesin.

const VARSAYILAN_SUNUCU = 'https://panel.cardino.space';

async function ayarlar() {
  const s = await chrome.storage.local.get(['sunucu', 'token']);
  return {
    sunucu: (s.sunucu || VARSAYILAN_SUNUCU).replace(/\/+$/, ''),
    token: s.token || '',
  };
}

async function istek(yol, secenek = {}) {
  const { sunucu, token } = await ayarlar();
  if (!token) {
    return { ok: false, hata: 'Önce eklentiye giriş yapın (sunucu + token).', kod: 0 };
  }
  try {
    const r = await fetch(sunucu + yol, {
      ...secenek,
      headers: {
        Accept: 'application/json',
        Authorization: 'Bearer ' + token,
        ...(secenek.body ? { 'Content-Type': 'application/json' } : {}),
        ...(secenek.headers || {}),
      },
    });
    const metin = await r.text();
    let veri;
    try { veri = JSON.parse(metin); } catch { veri = { ham: metin }; }
    if (!r.ok) {
      return { ok: false, kod: r.status, hata: veri.hata || veri.message || ('Sunucu hatası ' + r.status), detay: veri };
    }
    return { ok: true, kod: r.status, veri };
  } catch (e) {
    return { ok: false, kod: 0, hata: 'Sunucuya ulaşılamadı: ' + (e && e.message ? e.message : e) };
  }
}

chrome.runtime.onMessage.addListener((mesaj, _gonderen, yanitla) => {
  if (mesaj && mesaj.tip === 'ben') {
    istek('/api/yakala/ben').then(yanitla);
    return true;
  }
  if (mesaj && mesaj.tip === 'yakala') {
    istek('/api/yakala', { method: 'POST', body: JSON.stringify(mesaj.veri || {}) }).then(yanitla);
    return true;
  }
  if (mesaj && mesaj.tip === 'piyasa') {
    istek('/api/piyasa-topla', { method: 'POST', body: JSON.stringify(mesaj.veri || {}) }).then(yanitla);
    return true;
  }
  return false;
});

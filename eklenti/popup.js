// Cardino Yakala — popup (giriş: sunucu + token, bağlantı testi)
const $ = (id) => document.getElementById(id);
const VARSAYILAN = 'https://panel.cardino.space';

chrome.storage.local.get(['sunucu', 'token'], (s) => {
  $('sunucu').value = s.sunucu || VARSAYILAN;
  $('token').value = s.token || '';
});

$('kaydet').addEventListener('click', () => {
  const sunucu = ($('sunucu').value || VARSAYILAN).trim().replace(/\/+$/, '');
  const token = $('token').value.trim();
  const durum = $('durum');
  if (!token) { durum.className = 'durum hata'; durum.textContent = 'Token girin.'; return; }

  chrome.storage.local.set({ sunucu, token }, () => {
    durum.className = 'durum';
    durum.textContent = 'Deneniyor…';
    chrome.runtime.sendMessage({ tip: 'ben' }, (c) => {
      if (!c || !c.ok) {
        durum.className = 'durum hata';
        durum.textContent = (c && c.hata) ? c.hata : 'Bağlanılamadı.';
        return;
      }
      durum.className = 'durum ok';
      durum.textContent = '✓ Bağlandı: ' + (c.veri.galeri ? c.veri.galeri.ad : 'tamam');
    });
  });
});

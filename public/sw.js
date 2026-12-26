// Hanya berkas tampilan yang disimpan. Halaman berisi data pribadi tidak pernah masuk cache.
const CACHE = 'rpp-3';
const ASET = /^\/(app\.(css|js)|fonts\/|ikon\/|bunyi\/)/;
const BEKAL = ['/offline.html', '/buka.html', '/app.css', '/app.js', '/ikon/ikon.svg', '/fonts/jakarta.woff2', '/bunyi/alarm.mp3'];

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(CACHE).then((c) => c.addAll(BEKAL.map((u) => new Request(u, { cache: 'reload' })))).then(() => self.skipWaiting()));
});
self.addEventListener('activate', (e) => {
  e.waitUntil(caches.keys().then((k) => Promise.all(k.filter((n) => n !== CACHE).map((n) => caches.delete(n)))).then(() => self.clients.claim()));
});

/* Aplikasi baru dibuka: layar pembuka tampil seketika dari HP, sementara halaman aslinya sudah mulai diminta.
   Layar itu lalu pindah ke alamat yang sama, dan yang dipakai adalah jawaban yang sudah diminta tadi. */
let awal = null;
async function halaman(e) {
  const { request } = e, url = new URL(request.url), siap = awal;
  awal = null;
  if (siap?.url === request.url && Date.now() - siap.pada < 30e3) {
    const res = await siap.res;
    if (res) return res;
  }
  if (!siap && ['/', '/pesan'].includes(url.pathname) && !url.searchParams.has('langsung') && !(await self.clients.matchAll({ type: 'window', includeUncontrolled: true })).length) {
    const layar = await caches.match('/buka.html');
    if (layar) {
      awal = { url: request.url, pada: Date.now(), res: fetch(request).catch(() => null) };
      e.waitUntil(awal.res);
      return layar;
    }
  }
  return fetch(request).catch(() => caches.match('/offline.html'));
}

self.addEventListener('fetch', (e) => {
  const { request } = e;
  const url = new URL(request.url);
  if (request.method !== 'GET' || url.origin !== location.origin) return;
  if (request.mode === 'navigate') {
    e.respondWith(halaman(e));
  } else if (ASET.test(url.pathname)) {
    e.respondWith(caches.open(CACHE).then(async (c) => {
      const ada = await c.match(request);
      if (ada && url.search) return ada;
      try {
        const res = await fetch(request);
        if (res.ok) {
          await c.delete(request, { ignoreSearch: true }); // buang versi lama
          await c.put(request, res.clone());
        }
        return res;
      } catch (err) {
        const lama = ada || await c.match(request, { ignoreSearch: true }); // tanpa sinyal, versi mana pun boleh
        if (lama) return lama;
        throw err;
      }
    }));
  }
});

const tampilkan = (judul, isi, lain = {}) => self.registration.showNotification(judul, { body: isi, icon: '/ikon/192.png', badge: '/ikon/lencana.png', lang: 'id', ...lain });
const kabariHalaman = () => self.clients.matchAll({ type: 'window' }).then((cs) => cs.forEach((c) => c.postMessage('pesan-baru')));

const kelihatan = async () => (await self.clients.matchAll({ type: 'window' })).some((c) => c.visibilityState === 'visible');

/* Alarm diulang tiap 7 detik, sampai lima kali, dan berhenti begitu notifikasinya dijawab atau aplikasinya dibuka. */
async function bunyikan(judul, isi, opsi) {
  if (await kelihatan()) return tampilkan(judul, isi, { ...opsi, silent: true }); // aplikasinya sendiri yang berbunyi
  opsi = { ...opsi, renotify: true, vibrate: [400, 150, 400, 150, 400, 600, 400, 150, 400, 150, 400] };
  await tampilkan(judul, isi, opsi);
  for (let kali = 1; kali < 5; kali++) {
    await new Promise((r) => setTimeout(r, 7000));
    if (!(await self.registration.getNotifications({ tag: opsi.tag })).length || await kelihatan()) return;
    await tampilkan(judul, isi, opsi);
  }
}

self.addEventListener('push', (e) => {
  let d = {};
  try { d = e.data.json(); } catch { /* tetap tampilkan pemberitahuan umum */ }
  const aksi = d.aksi || [];
  e.waitUntil(Promise.all([
    (d.alarm ? bunyikan : tampilkan)(d.title || 'Reminder Pay Pay', d.body || 'Ada pesan baru.', {
      ...(d.tag && { tag: d.tag, renotify: !d.alarm }),
      ...(d.alarm && { requireInteraction: true }),
      actions: aksi.map(({ action, title }) => ({ action, title })),
      data: { url: d.url || '/', aksi: Object.fromEntries(aksi.map((a) => [a.action, a.url])) },
    }),
    kabariHalaman(),
  ]));
});

// Tombol di notifikasi: catat langsung, tanpa membuka aplikasi.
async function jawab(url, tag, buka) {
  let hasil;
  try {
    const res = await fetch(url, { method: 'POST', headers: { Accept: 'application/json' } });
    if (!res.ok) throw 0;
    hasil = await res.json();
  } catch {
    return tampilkan('Belum tercatat', 'Sinyalnya putus atau tombolnya sudah hangus. Ketuk untuk mencatat di aplikasi.', { tag, silent: true, data: { url: buka } });
  }
  await Promise.all([tampilkan(hasil.judul, hasil.isi, { tag, silent: true, data: { url: '/' } }), kabariHalaman()]);
  await new Promise((r) => setTimeout(r, 4000));
  (await self.registration.getNotifications({ tag })).forEach((n) => n.title === hasil.judul && n.close());
}

self.addEventListener('notificationclick', (e) => {
  const { tag, data } = e.notification, aksi = data.aksi?.[e.action];
  e.notification.close();
  if (aksi) return e.waitUntil(jawab(aksi, tag || 'jawaban', data.url));
  const url = new URL(data.url, location.origin).href;
  e.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(async (cs) => {
    for (const c of cs) { try { await c.navigate(url); return await c.focus(); } catch { /* coba jendela lain */ } }
    return self.clients.openWindow(url);
  }));
});

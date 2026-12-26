(() => {
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];
  const csrf = $('meta[name=csrf-token]')?.content; // kosong di halaman tanpa sinyal
  const toastEl = $('.toast');
  let toastTimer;
  try { sessionStorage.removeItem('pembuka'); } catch { /* tidak apa-apa */ } // sudah lewat dari layar pembuka
  if (location.search.includes('langsung=')) history.replaceState(null, '', location.pathname);

  function toast(teks) {
    toastEl.textContent = teks;
    toastEl.hidden = false;
    toastEl.style.opacity = 1;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => { toastEl.style.opacity = 0; setTimeout(() => { toastEl.hidden = true; }, 300); }, 3500);
  }
  if (!toastEl.hidden) toast(toastEl.textContent);

  let berjalan = 0; // selama ada yang dikirim, layar tidak ditimpa dengan isi lama dari server
  async function kirim(url, data, method = 'POST') {
    let res;
    berjalan++;
    try {
      if (!csrf) throw 0;
      const berkas = data instanceof FormData;
      res = await fetch(url, { method, headers: { ...(berkas ? {} : { 'Content-Type': 'application/json' }), Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: berkas ? data : JSON.stringify(data) });
    } catch { throw Object.assign(new Error('Tidak ada koneksi internet. Coba lagi setelah tersambung.'), { putus: true }); } finally { berjalan--; }
    const isi = await res.json().catch(() => ({}));
    if ([401, 419, 423].includes(res.status)) { location.reload(); throw new Error('Sesi habis, halaman dimuat ulang.'); }
    if (res.status === 429) throw new Error('Terlalu cepat. Tunggu sebentar, lalu coba lagi.');
    if (!res.ok) throw Object.assign(new Error(isi.message || 'Belum berhasil. Coba sekali lagi.'), { status: res.status });
    return isi;
  }
  const buat = (tag, teks, cls) => { const e = document.createElement(tag); if (teks != null) e.textContent = teks; if (cls) e.className = cls; return e; };

  const ambil = (k, bawaan) => { try { return JSON.parse(localStorage.getItem(k)) ?? bawaan; } catch { return bawaan; } };
  const taruh = (k, v) => { try { localStorage.setItem(k, JSON.stringify(v)); return true; } catch { return false; } };

  /* Tanpa sinyal: centang dan gelas disimpan di HP dulu, lalu dikirim begitu tersambung */
  const anggota = 'anggota' in document.body.dataset, luring = $('[data-luring]');
  const hariIni = () => new Date().toLocaleDateString('sv'); // 2026-12-31
  function antrekan(aksi) {
    if (!taruh('antre', [...ambil('antre', []), { kode: `${Date.now()}-${Math.random().toString(36).slice(2)}`, tanggal: hariIni(), ...aksi }])) throw new Error('Tidak ada sinyal, dan penyimpanan HP-nya penuh.');
    toast('Tersimpan di HP. Terkirim sendiri kalau sudah ada sinyal.');
  }
  async function kirimAntrean() {
    const antre = ambil('antre', []).slice(0, 200);
    if (!antre.length || !anggota || !$('.nav')) return;
    try { await kirim('/selaras', { aksi: antre }); } catch (err) { if (err.status !== 422) return; } // 422 tidak akan pernah diterima, jadi dibuang
    const kode = antre.map((a) => a.kode);
    taruh('antre', ambil('antre', []).filter((a) => !kode.includes(a.kode)));
    if (location.pathname === '/') location.reload();
  }
  if (luring) {
    const b = ambil('bekal', null), jam = new Date().getHours(), hari = new Date().getDay() || 7;
    document.documentElement.dataset.langit = jam < 4 || jam > 17 ? 'malam' : jam < 11 ? 'pagi' : jam < 15 ? 'siang' : 'sore';
    if (b) {
      const { beres, ml } = b.tanggal === hariIni() ? b : { beres: [], ml: 0 };
      $('.daftar', luring).append(...b.jadwal.filter((j) => j.days.includes(hari)).map((j) => {
        const li = buat('li'), t = buat('button');
        t.type = 'button'; t.dataset.centang = ''; t.dataset.id = j.id; t.setAttribute('aria-pressed', beres.includes(j.id));
        t.innerHTML = `<svg class="i" width="30" height="30" aria-hidden="true"><use href="/ikon/ikon.svg#${j.kind}"/></svg><span class="judul"></span><span class="cek"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.500" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5.500 12.500l4 4L18.500 7.500"/></svg></span>`;
        $('.judul', t).append(j.title, buat('small', j.time.replace(':', '.')));
        li.append(t);
        return li;
      }));
      $('[data-tempat-gelas]', luring).innerHTML = b.gelas; // salinan dari halaman Hari ini
      $('[data-air]', luring).dataset.ml = ml;
      luring.hidden = false;
    }
  }
  function bekali() {
    const asal = $('[data-bekal]'), lama = ambil('bekal', null);
    if (luring ? !lama : !asal) return;
    taruh('bekal', { jadwal: asal ? JSON.parse(asal.dataset.bekal) : lama.jadwal, gelas: $('[data-gelas]').outerHTML, tanggal: hariIni(), beres: $$('[data-centang][aria-pressed=true]').map((c) => +c.dataset.id), ml: +$('[data-air]').dataset.ml });
  }
  if (anggota && location.pathname === '/' && !$('[data-bekal]')) localStorage.removeItem('bekal');

  /* Formulir biasa: cegah terkirim dua kali, tanya dulu sebelum menghapus */
  document.addEventListener('submit', (e) => {
    const f = e.target;
    if (f.dataset.konfirmasi && !confirm(f.dataset.konfirmasi)) return e.preventDefault();
    if (f.method === 'post' && !e.defaultPrevented) setTimeout(() => $$('button', f).forEach((b) => { b.disabled = true; }));
  });
  addEventListener('pageshow', (e) => { if (e.persisted) location.reload(); });

  /* Percikan kecil: hati, bintang, atau sinar yang menyebar dari satu titik lalu hilang */
  const gerak = !matchMedia('(prefers-reduced-motion: reduce)').matches;
  const BENTUK = {
    hati: 'M12 19.5C6.500 15.800 4 13 4 9.700A4.300 4.300 0 0 1 12 7.600a4.300 4.300 0 0 1 8 2.100c0 3.300-2.500 6.100-8 9.800z',
    sinar: 'M12 4c1 5 3 7 8 8-5 1-7 3-8 8-1-5-3-7-8-8 5-1 7-3 8-8z',
  };
  function percik(el, bentuk = 'sinar', banyak = 7, jauh = 54) {
    const r = el?.getBoundingClientRect();
    if (!r || r.bottom < 0 || r.top > innerHeight) return false; // tidak kelihatan
    if (!gerak) return true;
    // Di dalam dialog, percikannya harus ikut di lapisan atas supaya kelihatan.
    const wadah = el.closest('dialog') || document.body;
    for (let i = 0; i < banyak; i++) {
      const s = document.createElementNS('http://www.w3.org/2000/svg', 'svg'), p = document.createElementNS('http://www.w3.org/2000/svg', 'path');
      const arah = (i / banyak) * 2 * Math.PI + Math.random() * .5, d = jauh * (.7 + Math.random() * .6), besar = 14 + Math.random() * 10;
      p.setAttribute('d', BENTUK[bentuk]); p.setAttribute('fill', 'currentColor');
      s.setAttribute('viewBox', '0 0 24 24'); s.setAttribute('width', besar); s.setAttribute('height', besar); s.setAttribute('aria-hidden', 'true');
      s.classList.add('percik'); if (bentuk === 'hati') s.classList.add('merah');
      s.style.left = `${r.left + r.width / 2}px`; s.style.top = `${r.top + r.height / 2}px`;
      s.style.setProperty('--x', `${Math.cos(arah) * d}px`); s.style.setProperty('--y', `${Math.sin(arah) * d - (bentuk === 'hati' ? 40 : 0)}px`); s.style.setProperty('--p', `${Math.random() * 80 - 40}deg`);
      s.append(p); wadah.append(s);
      setTimeout(() => s.remove(), 850);
    }
    return true;
  }

  /* Langit berhenti bergerak waktu tidak kelihatan, supaya hemat baterai */
  const langit = $('.langit:not(.penuh)');
  if (langit) new IntersectionObserver(([e]) => langit.classList.toggle('diam', !e.isIntersecting)).observe(langit);

  /* Dialog: ketuk di luar atau tombol silang untuk menutup */
  $$('dialog').forEach((d) => {
    d.addEventListener('click', (e) => { if (e.target === d && d.matches('.menu-catat')) d.close(); });
    $('[data-tutup]', d)?.addEventListener('click', () => d.close());
  });

  /* Tombol kuning: foto dulu, atau catat biasa */
  const menuCatat = $('#menu-catat'), layar = $('#layar-foto');
  document.addEventListener('click', (e) => {
    const a = e.target.closest('[data-catat]');
    if (!a || !menuCatat || e.ctrlKey || e.metaKey) return;
    e.preventDefault();
    a.closest('dialog')?.close();
    const slot = a.dataset.catat;
    menuCatat.classList.toggle('hanya-makan', !!slot);
    if (slot) { const r = $(`[name=slot][value="${slot}"]`, layar); if (r) { r.checked = true; namaSlot(); } }
    const tulis = $('[data-tulis-makan]');
    tulis.href = `${tulis.pathname}${slot ? `?slot=${slot}` : ''}#makan`;
    menuCatat.showModal();
  });
  const namaSlot = () => { $('[data-nama-slot]', layar).textContent = $('[name=slot]:checked + span', layar).textContent; };

  if (layar) {
    const kanvas = $('canvas', layar), form = $('form', layar), salah = $('.salah', form), bagi = $('[name=bagikan]', form), ket = $('[data-ket-bagi]', form);
    const keterangan = () => { ket.textContent = bagi.checked ? ket.dataset.ya : ket.dataset.tidak; };
    bagi.addEventListener('change', keterangan); keterangan();
    $$('[name=slot]', layar).forEach((r) => r.addEventListener('change', namaSlot));
    const gagal = (teks) => { salah.textContent = teks; salah.hidden = !teks; };

    // Digambar ulang di kanvas: ukurannya mengecil, dan lokasi di dalam berkas foto tidak ikut terkirim.
    $$('[data-ambil-foto]').forEach((input) => input.addEventListener('change', async () => {
      const berkas = input.files[0];
      input.value = '';
      if (!berkas) return;
      try {
        const gambar = await createImageBitmap(berkas), skala = Math.min(1, 1440 / Math.max(gambar.width, gambar.height));
        kanvas.width = Math.round(gambar.width * skala); kanvas.height = Math.round(gambar.height * skala);
        const g = kanvas.getContext('2d');
        g.imageSmoothingQuality = 'high'; g.drawImage(gambar, 0, 0, kanvas.width, kanvas.height);
        gambar.close();
        const satu = document.createElement('canvas'); satu.width = satu.height = 1;
        const s = satu.getContext('2d'); s.imageSmoothingQuality = 'high'; s.drawImage(kanvas, 0, kanvas.height * .7, kanvas.width, kanvas.height * .3, 0, 0, 1, 1); // warna bawah foto, buat latar panelnya
        layar.style.setProperty('--rata', `rgb(${[...s.getImageData(0, 0, 1, 1).data].slice(0, 3).map((v) => Math.round(v * .7)).join(' ')})`);
      } catch {
        menuCatat.close();
        return layar.open ? gagal('Foto ini belum bisa dibaca. Coba ambil lewat kamera.') : toast('Foto ini belum bisa dibaca. Coba ambil lewat kamera.');
      }
      gagal('');
      menuCatat.close();
      if (!layar.open) layar.showModal();
    }));

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const btn = $('.tombol', form), teks = btn.textContent;
      btn.disabled = true; btn.textContent = 'Menyimpan…'; gagal('');
      try {
        const data = new FormData(form);
        data.set('bagikan', bagi.checked ? 1 : 0);
        data.set('foto', await new Promise((r) => kanvas.toBlob(r, 'image/jpeg', .86)), 'foto.jpg');
        const { ke } = await kirim(form.action, data);
        layar.classList.add('terkirim');
        setTimeout(() => { location.href = ke; }, gerak ? 450 : 0);
      } catch (err) { gagal(err.message); btn.disabled = false; btn.textContent = teks; }
    });
  }

  /* Hati dari pendamping. Kartu dan layar penuh menunjuk foto yang sama, jadi berubah bersamaan. */
  const kartu = (id) => $$('[data-foto]').filter((k) => JSON.parse(k.dataset.foto).id === id);
  const ubah = (id, isi) => kartu(id).forEach((k) => { k.dataset.foto = JSON.stringify({ ...JSON.parse(k.dataset.foto), ...isi }); });
  const lihat = $('#lihat-foto');
  let dibuka = null;
  document.addEventListener('click', async (e) => {
    const h = e.target.closest('button[data-hati]');
    if (!h) return;
    const foto = h.closest('[data-foto]') ? JSON.parse(h.closest('[data-foto]').dataset.foto) : dibuka;
    const suka = h.getAttribute('aria-pressed') !== 'true';
    const pasang = (v) => { ubah(foto.id, { hati: v }); [...kartu(foto.id).map((k) => $('[data-hati]', k)), lihat.open && $('[data-hati]', lihat)].forEach((b) => b && b.setAttribute('aria-pressed', v)); };
    pasang(suka);
    if (suka) percik(h, 'hati', 8, 60);
    try { await kirim(foto.suka, { suka }); } catch (err) { pasang(!suka); lihat.close(); toast(err.message); }
  });

  /* Lihat foto penuh */
  document.addEventListener('click', (e) => {
    const k = e.target.closest('.buka')?.closest('[data-foto]');
    if (!k) return;
    dibuka = JSON.parse(k.dataset.foto);
    const img = $('[data-besar]', lihat);
    img.src = $('img', k).src; // yang kecil sudah ada di HP, jadi langsung tampil
    img.alt = `Foto ${dibuka.judul}`;
    const besar = new Image(), id = dibuka.id;
    besar.onload = () => { if (dibuka?.id === id) img.src = besar.src; };
    besar.src = dibuka.besar;
    $('#judul-lihat').textContent = dibuka.judul;
    $('[data-ket]', lihat).textContent = dibuka.ket + (dibuka.hati && dibuka.atur ? `. ${dibuka.dari} kasih hati.` : '');
    $('[data-hati]', lihat)?.setAttribute('aria-pressed', dibuka.hati);
    const ada = $('[data-ada-hati]', lihat); if (ada) ada.hidden = !dibuka.hati;
    const bagikan = $('[data-bagikan]', lihat); if (bagikan) bagikan.checked = dibuka.bagi;
    const hapus = $('[data-hapus-foto]', lihat); if (hapus) hapus.action = dibuka.atur;
    lihat.showModal();
  });
  lihat?.addEventListener('close', () => { $('[data-besar]', lihat).removeAttribute('src'); dibuka = null; });
  $('[data-bagikan]')?.addEventListener('change', async (e) => {
    const { id, atur } = dibuka, bagikan = e.target.checked;
    try {
      await kirim(atur, { bagikan }, 'PATCH');
      ubah(id, { bagi: bagikan });
      kartu(id).forEach((k) => { $('[data-pribadi]', k).hidden = bagikan; });
    } catch (err) { e.target.checked = !bagikan; lihat.close(); toast(err.message); }
  });

  /* Baru menyimpan foto: perlihatkan hasilnya */
  $('.potret.baru')?.scrollIntoView({ block: 'center', behavior: gerak ? 'smooth' : 'auto' });

  /* Hati baru dirayakan sekali saja */
  let sudah = [];
  try { sudah = JSON.parse(localStorage.hati || '[]'); } catch { /* penyimpanan browser dimatikan */ }
  const rayakan = () => $$('[data-foto] span[data-ada-hati]:not([hidden])').forEach((h) => {
    const { id } = JSON.parse(h.closest('[data-foto]').dataset.foto);
    if (sudah.includes(id)) return;
    new IntersectionObserver(([e], o) => {
      if (!e.isIntersecting) return;
      o.disconnect();
      h.classList.add('baru'); percik(h, 'hati', 8, 60);
      sudah = [...sudah, id].slice(-60);
      try { localStorage.hati = JSON.stringify(sudah); } catch { /* tidak apa-apa, nanti dirayakan lagi */ }
    }, { threshold: 1 }).observe(h);
  });
  rayakan();

  /* Centang jadwal: baris, titik di langit, dan ajakan di atas ikut berubah */
  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-centang]');
    if (!btn) return;
    const done = btn.getAttribute('aria-pressed') !== 'true';
    const titik = $(`[data-titik="${btn.dataset.id}"]`);
    const pasang = (v) => {
      btn.setAttribute('aria-pressed', v);
      btn.classList.toggle('baru', v);
      titik?.classList.toggle('jadi', v);
      titik?.classList.toggle('baru', v);
    };
    pasang(done);
    if (done && !percik(titik)) percik($('.cek', btn));
    btn.disabled = true;
    try {
      const r = await kirim(btn.dataset.centang, { done, fase: document.documentElement.dataset.langit });
      $('[data-kemajuan]').textContent = r.kalimat;
      $('[data-tanda]')?.setAttribute('aria-label', `${r.done} dari ${r.total} jadwal sudah beres`);
      if (done && r.done === r.total) percik($('.langit .surya'), 'sinar', 14, 130); // semua beres
      $('[data-atas]').innerHTML = r.atas; // potongan Blade dari server sendiri, isinya sudah di-escape
    } catch (err) {
      if (err.putus && (anggota || luring)) {
        antrekan({ jenis: 'centang', item: +btn.dataset.id, done });
        $('[data-kemajuan]').textContent = `${$$('[data-centang][aria-pressed=true]').length} dari ${$$('[data-centang]').length} beres`;
      } else { pasang(!done); toast(err.message); }
    }
    btn.disabled = false;
    bekali();
  });
  document.addEventListener('click', (e) => { const b = e.target.closest('[data-beres]'); if (b) $(`[data-centang][data-id="${b.dataset.beres}"]`)?.click(); });

  /* Perasaan malam ini */
  $$('[data-rasa] button').forEach((b) => b.addEventListener('click', async () => {
    const f = b.closest('form'), lama = $('[aria-pressed=true]', f);
    const pilih = (x) => $$('button', f).forEach((y) => y.setAttribute('aria-pressed', y === x));
    pilih(b);
    try { await kirim(f.dataset.rasa, { mood: +b.value }); toast('Tercatat.'); } catch (err) { pilih(lama); toast(err.message); }
  }));

  /* Minum: ketuk gelas ke-n untuk mengisi sampai situ, ketuk gelas terakhir yang penuh untuk menguranginya */
  const air = $('[data-air]');
  if (air) {
    const gelas = $$('[data-gelas] button', air);
    let ml = +air.dataset.ml, giliran = Promise.resolve();
    const tampil = (tuang = -1) => {
      air.dataset.ml = ml;
      $('[data-air-teks]', air).textContent = (ml / 250).toLocaleString('id-ID', { maximumFractionDigits: 1 });
      gelas.forEach((g, i) => {
        g.classList.toggle('penuh', ml >= (i + 1) * 250);
        g.classList.toggle('berikut', i === Math.floor(ml / 250));
        g.classList.toggle('tuang', i === tuang);
        g.setAttribute('aria-pressed', ml >= (i + 1) * 250);
      });
    };
    const isi = (tujuan) => {
      const beda = Math.min(6000, Math.max(0, tujuan)) - ml;
      if (!beda) return;
      ml += beda;
      const ke = beda > 0 ? Math.ceil(ml / 250) - 1 : -1;
      tampil(ke);
      if (ke === gelas.length - 1) percik(gelas[ke], 'sinar', 10, 80);
      giliran = giliran.then(async () => {
        try { await kirim(air.dataset.air, { ml: beda }); } catch (err) {
          if (err.putus && (anggota || luring)) antrekan({ jenis: 'air', ml: beda });
          else { ml -= beda; tampil(); toast(err.message); }
        }
        bekali();
      });
    };
    gelas.forEach((g, i) => g.addEventListener('click', () => isi((ml >= (i + 1) * 250 && ml < (i + 2) * 250 ? i : i + 1) * 250)));
    $('[data-tambah-gelas]', air).addEventListener('click', () => isi(ml + 250));
    tampil();
  }
  bekali();
  kirimAntrean();
  addEventListener('online', () => (luring ? location.reload() : kirimAntrean()));

  /* Alarm: muncul dan berbunyi di halaman mana pun, tepat di jamnya, walau sinyalnya lagi putus */
  const alarm = $('#alarm');
  let alarmKini = null, alarmSejak = 0;
  const alarmDitutup = () => ambil('alarm-tutup', []).filter((k) => k.startsWith(hariIni()));
  const dering = alarm && (() => {
    const a = new Audio(), bisu = $('[data-bisu]', alarm);
    let siap, getar, batas;
    a.loop = true;
    // Diunduh utuh lebih dulu, supaya tidak menunggu jaringan waktu jamnya tiba.
    const muat = () => siap ??= fetch(alarm.dataset.bunyi).then((r) => { if (!r.ok) throw 0; return r.blob(); }).then((b) => { a.src = URL.createObjectURL(b); }).catch(() => { siap = null; });
    setTimeout(muat, 1500);
    // iPhone baru mengizinkan suara setelah layarnya disentuh, jadi sentuhan pertama dipakai untuk meminta izinnya.
    for (const x of ['touchend', 'click', 'keydown']) addEventListener(x, () => { if (a.paused) a.load(); }, { once: true, capture: true });
    const henti = () => { clearTimeout(batas); clearInterval(getar); a.pause(); navigator.vibrate?.(0); bisu.hidden = true; };
    const mulai = async () => {
      henti();
      const goyang = () => navigator.vibrate?.([400, 150, 400, 150, 400]);
      goyang(); getar = setInterval(goyang, 2600);
      batas = setTimeout(henti, 120e3);
      try { navigator.audioSession.type = 'playback'; } catch { /* hanya ada di iPhone: tetap bunyi di mode senyap */ }
      await muat();
      try { a.currentTime = 0; await a.play(); } catch (err) {
        if (err.name !== 'NotAllowedError' || !alarm.open) return;
        bisu.hidden = false;
        for (const x of ['pointerup', 'keydown']) addEventListener(x, () => { if (alarm.open && a.paused) mulai(); }, { once: true, capture: true });
      }
      if (!alarm.open) henti(); // keburu ditutup
    };
    return { mulai, henti };
  })();
  function bunyikan(a, sejak = performance.now()) {
    const kunci = `${hariIni()} ${a.kunci}`, sama = alarm.open && alarmKini?.kunci === a.kunci;
    if (!sama && !a.contoh && !a.paksa && alarmDitutup().includes(kunci)) return;
    alarmKini = a;
    $('.i use', alarm).setAttribute('href', $('.i use', alarm).getAttribute('href').replace(/#.*/, `#${a.jenis}`));
    $('[data-jam]', alarm).textContent = `Jam ${a.jam}`;
    $('h2', alarm).textContent = a.judul;
    $('#isi-alarm').textContent = a.isi;
    $('[data-alarm-sudah]', alarm).textContent = a.aksi[0].title;
    const tunda = $('[data-alarm-tunda]', alarm);
    tunda.hidden = !a.aksi[1]; tunda.textContent = a.aksi[1]?.title ?? '';
    tunda.disabled = !a.aksi[1]?.url; // alamatnya menyusul dari server, sepersekian detik kemudian
    if (sama) return;
    alarmSejak = sejak;
    if (!alarm.open) alarm.showModal();
    if (a.umur < 150) dering.mulai(); // yang sudah lama lewat cukup ditampilkan
  }
  if (alarm) {
    alarm.addEventListener('close', () => {
      dering.henti();
      if (!alarmKini.contoh) taruh('alarm-tutup', [...alarmDitutup(), `${hariIni()} ${alarmKini.kunci}`]);
      // Yang di laci notifikasi ikut hilang, supaya tidak berbunyi lagi setelah dijawab di sini.
      navigator.serviceWorker?.getRegistration().then((r) => r?.getNotifications({ tag: `alarm-${alarmKini.item}` })).then((n) => n?.forEach((x) => x.close())).catch(() => {});
    });
    $('[data-alarm-sudah]', alarm).addEventListener('click', async () => {
      const a = alarmKini, baris = $(`[data-centang][data-id="${a.item}"]`);
      alarm.close();
      if (a.contoh) return;
      if (baris) { if (baris.getAttribute('aria-pressed') === 'false') baris.click(); return; }
      try { await kirim(a.aksi[0].url ?? `/centang/${a.item}`, { done: true }); toast('Tercatat.'); } catch (err) {
        if (err.putus) antrekan({ jenis: 'centang', item: a.item, done: true }); else toast(err.message);
      }
    });
    $('[data-alarm-tunda]', alarm).addEventListener('click', async () => {
      const { url } = alarmKini.aksi[1];
      alarm.close();
      try { toast((await kirim(url, {})).isi); periksa(); } catch (err) { toast(err.message); }
    });
    $('[data-coba-alarm]')?.addEventListener('click', () => bunyikan({ contoh: true, kunci: 'contoh', item: 'contoh', jenis: 'alarm', jam: new Date().toTimeString().slice(0, 5).replace(':', '.'), judul: 'Begini bunyinya', isi: 'Belum kedengaran? Naikkan volume media di HP kamu.', umur: 0, aksi: [{ title: 'Kedengaran' }] }));
  }

  /* Samakan isi satu wadah dengan versi baru dari server. Yang tidak berubah dan yang bertanda data-tetap tidak disentuh. */
  function samakan(lama, baru) {
    if (!lama || !baru) return;
    const cocok = (a, b) => (a.dataset.tetap ? a.dataset.tetap === b.dataset.tetap : a.outerHTML === b.outerHTML);
    let ini = lama.firstElementChild;
    for (const b of [...baru.children]) {
      let cari = ini;
      while (cari && !cocok(cari, b)) cari = cari.nextElementSibling;
      if (!cari) { lama.insertBefore(document.adoptNode(b), ini); continue; }
      while (ini !== cari) { const n = ini.nextElementSibling; ini.remove(); ini = n; }
      ini = ini.nextElementSibling;
    }
    while (ini) { const n = ini.nextElementSibling; ini.remove(); ini = n; }
  }
  const HIDUP = ['/', '/pantau', '/pesan'].includes(location.pathname);
  const obrolan = $('.obrolan');
  const keBawah = (halus) => scrollTo({ top: document.body.scrollHeight, behavior: halus && gerak ? 'smooth' : 'auto' });
  /** Ambil halaman ini lagi dan tukar bagian yang berubah. Posisi gulir dan tulisan yang belum dikirim tetap ada. */
  async function segarkan() {
    if (berjalan) return false;
    const res = await fetch(location.href, { headers: { Accept: 'text/html' }, cache: 'no-store', signal: AbortSignal.timeout(15e3) });
    if (res.redirected) { location.reload(); return false; } // terkunci PIN atau sudah keluar
    if (!res.ok) return false;
    const baru = new DOMParser().parseFromString(await res.text(), 'text/html');
    if (berjalan) return false;
    const diBawah = innerHeight + scrollY > document.body.scrollHeight - 160, banyak = obrolan?.children.length;
    for (const s of ['.kepala', '.isi', '.ruang', '.obrolan']) samakan($(s), $(s, baru));
    for (const s of ['[data-tanda]', '.bintang-teman']) {
      const a = $(s), b = $(s, baru);
      if (a && b && a.outerHTML !== b.outerHTML) a.replaceWith(document.adoptNode(b)); else if (!a && b) $('.langit').append(document.adoptNode(b)); else if (a && !b) a.remove();
    }
    if (obrolan && obrolan.children.length > banyak) { obrolan.lastElementChild.classList.add('masuk'); if (diBawah) keBawah(true); }
    rayakan(); bekali(); ajakNotif();
    return true;
  }

  /* Kabar: tanya server tiap beberapa detik, jadi alarm, pesan, dan pantauan muncul tanpa pindah halaman */
  const isiKabar = document.body.dataset.kabar, jeda = location.pathname === '/pesan' ? 5e3 : HIDUP ? 8e3 : 15e3;
  let kabar = null, sidik = null, detak, tepat, bertanya = false, tanyaLagi = false;
  async function terima(k, dikirim) {
    const lama = kabar;
    kabar = k;
    $$('[data-lencana]').forEach((l) => { l.hidden = !k.belum || location.pathname === '/pesan'; l.firstElementChild.textContent = k.belum; });
    const terlihat = location.pathname === '/pesan' || (location.pathname === '/' && scrollY < 200); // pesannya sendiri sudah muncul di layar
    if (lama && k.pesan && k.pesan.id !== lama.pesan?.id && !terlihat) toast(`${k.pesan.dari}: ${k.pesan.isi}`);
    if (alarm) {
      if (k.alarm) bunyikan(k.alarm, dikirim); else if (alarm.open && !alarmKini.contoh && dikirim > alarmSejak) alarm.close(); // sudah dijawab dari notifikasi
      clearTimeout(tepat);
      if (k.berikut) tepat = setTimeout(() => { bunyikan(k.berikut); periksa(); }, k.berikut.dalam * 1000 + 250);
    }
    const sibuk = $('dialog[open]') || $$('textarea').some((t) => t.value) || $('.rekaman:not([hidden])');
    if (k.fase !== document.documentElement.dataset.langit && HIDUP && !sibuk && !location.search.includes('jam=')) return location.reload(); // langitnya ganti waktu
    sidik ??= k.sidik;
    if (HIDUP && k.sidik && k.sidik !== sidik && await segarkan()) sidik = k.sidik;
  }
  async function periksa() {
    if (isiKabar === undefined) return;
    if (bertanya) { tanyaLagi = true; return; }
    bertanya = true; clearTimeout(detak);
    const dikirim = performance.now();
    try {
      const res = await fetch('/kabar', { headers: { Accept: 'application/json' }, cache: 'no-store', signal: AbortSignal.timeout(12e3) });
      if (res.status === 401) return location.reload();
      if (res.ok) await terima(await res.json(), dikirim);
    } catch { /* lagi tidak ada sinyal, tanya lagi nanti */ }
    bertanya = false;
    if (tanyaLagi) { tanyaLagi = false; return periksa(); }
    if (!document.hidden) detak = setTimeout(periksa, jeda);
  }
  function mulaiKabar() {
    if (isiKabar === undefined) return;
    if (isiKabar) {
      const k = JSON.parse(isiKabar);
      if (location.search.includes('alarm=')) { if (k.alarm) k.alarm.paksa = true; history.replaceState(null, '', location.pathname); } // dibuka dari notifikasinya
      terima(k, performance.now()); detak = setTimeout(periksa, jeda);
    } else periksa();
    document.addEventListener('visibilitychange', () => (document.hidden ? clearTimeout(detak) : periksa()));
    addEventListener('online', periksa);
  }

  /* Kalender: ketuk satu hari untuk melihat rinciannya */
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-hari]');
    if (!btn) return;
    $$('[data-hari]').forEach((b) => b.setAttribute('aria-pressed', b === btn));
    $('[data-hari-teks]').textContent = btn.dataset.hari;
  });

  /* Profil: tampilkan kolom hanya kalau relevan */
  const target = $('[data-kolom-target]');
  const aturTarget = () => { if (target) target.hidden = $('[data-tujuan]:checked')?.value !== 'turun'; };
  $$('[data-tujuan]').forEach((r) => r.addEventListener('change', aturTarget));
  aturTarget();
  $$('[data-buka]').forEach((s) => {
    const atur = () => { $(`[data-dibuka="${s.dataset.buka}"]`).hidden = !s.checked; };
    s.addEventListener('change', atur); atur();
  });

  /* Pengingat: pilih soal, kalimat, dan kapan dikirim */
  const pilihan = $('[data-kalimat]');
  if (pilihan) {
    const siap = JSON.parse(pilihan.dataset.kalimat), wadah = $('.kalimat', pilihan), isi = $('#body');
    const soal = () => $('[data-soal]:checked').value;
    const tandai = () => $$('button', wadah).forEach((b) => b.setAttribute('aria-pressed', b.textContent === isi.value));
    const tampil = (daftar) => { wadah.replaceChildren(...daftar.map((k) => { const b = buat('button', k); b.type = 'button'; b.addEventListener('click', () => { isi.value = k; tandai(); }); return b; })); tandai(); };
    tampil(siap[soal()]);
    isi.addEventListener('input', tandai);
    $$('[data-soal]').forEach((r) => r.addEventListener('change', () => {
      // Tulisan sendiri tidak ditimpa waktu ganti soal.
      const bawaan = !isi.value || $$('button', wadah).some((b) => b.textContent === isi.value);
      if (bawaan) isi.value = siap[soal()][0];
      tampil(siap[soal()]);
    }));
    const ai = $('[data-tulis]');
    ai?.addEventListener('click', async () => {
      const teks = ai.textContent;
      ai.disabled = true; ai.textContent = 'Sebentar…';
      try { tampil((await kirim(ai.dataset.tulis, { tentang: soal(), gaya: $('#gaya').value })).kalimat); } catch (err) { toast(err.message); }
      ai.disabled = false; ai.textContent = teks;
    });
    const jam = $('[data-atur-jam]'), tombol = $('[data-tombol-kirim]'), langsung = tombol.textContent;
    $$('[name=kapan]').forEach((r) => r.addEventListener('change', () => {
      const terjadwal = $('[data-terjadwal]').checked;
      jam.hidden = jam.disabled = !terjadwal;
      tombol.textContent = terjadwal ? 'Simpan pengingat' : langsung.startsWith('Kirim') ? langsung : 'Kirim sekarang';
    }));
  }

  /* Contoh pesan */
  $$('[data-contoh] input').forEach((r) => r.addEventListener('click', () => { const t = $(r.closest('[data-contoh]').dataset.contoh); t.value = r.value; t.focus(); }));

  /* Pengingat aktif atau mati */
  $$('[data-aktif]').forEach((s) => s.addEventListener('change', async () => {
    try { await kirim(s.dataset.aktif, { active: s.checked }, 'PATCH'); s.closest('li').classList.toggle('mati', !s.checked); } catch (err) { s.checked = !s.checked; toast(err.message); }
  }));

  /* Saklar yang langsung tersimpan */
  const saklar = (atribut, url, isi, metode = 'PATCH') => $$(`[data-${atribut}]`).forEach((s) => s.addEventListener('change', async () => {
    try { await kirim(url(s), isi(s), metode); if ('segarkan' in s.dataset) location.reload(); } catch (err) { s.checked = !s.checked; toast(err.message); }
  }));
  saklar('alarm', (s) => s.dataset.alarm, (s) => ({ alarm: s.checked }));
  saklar('pilihan', () => '/akun/pilihan', (s) => ({ nama: s.dataset.pilihan, nilai: s.checked }));
  saklar('jalan', (s) => s.dataset.jalan, (s) => ({ jalan: s.checked }), 'POST');

  /* Ide menu, dan memasangnya ke jadwal */
  const ide = $('[data-ide]');
  ide?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = e.submitter, isi = Object.fromEntries(new FormData(ide, btn)), teks = btn.textContent, hasil = $('[data-hasil-ide]'), slot = $('[name=slot]:checked', ide), waktu = $('span', slot.parentElement).textContent.toLowerCase();
    $$('button', ide).forEach((b) => { b.disabled = true; }); btn.textContent = 'Sebentar…';
    const pasang = async (menu, tombol) => {
      tombol.disabled = true;
      try { toast((await kirim(ide.dataset.pakai, { slot: slot.value, menu })).teks); tombol.textContent = 'Sudah di jadwal'; } catch (err) { toast(err.message); tombol.disabled = false; }
    };
    try {
      const r = await kirim(ide.dataset.ide, isi), minggu = 'seminggu' in isi, pilih = [];
      hasil.replaceChildren();
      if (r.catatan) hasil.append(buat('p', r.catatan, 'balon'));
      if (!r.menu.length) hasil.append(buat('p', 'Belum ada menu yang cocok dengan bahan yang kamu hindari. Coba waktu makan lain.', 'balon'));
      r.menu.forEach((m) => {
        const k = buat('article', null, 'balon lebar resep'), ul = buat('ul');
        m.bahan.forEach((b) => ul.append(buat('li', b)));
        k.append(buat('h3', m.nama), ul, buat('p', m.cara));
        if (m.alasan) k.append(buat('p', m.alasan, 'redup kecil'));
        if (minggu) {
          const l = buat('label', null, 'saklar polos'), s = buat('input'); s.type = 'checkbox'; s.checked = true; s.setAttribute('role', 'switch');
          l.append(buat('b', 'Pakai menu ini'), s); k.append(l); pilih.push([s, m]);
        } else {
          const t = buat('button', `Jadikan ${waktu}`, 'tombol kedua'); t.type = 'button'; t.addEventListener('click', () => pasang([m], t)); k.append(t);
        }
        hasil.append(k);
      });
      if (minggu && r.menu.length) {
        const t = buat('button', 'Pasang ke jadwal', 'tombol'); t.type = 'button';
        t.addEventListener('click', () => { const m = pilih.filter(([s]) => s.checked).map(([, x]) => x); if (m.length) pasang(m, t); else toast('Pilih minimal satu menu dulu.'); });
        hasil.append(t);
      }
      hasil.append(buat('p', r.dariAi ? 'Dibuat AI, jadi bisa keliru.' : 'Dari menu simpanan.', 'balon kecil'));
      btn.textContent = btn.dataset.teksLagi || teks;
    } catch (err) { hasil.replaceChildren(buat('p', err.message, 'balon salah')); btn.textContent = teks; }
    $$('button', ide).forEach((b) => { b.disabled = false; });
  });

  /* Tanya AI: percakapan hanya ada di layar ini, tidak disimpan */
  const tanya = $('[data-tanya]');
  tanya?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const kotak = $('textarea', tanya), btn = $('button', tanya), hasil = $('[data-hasil-tanya]'), teks = kotak.value.trim();
    if (btn.disabled) return;
    const jawab = buat('p', null, 'balon masuk'), titik = buat('span', null, 'mengetik');
    titik.append(buat('i'), buat('i'), buat('i')); jawab.append(titik, buat('span', 'Sebentar', 'sr'));
    hasil.append(buat('p', teks, 'balon aku masuk'), jawab);
    jawab.scrollIntoView({ block: 'center' });
    kotak.value = ''; btn.disabled = true;
    try {
      const r = await kirim(tanya.dataset.tanya, { pertanyaan: teks });
      jawab.textContent = r.jawaban;
      if (r.dariAi) jawab.append(buat('small', 'Dibuat AI, bisa keliru. Bukan pengganti dokter atau ahli gizi.'));
    } catch (err) { jawab.textContent = err.message; jawab.classList.add('salah'); kotak.value = teks; }
    btn.disabled = false;
    jawab.scrollIntoView({ block: 'center' });
  });

  /* Grafik berat: punggung bukit = rata-rata 7 hari, titik = hasil timbang */
  $$('[data-grafik]').forEach((el) => {
    const data = JSON.parse(el.dataset.grafik).map((d) => ({ ...d, t: Date.parse(`${d.tgl}T00:00:00`) }));
    const tujuan = el.dataset.target ? +el.dataset.target : null, sembunyi = 'sembunyi' in el.dataset;
    const angka = (n) => n.toLocaleString('id-ID', { maximumFractionDigits: 1 });
    const tgl = (t) => new Date(t).toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
    const s = (tag, a, teks) => { const n = document.createElementNS('http://www.w3.org/2000/svg', tag); for (const k in a) n.setAttribute(k, a[k]); if (teks != null) n.textContent = teks; return n; };
    const tip = buat('div', null, 'petunjuk'); tip.hidden = true;

    function gambar() {
      const W = el.clientWidth, H = 250, tepi = (W - Math.min(W, 600)) / 2 + 24, atas = 34, bawah = 92;
      const semua = data.flatMap((d) => [d.kg, d.rata]);
      let lo = Math.min(...semua), hi = Math.max(...semua);
      // Target ikut digambar hanya kalau dekat, supaya naik turunnya berat tetap terbaca.
      const adaTarget = tujuan && tujuan >= lo - 4 && tujuan <= hi + 4;
      if (adaTarget) { lo = Math.min(lo, tujuan); hi = Math.max(hi, tujuan); }
      if (hi - lo < 2) { const c = (hi + lo) / 2; lo = c - 1; hi = c + 1; }
      const t0 = data[0].t, t1 = data.at(-1).t;
      const x = (t) => tepi + ((t - t0) / (t1 - t0)) * (W - 2 * tepi);
      const y = (v) => atas + ((hi - v) / (hi - lo)) * (H - atas - bawah);
      const p = data.map((d) => [x(d.t), y(d.rata)]);
      const lereng = `M0 ${p[0][1]}H${p[0][0]}` + p.slice(1).map(([a, b], i) => { const [c, d] = p[i], m = (a + c) / 2; return `C${m} ${d} ${m} ${b} ${a} ${b}`; }).join('');
      const svg = s('svg', { viewBox: `0 0 ${W} ${H}`, role: 'img', 'aria-label': sembunyi ? 'Arah berat badan. Angkanya disembunyikan.' : `Rata-rata berat dari ${angka(data[0].rata)} kg menjadi ${angka(data.at(-1).rata)} kg${tujuan ? `, target ${angka(tujuan)} kg` : ''}` });
      svg.append(s('path', { class: 'tanah', d: `${lereng}H${W}V${H}H0Z` }), s('path', { class: 'punggung', d: `${lereng}H${W}` }));
      data.forEach((d) => svg.append(s('circle', { class: 'timbang', cx: x(d.t), cy: y(d.kg), r: 4 })));
      svg.append(s('circle', { class: 'ujung', cx: p.at(-1)[0], cy: p.at(-1)[1], r: 8 }));
      if (!sembunyi) svg.append(s('text', { class: 'di-langit', x: tepi - 4, y: Math.min(y(data[0].kg), p[0][1]) - 12 }, angka(data[0].rata)));
      if (adaTarget) {
        const yt = Math.max(y(tujuan), p.at(-1)[1] + 4);
        svg.append(s('line', { class: 'sasaran', x1: tepi, x2: W - tepi, y1: yt, y2: yt }), s('text', { x: tepi - 4, y: yt + 20 }, sembunyi ? 'Target' : `Target ${angka(tujuan)} kg`));
      }
      svg.append(s('text', { x: tepi - 4, y: H - 48 }, tgl(t0)), s('text', { x: W - tepi + 4, y: H - 48, 'text-anchor': 'end' }, tgl(t1)));
      const garis = s('line', { class: 'tegak', y2: H - 66, visibility: 'hidden' }), titik = s('circle', { class: 'ujung', r: 7, visibility: 'hidden' });
      svg.append(garis, titik);
      const tunjuk = (px) => {
        const d = data.reduce((a, b) => (Math.abs(x(b.t) - px) < Math.abs(x(a.t) - px) ? b : a));
        garis.setAttribute('x1', x(d.t)); garis.setAttribute('x2', x(d.t)); garis.setAttribute('y1', y(d.rata)); titik.setAttribute('cx', x(d.t)); titik.setAttribute('cy', y(d.rata));
        garis.setAttribute('visibility', 'visible'); titik.setAttribute('visibility', 'visible');
        tip.replaceChildren(buat('b', tgl(d.t)), ...(sembunyi ? [] : [buat('div', `Timbang ${angka(d.kg)} kg`), buat('div', `Rata-rata ${angka(d.rata)} kg`)]));
        tip.hidden = false;
        tip.style.left = `${Math.min(Math.max(x(d.t) - tip.offsetWidth / 2, 8), W - tip.offsetWidth - 8)}px`;
        tip.style.top = `${Math.max(y(d.rata) - tip.offsetHeight - 16, -60)}px`;
      };
      const lepas = () => { tip.hidden = true; garis.setAttribute('visibility', 'hidden'); titik.setAttribute('visibility', 'hidden'); };
      for (const j of ['pointermove', 'pointerdown']) svg.addEventListener(j, (e) => tunjuk(e.clientX - svg.getBoundingClientRect().left));
      svg.addEventListener('pointerleave', lepas);
      el.replaceChildren(svg, tip);
    }
    gambar();
    el.classList.add('lukis');
    setTimeout(() => el.classList.remove('lukis'), 1200);
    let lebar = el.clientWidth;
    new ResizeObserver(() => { if (el.clientWidth !== lebar) { lebar = el.clientWidth; gambar(); } }).observe(el);
  });

  /* Kaca membiaskan tepinya. Hanya Chromium yang bisa, dan @supports tidak bisa dipercaya untuk ini. */
  const chromium = navigator.userAgentData?.brands.some((b) => b.brand === 'Chromium');
  if (chromium && (navigator.deviceMemory ?? 4) >= 4 && !matchMedia('(prefers-reduced-transparency: reduce)').matches) {
    $$('[data-lensa]').forEach((el, n) => {
      const w = el.offsetWidth, h = el.offsetHeight, r = Math.min(w, h) / 2, tebal = 18;
      if (!w) return;
      const c = document.createElement('canvas'); c.width = w; c.height = h;
      const g = c.getContext('2d'), px = g.createImageData(w, h);
      for (let j = 0; j < h; j++) for (let i = 0; i < w; i++) {
        // Arah dan jarak ke tepi kapsul.
        const dx = i - Math.min(Math.max(i, r), w - r), dy = j - Math.min(Math.max(j, r), h - r), d = Math.hypot(dx, dy) || 1;
        const k = Math.max(0, 1 - (r - d) / tebal) ** 2, o = (j * w + i) * 4;
        px.data[o] = 128 - (dx / d) * k * 127; px.data[o + 1] = 128 - (dy / d) * k * 127; px.data[o + 2] = 128; px.data[o + 3] = 255;
      }
      g.putImageData(px, 0, 0);
      const wadah = buat('div');
      wadah.innerHTML = `<svg width="0" height="0" style="position:absolute" aria-hidden="true"><filter id="lensa${n}" x="0" y="0" width="100%" height="100%" color-interpolation-filters="sRGB"><feImage x="0" y="0" width="${w}" height="${h}" result="peta"/><feDisplacementMap in="SourceGraphic" in2="peta" scale="44" xChannelSelector="R" yChannelSelector="G"/></filter></svg>`;
      $('feImage', wadah).setAttribute('href', c.toDataURL());
      document.body.append(wadah.firstChild);
      el.style.backdropFilter = `blur(5px) url(#lensa${n}) saturate(180%)`;
    });
  }

  /* Kunci PIN: sembunyikan isinya kalau aplikasi dibuka lagi setelah ditinggal lama */
  let ditinggal = 0;
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) { ditinggal = Date.now(); return; }
    if ('pin' in document.body.dataset && ditinggal && Date.now() - ditinggal > 5 * 60e3) { document.body.style.visibility = 'hidden'; location.reload(); return; }
  });

  /* Pesan: mulai dari yang terbaru */
  if ($('#tulis')) keBawah();
  const tulis = $('.tulis');
  if (tulis) {
    $('textarea', tulis).addEventListener('keydown', (e) => { if (e.key === 'Enter' && !e.shiftKey && matchMedia('(pointer: fine)').matches) { e.preventDefault(); tulis.requestSubmit(); } });
    // Pesannya langsung kelihatan, lalu dikirim di belakang.
    tulis.addEventListener('submit', async (e) => {
      e.preventDefault();
      const kotak = $('textarea', tulis), body = kotak.value.trim();
      if (!body) return;
      const li = buat('li', body, 'balon aku masuk'), ket = buat('small', 'Mengirim…');
      li.append(ket); obrolan.append(li);
      const isi = (v) => { kotak.value = v; kotak.dispatchEvent(new Event('input')); };
      isi(''); keBawah(true);
      try { await kirim(tulis.action, { body }); ket.textContent = 'Terkirim'; } catch (err) { li.remove(); isi(kotak.value || body); return toast(err.message); }
      segarkan().catch(() => {});
    });
  }

  /* PWA dan notifikasi */
  const bisaSw = 'serviceWorker' in navigator;
  const bisaPush = bisaSw && 'PushManager' in window && 'Notification' in window;
  const vapid = document.body.dataset.vapid;
  const iOS = /iPhone|iPad|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  const terpasang = matchMedia('(display-mode: standalone)').matches || navigator.standalone;
  if (bisaSw) {
    navigator.serviceWorker.register('/sw.js');
    navigator.serviceWorker.addEventListener('message', (e) => {
      if (e.data === 'pesan-baru') periksa();
    });
  }
  const langganan = async () => (bisaPush ? (await navigator.serviceWorker.getRegistration())?.pushManager.getSubscription() : null);
  const kunci = (b64) => Uint8Array.from(atob((b64 + '='.repeat((4 - (b64.length % 4)) % 4)).replace(/-/g, '+').replace(/_/g, '/')), (c) => c.charCodeAt(0));

  // Selama HP ini belum terdaftar, alarm tidak bisa bunyi waktu aplikasinya ditutup. Jadi ajakannya tetap ada, kecuali memang dimatikan.
  async function ajakNotif() {
    const ajak = $('[data-ajak-notif]');
    if (ajak && vapid && !ambil('tanpa-notif', false)) ajak.hidden = bisaPush && Notification.permission === 'granted' && !!(await langganan());
  }

  /** Daftarkan HP ini ke server. Diulang tiap hari, karena alamatnya bisa hangus atau berganti tanpa kabar. */
  async function sambungkan() {
    const reg = await navigator.serviceWorker.ready, baru = kunci(vapid);
    let sub = await reg.pushManager.getSubscription();
    const lama = sub?.options?.applicationServerKey;
    if (lama && new Uint8Array(lama).join() !== baru.join()) { await sub.unsubscribe(); sub = null; } // kunci servernya sudah diganti
    const segar = !sub;
    sub ??= await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: baru });
    const tanda = `${hariIni()} ${document.body.dataset.siapa} ${sub.endpoint}`;
    if (ambil('langganan', '') === tanda) return;
    try { await kirim('/notifikasi', sub.toJSON()); } catch (err) { if (segar) await sub.unsubscribe(); throw err; }
    taruh('langganan', tanda);
  }
  if (vapid && isiKabar !== undefined && bisaPush && Notification.permission === 'granted' && !ambil('tanpa-notif', false)) sambungkan().catch(() => {}).then(ajakNotif); else ajakNotif();

  const notif = $('[data-notif]');
  if (notif) {
    const teks = $('[data-notif-teks]', notif), nyala = $('[data-notif-nyala]', notif), uji = $('[data-notif-uji]', notif), mati = $('[data-notif-mati]', notif);
    let gagal = '';
    const perbarui = async () => {
      const ada = await langganan();
      nyala.hidden = uji.hidden = mati.hidden = true;
      if (!vapid) teks.textContent = 'Kunci notifikasi belum dibuat di server.';
      else if (iOS && !terpasang) teks.textContent = 'Di iPhone, pasang dulu ke layar utama: buka di Safari, ketuk tombol Bagikan, pilih Tambah ke Layar Utama, lalu buka lagi dari ikonnya.';
      else if (!isSecureContext) teks.textContent = 'Notifikasi hanya jalan lewat alamat https.';
      else if (!bisaPush) teks.textContent = 'Browser ini belum mendukung notifikasi. Coba pakai Chrome terbaru.';
      else if (Notification.permission === 'denied') teks.textContent = 'Notifikasi diblokir. Buka pengaturan situs di browser, lalu izinkan notifikasi.';
      else if (ada) { teks.textContent = 'Notifikasi menyala. Alarm, pesan, dan pengingat akan muncul di sini.'; uji.hidden = mati.hidden = false; const telat = $('[data-notif-telat]', notif); if (telat) telat.hidden = iOS; } else { teks.textContent = gagal || 'Notifikasi belum menyala.'; nyala.hidden = false; }
    };
    nyala.addEventListener('click', async () => {
      nyala.disabled = true; gagal = '';
      try {
        if (await Notification.requestPermission() === 'granted') {
          taruh('tanpa-notif', false); localStorage.removeItem('langganan');
          await sambungkan();
          toast('Notifikasi menyala.');
        }
      } catch (err) { gagal = err.name === 'AbortError' || err.name === 'NotAllowedError' ? (navigator.brave ? 'Brave memblokir layanan notifikasinya. Buka brave://settings/privacy, nyalakan "Use Google services for push messaging", tutup Brave, lalu coba lagi.' : 'Layanan notifikasi di browser ini tidak menjawab. Coba tutup lalu buka lagi browsernya, atau pakai Chrome.') : err.message; }
      nyala.disabled = false;
      perbarui();
    });
    uji.addEventListener('click', async () => { try { await kirim('/notifikasi/uji', {}); toast(anggota ? 'Terkirim. Tutup aplikasinya sekarang, lalu dengarkan.' : 'Percobaan terkirim. Tunggu beberapa detik.'); } catch { toast('Belum terkirim. Matikan lalu nyalakan lagi notifikasinya.'); } });
    mati.addEventListener('click', async () => { const sub = await langganan(); if (sub) { try { await kirim('/notifikasi', { endpoint: sub.endpoint }, 'DELETE'); } catch (err) { return toast(err.message); } await sub.unsubscribe(); } taruh('tanpa-notif', true); perbarui(); });
    perbarui();
  }

  // Saat keluar, HP ini berhenti menerima pesan milik akun tadi.
  $('[data-keluar]')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    for (const k of ['bekal', 'antre', 'hati', 'langganan', 'tanpa-notif', 'alarm-tutup']) localStorage.removeItem(k);
    const sub = await langganan();
    if (sub) { try { await kirim('/notifikasi', { endpoint: sub.endpoint }, 'DELETE'); } catch { /* tetap keluar */ } await sub.unsubscribe(); }
    e.target.submit();
  });

  /* Salin dan kirim tautan undangan atau kode */
  $$('[data-salin]').forEach((b) => b.addEventListener('click', async () => {
    const sumber = $(b.dataset.salin);
    try { await navigator.clipboard.writeText(sumber.textContent.trim()); toast('Tersalin.'); } catch { getSelection().selectAllChildren(sumber); toast('Sudah terpilih, tinggal salin.'); }
  }));
  const bagi = $('[data-bagi-tautan]');
  if (bagi && navigator.share) { bagi.hidden = false; bagi.addEventListener('click', () => navigator.share({ text: 'Yuk temani aku makan sehat. Daftarnya lewat tautan ini:', url: $(bagi.dataset.bagiTautan).textContent.trim() }).catch(() => {})); }

  /* PIN */
  const pin = $('[data-pin-form]');
  if (pin) {
    let isi = '', sibuk = false;
    const salah = $('.salah', pin);
    const tampil = () => { $$('.titik-pin i', pin).forEach((t, i) => t.classList.toggle('isi', i < isi.length)); $('[role=status]', pin).textContent = isi.length ? `${isi.length} dari 4 angka` : ''; };
    const ketik = async (v) => {
      if (sibuk) return;
      salah.textContent = ''; pin.classList.remove('keliru');
      isi = v === 'mundur' ? isi.slice(0, -1) : isi + v;
      tampil();
      if (isi.length < 4) return;
      sibuk = true;
      try { location.replace((await kirim(pin.dataset.pinForm, { pin: isi })).ke); } catch (err) { salah.textContent = err.message; pin.classList.add('keliru'); isi = ''; tampil(); sibuk = false; }
    };
    $$('button', pin).forEach((b) => { b.addEventListener('click', () => ketik(b.value)); });
    addEventListener('keydown', (e) => { if (/^\d$/.test(e.key)) ketik(e.key); else if (e.key === 'Backspace') ketik('mundur'); });
  }

  /* Cerita mingguan: geser, atau ketuk sisi kanan dan kiri */
  const cerita = $('[data-cerita]');
  if (cerita) {
    const hal = $$('section', cerita), titik = $('.titik-cerita');
    titik.append(...hal.map(() => buat('i')));
    const tandai = () => { const n = Math.round(cerita.scrollLeft / cerita.clientWidth); $$('i', titik).forEach((t, i) => t.classList.toggle('kini', i === n)); hal.forEach((h, i) => h.classList.toggle('tampil', i === n)); };
    cerita.addEventListener('scroll', tandai, { passive: true });
    cerita.addEventListener('click', (e) => { if (!e.target.closest('a')) cerita.scrollBy({ left: cerita.clientWidth * (e.clientX < innerWidth * .3 ? -1 : 1), behavior: gerak ? 'smooth' : 'auto' }); });
    tandai();
  }

  /* Pesan suara: putar */
  let bunyi, pemutar;
  document.addEventListener('click', (e) => {
    const s = e.target.closest('[data-suara] button')?.parentElement;
    if (!s) return;
    if (pemutar === s && !bunyi.paused) return bunyi.pause();
    if (pemutar !== s) {
      bunyi?.pause();
      const a = bunyi = new Audio(s.dataset.suara), detik = +s.dataset.detik; pemutar = s;
      const waktu = (t) => { $('[data-waktu]', s).textContent = `${Math.floor(t / 60)}.${String(Math.floor(t % 60)).padStart(2, '0')}`; };
      a.addEventListener('play', () => s.classList.add('main'));
      a.addEventListener('pause', () => s.classList.remove('main'));
      a.addEventListener('timeupdate', () => { if (!a.currentTime) return; s.style.setProperty('--maju', Math.min(1, a.currentTime / detik)); waktu(a.currentTime); });
      a.addEventListener('ended', () => { s.classList.remove('main'); s.style.setProperty('--maju', 0); waktu(detik); a.currentTime = 0; });
    }
    bunyi.play().catch((err) => { if (err.name !== 'AbortError') toast('Suaranya belum bisa diputar di browser ini.'); });
  });

  /* Pesan suara: rekam */
  const rekam = $('[data-rekam]');
  if (rekam && window.MediaRecorder && navigator.mediaDevices?.getUserMedia) {
    const mik = $('[data-mik]', rekam), kotak = $('textarea', rekam), kirimTeks = $('.kirim:not([type])', rekam), bar = $('.rekaman', rekam), lama = $('[data-lama]', rekam), maks = +rekam.dataset.rekam;
    let alat, detak, detik = 0, hasil;
    const atur = () => { mik.hidden = !!kotak.value.trim(); kirimTeks.hidden = !mik.hidden; };
    kotak.addEventListener('input', atur); atur();
    const tutup = () => { bar.hidden = true; hasil = alat = null; };
    const henti = () => new Promise((r) => { if (alat?.state !== 'recording') return r(); alat.addEventListener('stop', () => r(), { once: true }); alat.stop(); });
    mik.addEventListener('click', async () => {
      let suara;
      try { suara = await navigator.mediaDevices.getUserMedia({ audio: true }); } catch { return toast('Mikrofonnya belum diizinkan. Cek izin situs di browser.'); }
      // MP4 lebih dulu, supaya bisa diputar di Android dan iPhone.
      const mimeType = ['audio/mp4', 'audio/webm;codecs=opus', 'audio/webm', 'audio/ogg'].find((t) => MediaRecorder.isTypeSupported(t)), potongan = [], mulai = performance.now();
      alat = new MediaRecorder(suara, { ...(mimeType && { mimeType }), audioBitsPerSecond: 48000 });
      alat.addEventListener('dataavailable', (e) => potongan.push(e.data));
      alat.addEventListener('stop', () => { clearInterval(detak); suara.getTracks().forEach((t) => t.stop()); bar.classList.remove('merekam'); hasil = new Blob(potongan, { type: alat.mimeType }); });
      detik = 0; lama.textContent = '0.00'; bar.hidden = false; bar.classList.add('merekam');
      alat.start();
      detak = setInterval(() => { detik = Math.min(maks, (performance.now() - mulai) / 1000); lama.textContent = `${Math.floor(detik / 60)}.${String(Math.floor(detik % 60)).padStart(2, '0')}`; if (detik >= maks) henti(); }, 200);
    });
    $('[data-batal-rekam]', rekam).addEventListener('click', async () => { await henti(); tutup(); });
    $('[data-kirim-rekam]', rekam).addEventListener('click', async (e) => {
      const btn = e.currentTarget; btn.disabled = true;
      await henti();
      const data = new FormData();
      data.set('suara', hasil, 'suara'); data.set('detik', Math.max(1, Math.round(detik)));
      try { const { ke } = await kirim(rekam.action, data); tutup(); if (await segarkan().catch(() => false)) keBawah(true); else location.href = ke; } catch (err) { toast(err.message); } // rekamannya masih ada, bisa dikirim lagi
      btn.disabled = false;
    });
  }

  /* Menu kaca: lensanya berisi salinan menu yang diperbesar di tengah dan diperkecil di tepi, seperti kaca cembung.
     Ditahan lalu digeser, lensanya ikut jari. Dilepas, halamannya terbuka. Tanpa filter SVG, supaya sama di Safari. */
  class MenuKaca {
    constructor(el) {
      this.el = el; this.asli = $('ul', el); this.tautan = $$('a', el); this.n = this.tautan.length;
      this.aktif = this.tautan.findIndex((a) => a.hasAttribute('aria-current')); // -1 di halaman yang tidak ada di menu
      const baris = `<div class="salinan">${this.tautan.map((a) => `<span>${a.innerHTML}</span>`).join('')}</div>`;
      el.insertAdjacentHTML('beforeend', `<div class="pinggir"></div><div class="lensa" aria-hidden="true"><div class="dasar"></div><div class="bening"></div><div class="tepi">${baris}</div><div class="tengah-lensa">${baris}</div><div class="pinggir"></div></div>`);
      this.lensa = $('.lensa', el);
      [this.dasar, this.bening, this.tepi, , this.kilau] = this.lensa.children;
      [this.salinTepi, this.salinTengah] = $$('.salinan', el);
      this.x = this.vx = this.a = this.va = this.ta = this.jalan = this.tahan = 0;
      el.classList.add('hidup');
      new ResizeObserver(() => this.ukur()).observe(el);
      el.addEventListener('pointerdown', (e) => this.mulai(e));
      el.addEventListener('pointermove', (e) => this.geser(e));
      for (const x of ['pointerup', 'pointercancel']) el.addEventListener(x, (e) => this.lepas(e));
      // Ketukan sudah ditangani waktu jari diangkat. Yang dari keyboard dan pembaca layar tetap tautan biasa.
      el.addEventListener('click', (e) => { if (this.ditangani && e.detail) e.preventDefault(); });
      el.addEventListener('contextmenu', (e) => { if (this.menahan) e.preventDefault(); });
    }
    ukur() {
      this.W = this.el.clientWidth; this.H = this.el.clientHeight; this.w = (this.W - 10) / this.n;
      for (const b of [this.salinTepi, this.salinTengah]) { b.style.width = `${this.W}px`; b.style.height = `${this.H}px`; }
      if (this.menahan) return;
      this.x = this.tx = this.tengah(Math.max(0, this.aktif)); this.gambar();
    }
    tengah(i) { return 5 + this.w * (i + .5); }
    dekat(x) { return Math.max(0, Math.min(this.n - 1, Math.floor((x - 5) / this.w))); }
    posisi(e) { return e.clientX - this.el.getBoundingClientRect().left; }
    mulai(e) {
      this.ditangani = !e.button && !e.ctrlKey && !e.metaKey && !e.shiftKey && e.isPrimary;
      if (!this.ditangani) return;
      this.el.setPointerCapture(e.pointerId);
      this.menahan = true; this.digeser = false; this.awal = this.posisi(e); this.lewat = this.aktif;
      this.tx = this.tengah(this.dekat(this.awal)); this.ta = 1;
      if (this.aktif < 0) this.x = this.tx;
      this.gerak();
    }
    geser(e) {
      if (!this.menahan) return;
      const p = this.posisi(e), kiri = this.tengah(0), kanan = this.tengah(this.n - 1);
      if (Math.abs(p - this.awal) > 5) this.digeser = true;
      if (!this.digeser) return;
      this.tx = p < kiri ? kiri - (kiri - p) * .22 : p > kanan ? kanan + (p - kanan) * .22 : p; // di ujung terasa ditahan karet
      const i = this.dekat(p);
      if (i !== this.lewat) { this.lewat = i; navigator.vibrate?.(8); }
      this.gerak();
    }
    lepas(e) {
      if (!this.menahan) return;
      this.menahan = false; this.ta = 0;
      const i = e.type === 'pointercancel' ? this.aktif : this.dekat(this.posisi(e));
      this.tx = this.tengah(Math.max(0, i)); this.tahan = performance.now() + 170;
      this.gerak();
      if (i < 0 || e.type === 'pointercancel') return;
      if (i === this.aktif) return scrollTo({ top: 0, behavior: gerak ? 'smooth' : 'auto' });
      this.aktif = i;
      setTimeout(() => { location.href = this.tautan[i].href; }, gerak ? 130 : 0); // lensanya mendarat dulu
    }
    gerak() {
      if (!gerak) { this.x = this.tx; this.a = this.aktif < 0 ? this.ta : 0; return this.gambar(); }
      if (this.jalan) return;
      let lalu = performance.now();
      const langkah = (t) => {
        const dt = Math.min(.032, Math.max(0, t - lalu) / 1000) / 4; lalu = t;
        const angkat = this.ta || (t < this.tahan && Math.abs(this.tx - this.x) > 8) ? 1 : 0, [kaku, redam] = this.menahan && this.digeser ? [900, 48] : [330, 25];
        for (let k = 0; k < 4; k++) { // pegas
          this.vx += ((this.tx - this.x) * kaku - this.vx * redam) * dt; this.x += this.vx * dt;
          this.va += ((angkat - this.a) * 420 - this.va * 26) * dt; this.a += this.va * dt;
        }
        const diam = !this.menahan && !angkat && Math.abs(this.tx - this.x) < .1 && Math.abs(this.vx) < 2 && Math.abs(this.a) < .004 && Math.abs(this.va) < .05;
        if (diam) { this.x = this.tx; this.a = this.vx = this.va = 0; }
        this.gambar();
        this.jalan = diam ? 0 : requestAnimationFrame(langkah);
      };
      this.jalan = requestAnimationFrame(langkah);
    }
    gambar() {
      const { a, x, W, H } = this, p = Math.max(0, Math.min(1, a)), lari = Math.min(.24, Math.abs(this.vx) / 4200);
      const lw = this.w + 26 * a, lh = H - 10 + 26 * a, kx = lw / 2 - x, ky = (lh - H) / 2, tampak = this.aktif < 0 ? p : 1;
      Object.assign(this.lensa.style, { width: `${lw}px`, height: `${lh}px`, opacity: tampak, transform: `translate(${x - lw / 2}px,-50%) scale(${1 + lari},${1 - lari * .55})` });
      this.dasar.style.opacity = 1 - p; this.bening.style.opacity = this.tepi.style.opacity = p; this.kilau.style.opacity = .35 + .65 * p;
      this.salinTengah.style.transformOrigin = this.salinTepi.style.transformOrigin = `${x}px ${H / 2}px`;
      this.salinTengah.style.transform = `translate(${kx - 6}px,${ky - 6}px) scale(${1 + .2 * a})`;
      this.salinTepi.style.transform = `translate(${kx}px,${ky}px) scale(${1 - .2 * p},${1 + .1 * p})`;
      this.el.classList.toggle('berlubang', tampak > .5);
      this.asli.style.setProperty('--x', `${x}px`); this.asli.style.setProperty('--s', `${lw / 2 * (1 + lari)}px`);
    }
  }
  const menuKaca = $('[data-menu-kaca]');
  if (menuKaca) new MenuKaca(menuKaca);

  mulaiKabar();

  addEventListener('beforeinstallprompt', (e) => {
    const kotak = $('[data-pasang]');
    if (!kotak) return;
    e.preventDefault();
    kotak.hidden = false;
    $('button', kotak).onclick = async () => { await e.prompt(); kotak.hidden = true; };
  });
})();

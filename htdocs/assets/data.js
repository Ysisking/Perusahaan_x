(function () {
  'use strict';
  var API = 'api.php';
  var el = {
    db: document.getElementById('nama-db'), status: document.getElementById('status'),
    cari: document.getElementById('cari'), info: document.getElementById('info'),
    tab: document.getElementById('tab'), grid: document.getElementById('grid'),
    struktur: document.getElementById('struktur')
  };
  var data = { kolom: [], baris: [] }, urut = { k: null, arah: 'asc' };

  function pesan(teks) { el.status.hidden = false; el.status.className = 'alert err'; el.status.textContent = teks; }

  function ambil(url) {
    return fetch(url, { headers: { Accept: 'application/json' } }).then(function (r) {
      return r.json().then(function (j) {
        if (!r.ok || j.galat) { throw new Error(j.galat || ('HTTP ' + r.status)); }
        return j;
      });
    });
  }

  function sel(tag, teks, cls) {   // textContent saja, aman dari XSS
    var n = document.createElement(tag);
    if (teks !== undefined) { n.textContent = teks; }
    if (cls) { n.className = cls; }
    return n;
  }

  function bandingkan(a, b) {
    if (a === null) { return b === null ? 0 : -1; }
    if (b === null) { return 1; }
    var x = Number(a), y = Number(b);
    if (a !== '' && b !== '' && !isNaN(x) && !isNaN(y)) { return x - y; }
    return String(a).localeCompare(String(b), 'id');
  }

  function gambar() {
    var q = el.cari.value.trim().toLowerCase();
    var baris = data.baris.filter(function (r) {
      return !q || data.kolom.some(function (k) { return r[k.nama] !== null && String(r[k.nama]).toLowerCase().indexOf(q) !== -1; });
    });
    if (urut.k) {
      baris.sort(function (r1, r2) { return (urut.arah === 'asc' ? 1 : -1) * bandingkan(r1[urut.k], r2[urut.k]); });
    }
    var thead = el.grid.tHead, tbody = el.grid.tBodies[0];
    thead.textContent = ''; tbody.textContent = '';
    var tr = document.createElement('tr');
    data.kolom.forEach(function (k) {
      var th = sel('th', k.nama.replace(/_/g, ' '), 'urut');
      if (urut.k === k.nama) { th.dataset.arah = urut.arah; }
      th.addEventListener('click', function () {
        urut = { k: k.nama, arah: urut.k === k.nama && urut.arah === 'asc' ? 'desc' : 'asc' };
        gambar();
      });
      tr.appendChild(th);
    });
    thead.appendChild(tr);
    baris.forEach(function (r) {
      var row = document.createElement('tr');
      data.kolom.forEach(function (k) {
        var v = r[k.nama], td = v === null ? sel('td', 'NULL', 'kosong') : sel('td', String(v));
        if (k.kunci === 'PRI') { td.classList.add('pk'); }
        row.appendChild(td);
      });
      tbody.appendChild(row);
    });
    if (!baris.length) {
      var kosong = document.createElement('tr'), c = sel('td', 'Tidak ada data.', 'kosong');
      c.colSpan = data.kolom.length || 1; kosong.appendChild(c); tbody.appendChild(kosong);
    }
    el.info.textContent = baris.length + ' dari ' + data.baris.length + ' baris';
  }

  function struktur() {
    var tb = el.struktur.tBodies[0]; tb.textContent = '';
    data.kolom.forEach(function (k) {
      var tr = document.createElement('tr');
      tr.appendChild(sel('td', k.nama)); tr.appendChild(sel('td', k.tipe));
      tr.appendChild(sel('td', k.kunci === 'PRI' ? 'Primary key' : k.kunci === 'MUL' ? 'Foreign key / indeks' : k.kunci === 'UNI' ? 'Unique' : ''));
      tb.appendChild(tr);
    });
  }

  function buka(nama) {
    el.status.hidden = true; el.cari.value = ''; urut = { k: null, arah: 'asc' };
    Array.prototype.forEach.call(el.tab.children, function (b) { b.setAttribute('aria-selected', b.dataset.nama === nama ? 'true' : 'false'); });
    history.replaceState(null, '', '#' + encodeURIComponent(nama));
    ambil(API + '?tabel=' + encodeURIComponent(nama)).then(function (j) {
      data = j; el.cari.disabled = false; struktur(); gambar();
    }).catch(function (e) { pesan('Gagal memuat tabel ' + nama + ': ' + e.message); });
  }

  el.cari.addEventListener('input', gambar);

  ambil(API).then(function (j) {
    el.db.textContent = '(' + j.database + ')';
    j.objek.forEach(function (o) {
      var b = sel('button', o.nama, o.jenis === 'view' ? 'view' : '');
      b.type = 'button'; b.dataset.nama = o.nama; b.setAttribute('role', 'tab'); b.setAttribute('aria-selected', 'false');
      b.title = (o.jenis === 'view' ? 'View' : 'Tabel') + ', ' + o.jumlah + ' baris';
      b.appendChild(sel('span', String(o.jumlah), 'n'));
      b.addEventListener('click', function () { buka(o.nama); });
      el.tab.appendChild(b);
    });
    var awal = decodeURIComponent(location.hash.slice(1));
    var ada = j.objek.some(function (o) { return o.nama === awal; });
    buka(ada ? awal : (j.objek[0] && j.objek[0].nama));
  }).catch(function (e) { pesan('Gagal menghubungi back end (api.php): ' + e.message); });
})();

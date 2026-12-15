// fungsi kecil yang dipakai banyak file

// supaya teks dari database tidak dianggap tag HTML
function esc(teks) {
    var div = document.createElement('div');
    div.textContent = teks === null || teks === undefined ? '' : teks;
    return div.innerHTML;
}

// tampilkan pesan di bagian atas halaman. jenis: 'ok' atau 'err'
function tampilPesan(teks, jenis) {
    var kotak = document.getElementById('pesan');
    kotak.className = 'pesan ' + jenis;
    kotak.textContent = teks;
    kotak.hidden = false;
}

function hapusPesan() {
    var kotak = document.getElementById('pesan');
    kotak.hidden = true;
    kotak.textContent = '';
}

// bentuk YYYY-MM-DD dari hari ini + n hari (pakai tanggal server kalau ada)
var hariIniServer = null;
function tanggalGeser(n) {
    var d = hariIniServer ? new Date(hariIniServer + 'T00:00:00') : new Date();
    d.setDate(d.getDate() + n);
    var bulan = String(d.getMonth() + 1).padStart(2, '0');
    var hari = String(d.getDate()).padStart(2, '0');
    return d.getFullYear() + '-' + bulan + '-' + hari;
}

// label status berwarna, plus label Terlambat kalau perlu
function labelStatus(p) {
    var html = '<span class="label s-' + esc(p.status) + '">' + esc(p.status) + '</span>';
    if (p.terlambat) {
        html += ' <span class="label s-Terlambat">Terlambat</span>';
    }
    return html;
}

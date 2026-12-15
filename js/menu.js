// menu berbeda untuk tiap peran

var MENU = {
    anggota: [['alat', 'Daftar alat'], ['ajukan', 'Ajukan pinjaman'], ['riwayat', 'Riwayat saya']],
    pengurus: [['alat', 'Daftar alat'], ['persetujuan', 'Persetujuan'], ['riwayat', 'Riwayat'], ['laporan', 'Laporan']],
    admin: [['alat', 'Daftar alat'], ['kelola', 'Kelola alat'], ['riwayat', 'Riwayat'], ['laporan', 'Laporan']]
};

// fungsi yang dipanggil waktu halaman dibuka
var PEMUAT = {
    alat: function () { muatAlat(); },
    ajukan: function () { siapkanFormAjukan(); },
    riwayat: function () { muatRiwayat(); },
    persetujuan: function () { muatPersetujuan(); },
    laporan: function () { muatLaporan(); },
    kelola: function () { muatKelola(); }
};

var userSekarang = null;

function buatMenu() {
    var nav = document.getElementById('menu');
    nav.innerHTML = '';
    MENU[userSekarang.role].forEach(function (m) {
        var tombol = document.createElement('button');
        tombol.textContent = m[1];
        tombol.dataset.halaman = m[0];
        tombol.onclick = function () { bukaHalaman(m[0]); };
        nav.appendChild(tombol);
    });
    document.getElementById('info-user').innerHTML =
        esc(userSekarang.nama) + ' <button class="tombol kecil" id="tombol-keluar">Keluar</button>';
    document.getElementById('tombol-keluar').onclick = keluar;
}

function bukaHalaman(nama) {
    hapusPesan();
    document.querySelectorAll('.halaman').forEach(function (h) { h.hidden = true; });
    document.getElementById('halaman-' + nama).hidden = false;
    document.querySelectorAll('#menu button').forEach(function (b) {
        if (b.dataset.halaman === nama) {
            b.setAttribute('aria-current', 'page');
        } else {
            b.removeAttribute('aria-current');
        }
    });
    if (PEMUAT[nama]) {
        PEMUAT[nama]();
    }
}

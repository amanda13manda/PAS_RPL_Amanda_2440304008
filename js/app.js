// file utama: cek login, proses login dan logout

async function mulai() {
    var hasil = await panggilApi('api/me.php');
    hariIniServer = hasil.data.hari_ini || null;
    if (hasil.data.user) {
        userSekarang = hasil.data.user;
        buatMenu();
        bukaHalaman('alat');
    } else {
        tampilkanLogin();
    }
}

function tampilkanLogin() {
    userSekarang = null;
    document.getElementById('menu').innerHTML = '';
    document.getElementById('info-user').innerHTML = '';
    document.querySelectorAll('.halaman').forEach(function (h) { h.hidden = true; });
    document.getElementById('halaman-login').hidden = false;
}

async function keluar() {
    await panggilApi('api/auth.php?aksi=logout', 'POST');
    hapusPesan();
    tampilkanLogin();
}

document.getElementById('form-login').addEventListener('submit', async function (e) {
    e.preventDefault();
    var hasil = await panggilApi('api/auth.php?aksi=login', 'POST', {
        username: document.getElementById('username').value,
        password: document.getElementById('password').value
    });
    if (hasil.data.ok) {
        userSekarang = hasil.data.user;
        buatMenu();
        bukaHalaman('alat');
    } else {
        tampilPesan(hasil.data.pesan, 'err');
    }
});

mulai();

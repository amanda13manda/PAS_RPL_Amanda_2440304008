// halaman admin: tambah dan ubah alat

var dataAlat = [];

async function muatKelola() {
    var hasil = await panggilApi('api/alat.php');
    dataAlat = hasil.data.data || [];
    document.getElementById('isi-kelola').innerHTML = dataAlat.map(function (a) {
        return '<tr><td>' + esc(a.nama) + '</td><td>' + esc(a.kategori) + '</td>' +
            '<td class="angka">' + a.jumlah_total + '</td><td class="angka">' + a.jumlah_rusak + '</td>' +
            '<td class="angka">' + a.tersedia + '</td>' +
            '<td><button class="tombol kecil" data-ubah="' + a.id + '">Ubah</button></td></tr>';
    }).join('');
}

function kosongkanFormAlat() {
    document.getElementById('alat-id').value = '';
    document.getElementById('alat-nama').value = '';
    document.getElementById('alat-kategori').selectedIndex = 0;
    document.getElementById('alat-total').value = 1;
    document.getElementById('alat-rusak').value = 0;
    document.getElementById('judul-form-alat').textContent = 'Tambah alat';
    document.getElementById('batal-alat').hidden = true;
}

document.getElementById('isi-kelola').addEventListener('click', function (e) {
    var id = e.target.dataset.ubah;
    if (!id) return;
    var a = dataAlat.find(function (x) { return String(x.id) === id; });
    document.getElementById('alat-id').value = a.id;
    document.getElementById('alat-nama').value = a.nama;
    document.getElementById('alat-kategori').value = a.kategori;
    document.getElementById('alat-total').value = a.jumlah_total;
    document.getElementById('alat-rusak').value = a.jumlah_rusak;
    document.getElementById('judul-form-alat').textContent = 'Ubah alat #' + a.id;
    document.getElementById('batal-alat').hidden = false;
});

document.getElementById('batal-alat').addEventListener('click', kosongkanFormAlat);

document.getElementById('form-alat').addEventListener('submit', async function (e) {
    e.preventDefault();
    var hasil = await panggilApi('api/alat.php', 'POST', {
        id: Number(document.getElementById('alat-id').value) || 0,
        nama: document.getElementById('alat-nama').value,
        kategori: document.getElementById('alat-kategori').value,
        jumlah_total: Number(document.getElementById('alat-total').value),
        jumlah_rusak: Number(document.getElementById('alat-rusak').value)
    });
    if (hasil.data.ok) {
        kosongkanFormAlat();
        await muatKelola();
        tampilPesan(hasil.data.pesan, 'ok');
    } else {
        tampilPesan('Ditolak (' + hasil.status + '): ' + hasil.data.pesan, 'err');
    }
});

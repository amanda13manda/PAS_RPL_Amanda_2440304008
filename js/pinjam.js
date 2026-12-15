// halaman ajukan pinjaman (anggota) dan riwayat

async function siapkanFormAjukan() {
    var hasil = await panggilApi('api/alat.php');
    var pilihan = document.getElementById('aj-alat');
    pilihan.innerHTML = hasil.data.data.map(function (a) {
        return '<option value="' + a.id + '">' + esc(a.nama) + ' (tersedia ' + a.tersedia + ')</option>';
    }).join('');
    document.getElementById('aj-pinjam').value = tanggalGeser(0);
    document.getElementById('aj-kembali').value = tanggalGeser(3);
}

document.getElementById('form-ajukan').addEventListener('submit', async function (e) {
    e.preventDefault();
    var hasil = await panggilApi('api/pinjaman.php?aksi=ajukan', 'POST', {
        alat_id: Number(document.getElementById('aj-alat').value),
        jumlah: Number(document.getElementById('aj-jumlah').value),
        tgl_pinjam: document.getElementById('aj-pinjam').value,
        tgl_kembali: document.getElementById('aj-kembali').value
    });
    if (hasil.data.ok) {
        bukaHalaman('riwayat');
        tampilPesan(hasil.data.pesan, 'ok');
    } else {
        tampilPesan('Pengajuan ditolak (' + hasil.status + '): ' + hasil.data.pesan, 'err');
    }
});

async function muatRiwayat() {
    var semua = userSekarang.role !== 'anggota';
    document.getElementById('judul-riwayat').textContent = semua ? 'Riwayat peminjaman' : 'Riwayat saya';
    document.querySelectorAll('.kol-peminjam').forEach(function (k) { k.hidden = !semua; });

    var hasil = await panggilApi('api/pinjaman.php?aksi=riwayat');
    var tbody = document.getElementById('isi-riwayat');
    if (!hasil.data.ok) {
        tbody.innerHTML = '';
        return;
    }
    if (hasil.data.data.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" class="catatan">Belum ada pinjaman.</td></tr>';
        return;
    }
    tbody.innerHTML = hasil.data.data.map(function (p) {
        var ket = '';
        if (p.status === 'Ditolak') {
            ket = 'Alasan: ' + esc(p.alasan_tolak);
        } else if (p.kondisi_kembali) {
            ket = 'Kondisi: ' + esc(p.kondisi_kembali);
        }
        return '<tr><td>' + p.id + '</td>' +
            (semua ? '<td>' + esc(p.peminjam) + '</td>' : '<td class="kol-peminjam" hidden></td>') +
            '<td>' + esc(p.nama_alat) + '</td><td class="angka">' + p.jumlah + '</td>' +
            '<td>' + p.tgl_pinjam + '</td><td>' + p.tgl_kembali + '</td>' +
            '<td>' + labelStatus(p) + '</td><td>' + ket + '</td></tr>';
    }).join('');
}

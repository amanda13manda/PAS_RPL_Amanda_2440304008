// halaman pengurus: setujui / tolak, dan catat pengembalian

async function muatPersetujuan() {
    var m = await panggilApi('api/pinjaman.php?aksi=menunggu');
    var tbody1 = document.getElementById('isi-menunggu');
    if (m.data.ok && m.data.data.length > 0) {
        tbody1.innerHTML = m.data.data.map(function (p) {
            return '<tr><td>' + p.id + '</td><td>' + esc(p.peminjam) + '</td><td>' + esc(p.nama_alat) + '</td>' +
                '<td class="angka">' + p.jumlah + '</td><td>' + p.tgl_pinjam + ' s/d ' + p.tgl_kembali + '</td>' +
                '<td class="angka">' + p.tersedia + '</td>' +
                '<td><div class="baris-tombol">' +
                '<button class="tombol kecil utama" data-setuju="' + p.id + '">Setujui</button>' +
                '<input type="text" id="alasan-' + p.id + '" placeholder="Alasan tolak" aria-label="Alasan penolakan pengajuan ' + p.id + '">' +
                '<button class="tombol kecil bahaya" data-tolak="' + p.id + '">Tolak</button>' +
                '</div></td></tr>';
        }).join('');
    } else {
        tbody1.innerHTML = '<tr><td colspan="7" class="catatan">Tidak ada pengajuan yang menunggu.</td></tr>';
    }

    var d = await panggilApi('api/pinjaman.php?aksi=dipinjam');
    var tbody2 = document.getElementById('isi-dipinjam');
    if (d.data.ok && d.data.data.length > 0) {
        tbody2.innerHTML = d.data.data.map(function (p) {
            return '<tr><td>' + p.id + '</td><td>' + esc(p.peminjam) + '</td><td>' + esc(p.nama_alat) + '</td>' +
                '<td class="angka">' + p.jumlah + '</td>' +
                '<td>' + p.tgl_kembali + (p.terlambat ? ' <span class="label s-Terlambat">Terlambat</span>' : '') + '</td>' +
                '<td><div class="baris-tombol">' +
                '<select id="kondisi-' + p.id + '" aria-label="Kondisi alat pinjaman ' + p.id + '">' +
                '<option>baik</option><option>rusak ringan</option><option>rusak berat</option></select>' +
                '<button class="tombol kecil utama" data-kembali="' + p.id + '">Catat kembali</button>' +
                '</div></td></tr>';
        }).join('');
    } else {
        tbody2.innerHTML = '<tr><td colspan="6" class="catatan">Tidak ada alat yang sedang dipinjam.</td></tr>';
    }
}

// satu pendengar untuk semua tombol di halaman ini
document.getElementById('halaman-persetujuan').addEventListener('click', async function (e) {
    var t = e.target;
    var hasil = null;
    if (t.dataset.setuju) {
        hasil = await panggilApi('api/pinjaman.php?aksi=setujui', 'POST', { id: Number(t.dataset.setuju) });
    } else if (t.dataset.tolak) {
        var alasan = document.getElementById('alasan-' + t.dataset.tolak).value;
        hasil = await panggilApi('api/pinjaman.php?aksi=tolak', 'POST', { id: Number(t.dataset.tolak), alasan: alasan });
    } else if (t.dataset.kembali) {
        var kondisi = document.getElementById('kondisi-' + t.dataset.kembali).value;
        hasil = await panggilApi('api/pinjaman.php?aksi=kembali', 'POST', { id: Number(t.dataset.kembali), kondisi: kondisi });
    }
    if (hasil) {
        await muatPersetujuan();
        if (hasil.data.ok) {
            tampilPesan(hasil.data.pesan, 'ok');
        } else {
            tampilPesan('Gagal (' + hasil.status + '): ' + hasil.data.pesan, 'err');
        }
    }
});

// halaman daftar alat

async function muatAlat() {
    var q = document.getElementById('cari-alat').value;
    var kat = document.getElementById('filter-kategori').value;
    var url = 'api/alat.php?q=' + encodeURIComponent(q) + '&kategori=' + encodeURIComponent(kat);
    var hasil = await panggilApi(url);
    var tbody = document.getElementById('isi-alat');
    if (!hasil.data.ok) {
        tbody.innerHTML = '';
        tampilPesan(hasil.data.pesan, 'err');
        return;
    }
    if (hasil.data.data.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" class="catatan">Tidak ada alat yang cocok.</td></tr>';
        return;
    }
    tbody.innerHTML = hasil.data.data.map(function (a) {
        var kelas = Number(a.tersedia) === 0 ? 'angka habis' : 'angka';
        return '<tr><td>' + esc(a.nama) + '</td><td>' + esc(a.kategori) + '</td>' +
            '<td class="angka">' + a.jumlah_total + '</td><td class="angka">' + a.jumlah_rusak + '</td>' +
            '<td class="' + kelas + '">' + a.tersedia + '</td></tr>';
    }).join('');
}

document.getElementById('cari-alat').addEventListener('input', muatAlat);
document.getElementById('filter-kategori').addEventListener('change', muatAlat);

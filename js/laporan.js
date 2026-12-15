// halaman laporan (pengurus dan admin)

function muatLaporan() {
    if (!document.getElementById('lap-dari').value) {
        document.getElementById('lap-dari').value = tanggalGeser(-30);
        document.getElementById('lap-sampai').value = tanggalGeser(0);
    }
    tampilLaporan();
}

async function tampilLaporan() {
    var dari = document.getElementById('lap-dari').value;
    var sampai = document.getElementById('lap-sampai').value;
    var hasil = await panggilApi('api/laporan.php?dari=' + dari + '&sampai=' + sampai);
    if (!hasil.data.ok) {
        tampilPesan(hasil.data.pesan, 'err');
        return;
    }
    var d = hasil.data;
    document.getElementById('judul-rekap').textContent = 'Rekap periode ' + d.dari + ' s/d ' + d.sampai;
    var kotak = [
        ['Pengajuan', d.total_pengajuan], ['Diajukan', d.per_status.Diajukan], ['Disetujui', d.per_status.Disetujui],
        ['Dikembalikan', d.per_status.Dikembalikan], ['Ditolak', d.per_status.Ditolak], ['Total unit diajukan', d.total_unit]
    ];
    document.getElementById('ringkasan').innerHTML = kotak.map(function (k) {
        return '<div class="angka-besar"><b>' + k[1] + '</b><span>' + k[0] + '</span></div>';
    }).join('');
    var tbody = document.getElementById('isi-teratas');
    if (d.teratas.length === 0) {
        tbody.innerHTML = '<tr><td colspan="2" class="catatan">Tidak ada data pada periode ini.</td></tr>';
    } else {
        tbody.innerHTML = d.teratas.map(function (a) {
            return '<tr><td>' + esc(a.nama) + '</td><td class="angka">' + a.unit + '</td></tr>';
        }).join('');
    }
}

document.getElementById('form-laporan').addEventListener('submit', function (e) {
    e.preventDefault();
    hapusPesan();
    tampilLaporan();
});

<?php
require_once __DIR__ . '/_inti.php';
wajibRole(['pengurus', 'admin']);

$pdo = koneksi();
$dari = $_GET['dari'] ?? date('Y-m-d', strtotime(hariIni() . ' -30 days'));
$sampai = $_GET['sampai'] ?? hariIni();

if (!tanggalValid($dari) || !tanggalValid($sampai)) {
    gagal('Format tanggal tidak valid.');
}
if ($dari > $sampai) {
    gagal('Tanggal awal tidak boleh setelah tanggal akhir.');
}

// jumlah pengajuan per status
$st = $pdo->prepare('SELECT status, COUNT(*) AS jml FROM peminjaman WHERE tgl_pinjam BETWEEN ? AND ? GROUP BY status');
$st->execute([$dari, $sampai]);
$perStatus = ['Diajukan' => 0, 'Disetujui' => 0, 'Dikembalikan' => 0, 'Ditolak' => 0];
$totalPengajuan = 0;
foreach ($st->fetchAll() as $r) {
    $perStatus[$r['status']] = (int)$r['jml'];
    $totalPengajuan += (int)$r['jml'];
}

// total unit
$st = $pdo->prepare('SELECT COALESCE(SUM(jumlah), 0) FROM peminjaman WHERE tgl_pinjam BETWEEN ? AND ?');
$st->execute([$dari, $sampai]);
$totalUnit = (int)$st->fetchColumn();

// 5 alat paling sering dipinjam
$st = $pdo->prepare('SELECT a.nama, SUM(p.jumlah) AS unit FROM peminjaman p JOIN alat a ON a.id = p.alat_id
    WHERE p.tgl_pinjam BETWEEN ? AND ? GROUP BY a.id, a.nama ORDER BY unit DESC, a.nama LIMIT 5');
$st->execute([$dari, $sampai]);

kirim(['ok' => true, 'dari' => $dari, 'sampai' => $sampai, 'total_pengajuan' => $totalPengajuan,
       'per_status' => $perStatus, 'total_unit' => $totalUnit, 'teratas' => $st->fetchAll()]);

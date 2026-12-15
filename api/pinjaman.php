<?php
require_once __DIR__ . '/_inti.php';

$pdo = koneksi();
$metode = $_SERVER['REQUEST_METHOD'];
$aksi = $_GET['aksi'] ?? '';

// tambahan label "terlambat" untuk tiap baris
function tandaiTerlambat($baris) {
    foreach ($baris as &$r) {
        $r['terlambat'] = ($r['status'] === 'Disetujui' && $r['tgl_kembali'] < hariIni());
    }
    return $baris;
}

$kolom = 'p.*, a.nama AS nama_alat, u.username AS peminjam';
$gabung = 'FROM peminjaman p JOIN alat a ON a.id = p.alat_id JOIN users u ON u.id = p.user_id';

/* ---------- GET ---------- */

// riwayat: anggota hanya lihat miliknya, pengurus dan admin lihat semua
if ($metode === 'GET' && $aksi === 'riwayat') {
    $user = wajibLogin();
    if ($user['role'] === 'anggota') {
        $st = $pdo->prepare("SELECT $kolom $gabung WHERE p.user_id = ? ORDER BY p.id DESC");
        $st->execute([$user['id']]);
    } else {
        $st = $pdo->query("SELECT $kolom $gabung ORDER BY p.id DESC");
    }
    kirim(['ok' => true, 'data' => tandaiTerlambat($st->fetchAll())]);
}

// pengajuan yang menunggu keputusan
if ($metode === 'GET' && $aksi === 'menunggu') {
    wajibRole(['pengurus']);
    $st = $pdo->query("SELECT $kolom, " . sqlTersedia() . " AS tersedia $gabung WHERE p.status = 'Diajukan' ORDER BY p.id");
    kirim(['ok' => true, 'data' => $st->fetchAll()]);
}

// alat yang sedang dipinjam
if ($metode === 'GET' && $aksi === 'dipinjam') {
    wajibRole(['pengurus']);
    $st = $pdo->query("SELECT $kolom $gabung WHERE p.status = 'Disetujui' ORDER BY p.tgl_kembali");
    kirim(['ok' => true, 'data' => tandaiTerlambat($st->fetchAll())]);
}

/* ---------- POST ---------- */

if ($metode !== 'POST') {
    gagal('Aksi tidak dikenal.', 404);
}

// anggota mengajukan pinjaman
if ($aksi === 'ajukan') {
    $user = wajibRole(['anggota']);
    $b = ambilBody();
    $alatId = (int)($b['alat_id'] ?? 0);
    $jumlah = filter_var($b['jumlah'] ?? null, FILTER_VALIDATE_INT);
    $pinjam = $b['tgl_pinjam'] ?? '';
    $kembali = $b['tgl_kembali'] ?? '';

    $alat = ambilAlat($alatId);
    if (!$alat) {
        gagal('Alat tidak ditemukan.', 404);
    }
    if ($jumlah === false || $jumlah < 1) {
        gagal('Jumlah minimal 1.');
    }
    if (!tanggalValid($pinjam) || !tanggalValid($kembali)) {
        gagal('Tanggal pinjam dan tanggal rencana kembali wajib diisi dengan benar.');
    }
    if ($pinjam < hariIni()) {
        gagal('Tanggal pinjam tidak boleh sebelum hari ini.');
    }
    if ($kembali < $pinjam) {
        gagal('Tanggal rencana kembali tidak boleh sebelum tanggal pinjam.');
    }
    if (selisihHari($pinjam, $kembali) > MAKS_DURASI) {
        gagal('Durasi pinjaman maksimal ' . MAKS_DURASI . ' hari.');
    }

    // aturan CR-01: yang masih punya pinjaman terlambat tidak boleh pinjam lagi
    $st = $pdo->prepare("SELECT COUNT(*) FROM peminjaman WHERE user_id = ? AND status = 'Disetujui' AND tgl_kembali < ?");
    $st->execute([$user['id'], hariIni()]);
    $jmlTerlambat = (int)$st->fetchColumn();
    if ($jmlTerlambat > 0) {
        gagal("Kamu masih punya $jmlTerlambat pinjaman yang terlambat. Kembalikan alat tersebut dulu sebelum mengajukan pinjaman baru.");
    }

    if ($jumlah > (int)$alat['tersedia']) {
        gagal('Stok tidak cukup. Tersedia ' . $alat['tersedia'] . ' unit untuk ' . $alat['nama'] . '.');
    }

    $st = $pdo->prepare('INSERT INTO peminjaman (user_id, alat_id, jumlah, tgl_pinjam, tgl_kembali, status) VALUES (?, ?, ?, ?, ?, ?)');
    $st->execute([$user['id'], $alatId, $jumlah, $pinjam, $kembali, 'Diajukan']);
    kirim(['ok' => true, 'id' => (int)$pdo->lastInsertId(), 'pesan' => 'Pengajuan terkirim dengan status Diajukan.'], 201);
}

// pengurus: setujui
if ($aksi === 'setujui') {
    $user = wajibRole(['pengurus']);
    $id = (int)(ambilBody()['id'] ?? 0);

    $pdo->beginTransaction();
    $st = $pdo->prepare('SELECT * FROM peminjaman WHERE id = ?' . kunciBaris());
    $st->execute([$id]);
    $p = $st->fetch();
    if (!$p) {
        $pdo->rollBack();
        gagal('Pengajuan tidak ditemukan.', 404);
    }
    if ($p['status'] !== 'Diajukan') {
        $pdo->rollBack();
        gagal('Pengajuan sudah berstatus ' . $p['status'] . '.', 409);
    }

    // kunci baris alat dulu, baru hitung stok
    $pdo->prepare('SELECT id FROM alat WHERE id = ?' . kunciBaris())->execute([$p['alat_id']]);
    $alat = ambilAlat($p['alat_id']);
    if ((int)$p['jumlah'] > (int)$alat['tersedia']) {
        $pdo->rollBack();
        gagal('Stok tidak cukup. Tersedia ' . $alat['tersedia'] . ' unit.');
    }

    $st = $pdo->prepare("UPDATE peminjaman SET status = 'Disetujui', diputuskan_oleh = ? WHERE id = ?");
    $st->execute([$user['id'], $id]);
    $pdo->commit();
    kirim(['ok' => true, 'pesan' => "Pengajuan #$id disetujui."]);
}

// pengurus: tolak (alasan wajib)
if ($aksi === 'tolak') {
    $user = wajibRole(['pengurus']);
    $b = ambilBody();
    $id = (int)($b['id'] ?? 0);
    $alasan = trim($b['alasan'] ?? '');

    $st = $pdo->prepare('SELECT * FROM peminjaman WHERE id = ?');
    $st->execute([$id]);
    $p = $st->fetch();
    if (!$p) {
        gagal('Pengajuan tidak ditemukan.', 404);
    }
    if ($p['status'] !== 'Diajukan') {
        gagal('Pengajuan sudah berstatus ' . $p['status'] . '.', 409);
    }
    if ($alasan === '') {
        gagal('Alasan penolakan wajib diisi.');
    }

    $st = $pdo->prepare("UPDATE peminjaman SET status = 'Ditolak', alasan_tolak = ?, diputuskan_oleh = ? WHERE id = ?");
    $st->execute([$alasan, $user['id'], $id]);
    kirim(['ok' => true, 'pesan' => "Pengajuan #$id ditolak."]);
}

// pengurus: catat pengembalian + kondisi alat
if ($aksi === 'kembali') {
    $user = wajibRole(['pengurus']);
    $b = ambilBody();
    $id = (int)($b['id'] ?? 0);
    $kondisi = $b['kondisi'] ?? '';

    $pdo->beginTransaction();
    $st = $pdo->prepare('SELECT * FROM peminjaman WHERE id = ?' . kunciBaris());
    $st->execute([$id]);
    $p = $st->fetch();
    if (!$p) {
        $pdo->rollBack();
        gagal('Data tidak ditemukan.', 404);
    }
    if ($p['status'] !== 'Disetujui') {
        $pdo->rollBack();
        gagal('Hanya pinjaman berstatus Disetujui yang bisa dikembalikan.', 409);
    }
    if (!in_array($kondisi, ['baik', 'rusak ringan', 'rusak berat'])) {
        $pdo->rollBack();
        gagal('Pilih kondisi alat: baik, rusak ringan, atau rusak berat.');
    }

    $st = $pdo->prepare("UPDATE peminjaman SET status = 'Dikembalikan', kondisi_kembali = ?, diputuskan_oleh = ? WHERE id = ?");
    $st->execute([$kondisi, $user['id'], $id]);

    // alat rusak berat tidak kembali ke stok, masuk ke jumlah rusak
    if ($kondisi === 'rusak berat') {
        $st = $pdo->prepare('UPDATE alat SET jumlah_rusak = jumlah_rusak + ? WHERE id = ?');
        $st->execute([$p['jumlah'], $p['alat_id']]);
    }
    $pdo->commit();
    kirim(['ok' => true, 'pesan' => "Pengembalian #$id dicatat (kondisi: $kondisi)."]);
}

gagal('Aksi tidak dikenal.', 404);

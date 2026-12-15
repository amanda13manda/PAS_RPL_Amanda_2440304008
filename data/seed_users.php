<?php
// isi data contoh (semua fiktif). jalankan dari terminal Laragon:
//   php data/seed_users.php
// HATI-HATI: semua isi tabel dihapus dulu supaya selalu mulai dari data yang sama

if (php_sapi_name() !== 'cli') {
    die('Jalankan lewat terminal saja.');
}
require_once __DIR__ . '/../config/database.php';
$pdo = koneksi();
$hari = getenv('APP_TODAY') ?: date('Y-m-d');
function geser($tgl, $n) { return date('Y-m-d', strtotime("$tgl $n days")); }

$pdo->exec('DELETE FROM peminjaman');
$pdo->exec('DELETE FROM alat');
$pdo->exec('DELETE FROM users');

$users = [
    ['admin', 'admin123', 'Bu Rina (admin)', 'admin'],
    ['pengurus', 'pengurus123', 'Pak Hasan (pengurus)', 'pengurus'],
    ['anggota1', 'anggota123', 'Budi (anggota)', 'anggota'],
    ['anggota2', 'anggota123', 'Sari (anggota)', 'anggota'],
    ['anggota3', 'anggota123', 'Joko (anggota)', 'anggota'],
];
$st = $pdo->prepare('INSERT INTO users (username, password_hash, nama, role) VALUES (?, ?, ?, ?)');
foreach ($users as $u) {
    $st->execute([$u[0], password_hash($u[1], PASSWORD_DEFAULT), $u[2], $u[3]]);
}

$alat = [
    ['Jaring insang 50 m', 'Penangkapan', 6, 0],
    ['Pelampung', 'Keselamatan', 10, 1],
    ['GPS genggam', 'Navigasi', 2, 0],
    ['Cool box 80 L', 'Penyimpanan', 4, 0],
    ['Lampu sorot', 'Lainnya', 3, 0],
    ['Kompas laut', 'Navigasi', 3, 0],
    ['Pancing rawai', 'Penangkapan', 5, 0],
    ['Jangkar kecil', 'Lainnya', 2, 0],
];
$st = $pdo->prepare('INSERT INTO alat (nama, kategori, jumlah_total, jumlah_rusak) VALUES (?, ?, ?, ?)');
foreach ($alat as $a) {
    $st->execute($a);
}

// ambil id user dan alat yang barusan dibuat (id tidak selalu mulai dari 1)
function idUser($pdo, $username) {
    $st = $pdo->prepare('SELECT id FROM users WHERE username = ?');
    $st->execute([$username]);
    return (int)$st->fetchColumn();
}
function idAlat($pdo, $nama) {
    $st = $pdo->prepare('SELECT id FROM alat WHERE nama = ?');
    $st->execute([$nama]);
    return (int)$st->fetchColumn();
}

$pinjam = [
    [idUser($pdo, 'anggota1'), idAlat($pdo, 'Jaring insang 50 m'), 2, geser($hari, -2), geser($hari, 3), 'Disetujui', null, null],
    [idUser($pdo, 'anggota2'), idAlat($pdo, 'GPS genggam'), 1, geser($hari, 1), geser($hari, 3), 'Diajukan', null, null],
    [idUser($pdo, 'anggota1'), idAlat($pdo, 'Pelampung'), 3, geser($hari, -10), geser($hari, -7), 'Dikembalikan', null, 'baik'],
    [idUser($pdo, 'anggota2'), idAlat($pdo, 'Cool box 80 L'), 1, geser($hari, -5), geser($hari, -3), 'Ditolak', 'Cool box sedang dipakai acara kelompok', null],
    [idUser($pdo, 'anggota3'), idAlat($pdo, 'Lampu sorot'), 1, geser($hari, -6), geser($hari, -1), 'Disetujui', null, null],
];
$st = $pdo->prepare('INSERT INTO peminjaman (user_id, alat_id, jumlah, tgl_pinjam, tgl_kembali, status, alasan_tolak, kondisi_kembali) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
foreach ($pinjam as $p) {
    $st->execute($p);
}
echo "Selesai: " . count($users) . " user, " . count($alat) . " alat, " . count($pinjam) . " peminjaman.\n";

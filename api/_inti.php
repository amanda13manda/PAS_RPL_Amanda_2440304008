<?php
// file ini di-require oleh semua file di folder api
// isinya fungsi-fungsi yang dipakai bersama

require_once __DIR__ . '/../config/database.php';

session_start();
header('Content-Type: application/json; charset=utf-8');

define('MAKS_DURASI', 7);

set_exception_handler(function ($e) {
    kirim(['ok' => false, 'pesan' => 'Terjadi kesalahan di server.'], 500);
});

function kirim($data, $kode = 200) {
    http_response_code($kode);
    echo json_encode($data);
    exit;
}

function gagal($pesan, $kode = 400) {
    kirim(['ok' => false, 'pesan' => $pesan], $kode);
}

// isi request (JSON) dijadikan array
function ambilBody() {
    $isi = json_decode(file_get_contents('php://input'), true);
    return is_array($isi) ? $isi : [];
}

// tanggal hari ini. APP_TODAY hanya dipakai waktu testing supaya tanggalnya tetap
function hariIni() {
    return getenv('APP_TODAY') ?: date('Y-m-d');
}

function wajibLogin() {
    if (empty($_SESSION['user'])) {
        gagal('Silakan login dulu.', 401);
    }
    return $_SESSION['user'];
}

function wajibRole($daftar) {
    $user = wajibLogin();
    if (!in_array($user['role'], $daftar)) {
        gagal('Kamu tidak punya akses ke fitur ini.', 403);
    }
    return $user;
}

function tanggalValid($teks) {
    $d = DateTime::createFromFormat('Y-m-d', (string)$teks);
    return $d && $d->format('Y-m-d') === $teks;
}

function selisihHari($awal, $akhir) {
    return (int)((strtotime($akhir) - strtotime($awal)) / 86400);
}

// potongan SQL untuk menghitung jumlah tersedia
// tersedia = total - rusak - jumlah yang sedang dipinjam (status Disetujui)
function sqlTersedia() {
    return "a.jumlah_total - a.jumlah_rusak - COALESCE((SELECT SUM(p.jumlah) FROM peminjaman p WHERE p.alat_id = a.id AND p.status = 'Disetujui'), 0)";
}

function ambilAlat($id) {
    $st = koneksi()->prepare('SELECT a.*, ' . sqlTersedia() . ' AS tersedia FROM alat a WHERE a.id = ?');
    $st->execute([$id]);
    return $st->fetch();
}

// dipakai saat transaksi, supaya dua orang tidak bisa mengambil stok terakhir bersamaan
function kunciBaris() {
    return (getenv('DB_DRIVER') ?: 'mysql') === 'mysql' ? ' FOR UPDATE' : '';
}

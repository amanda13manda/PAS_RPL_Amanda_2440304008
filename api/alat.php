<?php
require_once __DIR__ . '/_inti.php';

$pdo = koneksi();
$metode = $_SERVER['REQUEST_METHOD'];

// daftar alat (semua yang sudah login), ada pencarian nama dan filter kategori
if ($metode === 'GET') {
    wajibLogin();
    $q = trim($_GET['q'] ?? '');
    $kategori = trim($_GET['kategori'] ?? '');

    $sql = 'SELECT a.*, ' . sqlTersedia() . ' AS tersedia FROM alat a WHERE 1=1';
    $param = [];
    if ($q !== '') {
        $sql .= ' AND a.nama LIKE ?';
        $param[] = '%' . $q . '%';
    }
    if ($kategori !== '') {
        $sql .= ' AND a.kategori = ?';
        $param[] = $kategori;
    }
    $sql .= ' ORDER BY a.nama';

    $st = $pdo->prepare($sql);
    $st->execute($param);
    kirim(['ok' => true, 'data' => $st->fetchAll()]);
}

// tambah / ubah alat (hanya admin)
if ($metode === 'POST') {
    wajibRole(['admin']);
    $b = ambilBody();
    $id = (int)($b['id'] ?? 0);
    $nama = trim($b['nama'] ?? '');
    $kategori = trim($b['kategori'] ?? '');
    $total = $b['jumlah_total'] ?? null;
    $rusak = $b['jumlah_rusak'] ?? 0;

    $kategoriBoleh = ['Penangkapan', 'Keselamatan', 'Navigasi', 'Penyimpanan', 'Lainnya'];

    if ($nama === '') {
        gagal('Nama alat wajib diisi.');
    }
    if (!in_array($kategori, $kategoriBoleh)) {
        gagal('Kategori tidak valid.');
    }
    if (!is_numeric($total) || (int)$total < 1) {
        gagal('Jumlah total minimal 1.');
    }
    if (!is_numeric($rusak) || (int)$rusak < 0 || (int)$rusak > (int)$total) {
        gagal('Jumlah rusak harus antara 0 dan jumlah total.');
    }
    $total = (int)$total;
    $rusak = (int)$rusak;

    if ($id > 0) {
        if (!ambilAlat($id)) {
            gagal('Alat tidak ditemukan.', 404);
        }
        $st = $pdo->prepare('UPDATE alat SET nama = ?, kategori = ?, jumlah_total = ?, jumlah_rusak = ? WHERE id = ?');
        $st->execute([$nama, $kategori, $total, $rusak, $id]);
        kirim(['ok' => true, 'id' => $id, 'pesan' => 'Alat diperbarui.']);
    }

    $st = $pdo->prepare('INSERT INTO alat (nama, kategori, jumlah_total, jumlah_rusak) VALUES (?, ?, ?, ?)');
    $st->execute([$nama, $kategori, $total, $rusak]);
    kirim(['ok' => true, 'id' => (int)$pdo->lastInsertId(), 'pesan' => 'Alat ditambahkan.'], 201);
}

gagal('Metode tidak didukung.', 405);

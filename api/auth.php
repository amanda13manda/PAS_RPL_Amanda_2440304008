<?php
require_once __DIR__ . '/_inti.php';

$aksi = $_GET['aksi'] ?? '';

if ($aksi === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $b = ambilBody();
    $username = trim($b['username'] ?? '');
    $password = $b['password'] ?? '';

    $st = koneksi()->prepare('SELECT * FROM users WHERE username = ?');
    $st->execute([$username]);
    $u = $st->fetch();

    if (!$u || !password_verify($password, $u['password_hash'])) {
        gagal('Username atau kata sandi salah.', 401);
    }

    session_regenerate_id(true);
    $_SESSION['user'] = ['id' => (int)$u['id'], 'username' => $u['username'], 'nama' => $u['nama'], 'role' => $u['role']];
    kirim(['ok' => true, 'user' => $_SESSION['user']]);
}

if ($aksi === 'logout') {
    $_SESSION = [];
    session_destroy();
    kirim(['ok' => true]);
}

gagal('Aksi tidak dikenal.', 404);

<?php
// koneksi database (PDO)
// pengaturan dibaca dari file .env supaya password tidak masuk ke kode

function bacaEnv() {
    $file = __DIR__ . '/../.env';
    if (!file_exists($file)) {
        return;
    }
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $baris) {
        $baris = trim($baris);
        if ($baris === '' || $baris[0] === '#' || strpos($baris, '=') === false) {
            continue;
        }
        list($nama, $nilai) = explode('=', $baris, 2);
        $nama = trim($nama);
        // kalau sudah di-set dari luar (misal saat testing), jangan ditimpa
        if (getenv($nama) === false) {
            putenv($nama . '=' . trim($nilai));
        }
    }
}

function koneksi() {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }
    bacaEnv();

    $driver = getenv('DB_DRIVER') ?: 'mysql';
    if ($driver === 'sqlite') {
        // sqlite hanya dipakai untuk menjalankan pengujian otomatis
        $pdo = new PDO('sqlite:' . getenv('DB_PATH'));
        $pdo->exec('PRAGMA foreign_keys = ON');
    } else {
        $host = getenv('DB_HOST') ?: 'localhost';
        $nama = getenv('DB_NAME') ?: 'sialat_nelayan';
        $dsn = "mysql:host=$host;dbname=$nama;charset=utf8mb4";
        $pdo = new PDO($dsn, getenv('DB_USER') ?: 'root', getenv('DB_PASS') ?: '');
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    return $pdo;
}

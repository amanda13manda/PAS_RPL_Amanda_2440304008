<?php
// cek siapa yang sedang login (dipanggil waktu halaman dibuka)
require_once __DIR__ . '/_inti.php';
kirim(['ok' => true, 'user' => $_SESSION['user'] ?? null, 'hari_ini' => hariIni()]);

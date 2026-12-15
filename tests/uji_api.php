<?php
// pengujian otomatis lewat API (tanpa PHPUnit, supaya mudah dibaca)
// pemakaian: php tests/uji_api.php http://127.0.0.1:8099 [lanjut]
// kode TC-xx sama dengan yang ada di TEST_PLAN.md

$base = rtrim($argv[1] ?? 'http://127.0.0.1:8099', '/');
$mode = $argv[2] ?? 'utama';
$hari = getenv('APP_TODAY') ?: date('Y-m-d');
$jumlahGagal = 0;
$jumlahCek = 0;

function g($n) { global $hari; return date('Y-m-d', strtotime("$hari $n days")); }

function req($jar, $metode, $path, $body = null) {
    global $base;
    $ch = curl_init($base . '/' . $path);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $metode,
        CURLOPT_COOKIEJAR => $jar,
        CURLOPT_COOKIEFILE => $jar,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }
    $isi = curl_exec($ch);
    $kode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$kode, json_decode($isi, true) ?: []];
}

function cek($id, $deskripsi, $kondisi, $info = '') {
    global $jumlahGagal, $jumlahCek;
    $jumlahCek++;
    if (!$kondisi) {
        $jumlahGagal++;
    }
    echo ($kondisi ? 'PASS' : 'FAIL') . "  $id  $deskripsi" . ($kondisi ? '' : "   -> $info") . "\n";
}

function masuk($username, $sandi = null) {
    $jar = tempnam(sys_get_temp_dir(), 'jar');
    if ($sandi === null) {
        $sandi = ['admin' => 'admin123', 'pengurus' => 'pengurus123'][$username] ?? 'anggota123';
    }
    list($k, $d) = req($jar, 'POST', 'api/auth.php?aksi=login', ['username' => $username, 'password' => $sandi]);
    return $jar;
}

function alatBaru($admin, $nama, $total, $rusak = 0) {
    list($k, $d) = req($admin, 'POST', 'api/alat.php', ['nama' => $nama, 'kategori' => 'Lainnya', 'jumlah_total' => $total, 'jumlah_rusak' => $rusak]);
    return $d['id'] ?? 0;
}

function cariAlat($jar, $id) {
    list($k, $d) = req($jar, 'GET', 'api/alat.php');
    foreach ($d['data'] ?? [] as $a) {
        if ((int)$a['id'] === (int)$id) return $a;
    }
    return null;
}

function ajukan($jar, $alat, $jml, $pinjam, $kembali) {
    return req($jar, 'POST', 'api/pinjaman.php?aksi=ajukan', ['alat_id' => $alat, 'jumlah' => $jml, 'tgl_pinjam' => $pinjam, 'tgl_kembali' => $kembali]);
}

// ---------- mode lanjut: dipanggil setelah server dimatikan lalu dinyalakan lagi ----------
if ($mode === 'lanjut') {
    $admin = masuk('admin');
    list($k, $d) = req($admin, 'GET', 'api/alat.php?q=' . urlencode('Jaring Uji'));
    cek('TC-21', 'Data alat masih ada setelah server dimulai ulang', $k === 200 && count($d['data']) >= 1, "status $k");
    echo "\nTotal: $jumlahCek, gagal: $jumlahGagal\n";
    exit($jumlahGagal > 0 ? 1 : 0);
}

$admin = masuk('admin');
$pengurus = masuk('pengurus');
$a1 = masuk('anggota1');
$a2 = masuk('anggota2');
$a3 = masuk('anggota3');

// TC-01 / TC-02 login
$jar = tempnam(sys_get_temp_dir(), 'jar');
list($k, $d) = req($jar, 'POST', 'api/auth.php?aksi=login', ['username' => 'anggota1', 'password' => 'anggota123']);
cek('TC-01', 'Login anggota dengan data benar', $k === 200 && ($d['user']['role'] ?? '') === 'anggota', "status $k");

$jar = tempnam(sys_get_temp_dir(), 'jar');
list($k, $d) = req($jar, 'POST', 'api/auth.php?aksi=login', ['username' => 'anggota1', 'password' => 'salah']);
list($k2, $me) = req($jar, 'GET', 'api/me.php');
cek('TC-02', 'Login dengan kata sandi salah ditolak 401 dan tidak ada sesi', $k === 401 && $me['user'] === null, "status $k");

// TC-03 / TC-04 admin kelola alat
list($k, $d) = req($admin, 'POST', 'api/alat.php', ['nama' => 'Jaring Uji', 'kategori' => 'Penangkapan', 'jumlah_total' => 10, 'jumlah_rusak' => 0]);
$ada = cariAlat($admin, $d['id'] ?? 0);
cek('TC-03', 'Admin menambah alat valid dan alat muncul di daftar', $k === 201 && $ada && $ada['nama'] === 'Jaring Uji', "status $k");

list($k, $d) = req($admin, 'POST', 'api/alat.php', ['nama' => 'Alat Nol', 'kategori' => 'Lainnya', 'jumlah_total' => 0, 'jumlah_rusak' => 0]);
list($k2, $dl) = req($admin, 'GET', 'api/alat.php?q=' . urlencode('Alat Nol'));
cek('TC-04', 'Jumlah total 0 ditolak 400 dan tidak tersimpan', $k === 400 && count($dl['data']) === 0, "status $k");

// TC-05 jumlah tersedia
$id = alatBaru($admin, 'Uji Tersedia', 5);
list($k, $d) = ajukan($a1, $id, 2, g(0), g(2));
req($pengurus, 'POST', 'api/pinjaman.php?aksi=setujui', ['id' => $d['id']]);
$a = cariAlat($a1, $id);
cek('TC-05', 'Alat total 5 dengan pinjaman Disetujui 2 menampilkan tersedia 3', (int)$a['tersedia'] === 3, 'tersedia ' . ($a['tersedia'] ?? '?'));

// TC-06 .. TC-09 pengajuan
$id = alatBaru($admin, 'Uji Ajukan', 5);
list($k, $d) = ajukan($a2, $id, 2, g(0), g(2));
list($k2, $r) = req($a2, 'GET', 'api/pinjaman.php?aksi=riwayat');
$status = '';
foreach ($r['data'] as $p) { if ((int)$p['id'] === (int)($d['id'] ?? 0)) $status = $p['status']; }
cek('TC-06', 'Anggota mengajukan 2 unit dengan tanggal valid, status Diajukan', $k === 201 && $status === 'Diajukan', "status $k / $status");

list($k, $d) = ajukan($a2, $id, 99, g(0), g(2));
cek('TC-07', 'Jumlah melebihi tersedia ditolak 400', $k === 400 && strpos($d['pesan'], 'Stok') !== false, "status $k");

list($k, $d) = ajukan($a2, $id, 1, g(3), g(1));
cek('TC-08', 'Tanggal kembali sebelum tanggal pinjam ditolak 400', $k === 400, "status $k");

$id9 = alatBaru($admin, 'Uji Durasi', 20);
list($k7, $d7) = ajukan($a2, $id9, 1, g(0), g(7));
list($k8, $d8) = ajukan($a2, $id9, 1, g(0), g(8));
cek('TC-09', 'Batas durasi: 7 hari diterima, 8 hari ditolak', $k7 === 201 && $k8 === 400, "7 hari: $k7, 8 hari: $k8");

// TC-10 .. TC-12 persetujuan
$id = alatBaru($admin, 'Uji Setuju', 5);
list($k, $d) = ajukan($a1, $id, 2, g(0), g(2));
$pid = $d['id'];
list($k, $d2) = req($pengurus, 'POST', 'api/pinjaman.php?aksi=setujui', ['id' => $pid]);
$a = cariAlat($a1, $id);
cek('TC-10', 'Pengurus menyetujui, status Disetujui dan tersedia turun dari 5 ke 3', $k === 200 && (int)$a['tersedia'] === 3, "status $k tersedia " . $a['tersedia']);

$id = alatBaru($admin, 'Uji Tolak', 5);
list($k, $d) = ajukan($a1, $id, 1, g(0), g(2));
$pid = $d['id'];
list($kTanpa, $x) = req($pengurus, 'POST', 'api/pinjaman.php?aksi=tolak', ['id' => $pid, 'alasan' => '']);
list($kDengan, $x) = req($pengurus, 'POST', 'api/pinjaman.php?aksi=tolak', ['id' => $pid, 'alasan' => 'Alat dipakai acara']);
list($k, $r) = req($a1, 'GET', 'api/pinjaman.php?aksi=riwayat');
$st = ''; foreach ($r['data'] as $p) { if ((int)$p['id'] === (int)$pid) $st = $p['status'] . '/' . $p['alasan_tolak']; }
cek('TC-11', 'Tolak tanpa alasan ditolak sistem, dengan alasan berstatus Ditolak', $kTanpa === 400 && $kDengan === 200 && $st === 'Ditolak/Alat dipakai acara', "$kTanpa $kDengan $st");

$id = alatBaru($admin, 'Uji Ganda', 5);
list($k, $d) = ajukan($a1, $id, 1, g(0), g(2));
req($pengurus, 'POST', 'api/pinjaman.php?aksi=setujui', ['id' => $d['id']]);
list($k2, $d2) = req($pengurus, 'POST', 'api/pinjaman.php?aksi=setujui', ['id' => $d['id']]);
$a = cariAlat($a1, $id);
cek('TC-12', 'Menyetujui pengajuan yang sudah Disetujui ditolak 409, status tidak berubah', $k2 === 409 && (int)$a['tersedia'] === 4, "status $k2 tersedia " . $a['tersedia']);

// TC-13 / TC-14 pengembalian
$id = alatBaru($admin, 'Uji Kembali Baik', 5);
list($k, $d) = ajukan($a1, $id, 2, g(0), g(2));
req($pengurus, 'POST', 'api/pinjaman.php?aksi=setujui', ['id' => $d['id']]);
list($k, $x) = req($pengurus, 'POST', 'api/pinjaman.php?aksi=kembali', ['id' => $d['id'], 'kondisi' => 'baik']);
$a = cariAlat($a1, $id);
cek('TC-13', 'Pengembalian kondisi baik: Dikembalikan dan tersedia pulih ke 5', $k === 200 && (int)$a['tersedia'] === 5, "status $k tersedia " . $a['tersedia']);

$id = alatBaru($admin, 'Uji Rusak Berat', 5);
list($k, $d) = ajukan($a1, $id, 2, g(0), g(2));
req($pengurus, 'POST', 'api/pinjaman.php?aksi=setujui', ['id' => $d['id']]);
list($k, $x) = req($pengurus, 'POST', 'api/pinjaman.php?aksi=kembali', ['id' => $d['id'], 'kondisi' => 'rusak berat']);
$a = cariAlat($a1, $id);
cek('TC-14', 'Kondisi rusak berat: jumlah rusak jadi 2 dan tersedia 3', (int)$a['jumlah_rusak'] === 2 && (int)$a['tersedia'] === 3, 'rusak ' . $a['jumlah_rusak'] . ' tersedia ' . $a['tersedia']);

// TC-15 anggota hanya melihat riwayat sendiri
list($k, $r) = req($a2, 'GET', 'api/pinjaman.php?aksi=riwayat');
$bukanMilik = 0;
foreach ($r['data'] as $p) { if ($p['peminjam'] !== 'anggota2') $bukanMilik++; }
cek('TC-15', 'Anggota hanya melihat pinjaman miliknya sendiri', $k === 200 && count($r['data']) > 0 && $bukanMilik === 0, "baris milik orang lain: $bukanMilik");

// TC-16 laporan: bandingkan sebelum dan sesudah menambah 3 pengajuan
$id = alatBaru($admin, 'Uji Laporan', 10);
$url = 'api/laporan.php?dari=' . g(-30) . '&sampai=' . g(10);
list($k, $sebelum) = req($pengurus, 'GET', $url);
list($k, $d1) = ajukan($a1, $id, 1, g(0), g(2));
list($k, $d2) = ajukan($a1, $id, 2, g(0), g(2));
list($k, $d3) = ajukan($a1, $id, 3, g(0), g(2));
req($pengurus, 'POST', 'api/pinjaman.php?aksi=setujui', ['id' => $d1['id']]);
req($pengurus, 'POST', 'api/pinjaman.php?aksi=tolak', ['id' => $d2['id'], 'alasan' => 'uji']);
req($pengurus, 'POST', 'api/pinjaman.php?aksi=setujui', ['id' => $d3['id']]);
req($pengurus, 'POST', 'api/pinjaman.php?aksi=kembali', ['id' => $d3['id'], 'kondisi' => 'baik']);
list($k, $sesudah) = req($pengurus, 'GET', $url);
$ok = $k === 200
    && $sesudah['total_pengajuan'] - $sebelum['total_pengajuan'] === 3
    && $sesudah['per_status']['Disetujui'] - $sebelum['per_status']['Disetujui'] === 1
    && $sesudah['per_status']['Ditolak'] - $sebelum['per_status']['Ditolak'] === 1
    && $sesudah['per_status']['Dikembalikan'] - $sebelum['per_status']['Dikembalikan'] === 1
    && $sesudah['total_unit'] - $sebelum['total_unit'] === 6;
cek('TC-16', 'Laporan periode: jumlah per status dan total unit sesuai data', $ok, json_encode($sesudah));

// TC-17 hak akses
list($kLap, $x) = req($a1, 'GET', 'api/laporan.php');
list($kSetuju, $x) = req($a1, 'POST', 'api/pinjaman.php?aksi=setujui', ['id' => 1]);
list($kAlat, $x) = req($a1, 'POST', 'api/alat.php', ['nama' => 'x', 'kategori' => 'Lainnya', 'jumlah_total' => 1]);
$anon = tempnam(sys_get_temp_dir(), 'jar');
list($kAnon, $x) = req($anon, 'GET', 'api/alat.php');
cek('TC-17', 'Anggota ke laporan, persetujuan, kelola alat = 403; anonim = 401', $kLap === 403 && $kSetuju === 403 && $kAlat === 403 && $kAnon === 401, "$kLap $kSetuju $kAlat $kAnon");

// TC-18 hash password
$pdo = new PDO('sqlite:' . getenv('DB_PATH'));
$hash = $pdo->query("SELECT password_hash FROM users WHERE username = 'anggota1'")->fetchColumn();
cek('TC-18', 'Kata sandi di database berupa hash, bukan teks asli', $hash !== 'anggota123' && password_verify('anggota123', $hash) && strlen($hash) > 40, $hash);

// TC-19 dua pengajuan bersaing
$id = alatBaru($admin, 'Uji Bersaing', 5);
list($k, $d1) = ajukan($a1, $id, 3, g(0), g(2));
list($k, $d2) = ajukan($a2, $id, 3, g(0), g(2));
list($kS1, $x) = req($pengurus, 'POST', 'api/pinjaman.php?aksi=setujui', ['id' => $d1['id']]);
list($kS2, $x) = req($pengurus, 'POST', 'api/pinjaman.php?aksi=setujui', ['id' => $d2['id']]);
$a = cariAlat($a1, $id);
cek('TC-19', 'Dua pengajuan 3 unit pada stok 5: yang kedua gagal, tersedia tetap 2 (tidak negatif)', $kS1 === 200 && $kS2 === 400 && (int)$a['tersedia'] === 2, "$kS1 $kS2 tersedia " . $a['tersedia']);

// TC-20 kinerja 500 alat
$pdo->beginTransaction();
$ins = $pdo->prepare("INSERT INTO alat (nama, kategori, jumlah_total, jumlah_rusak) VALUES (?, 'Lainnya', 5, 0)");
for ($i = 1; $i <= 500; $i++) { $ins->execute(["Alat massal $i"]); }
$pdo->commit();
$mulai = microtime(true);
list($k, $d) = req($a1, 'GET', 'api/alat.php');
$detik = microtime(true) - $mulai;
cek('TC-20', 'Daftar alat dengan 500+ data dimuat di bawah 3 detik (' . round($detik, 2) . ' dtk)', $k === 200 && count($d['data']) >= 500 && $detik < 3, "status $k, $detik detik");

// TC-22 .. TC-24 aturan keterlambatan (CR-01)
$id = alatBaru($admin, 'Uji Terlambat', 10);
list($k, $d) = ajukan($a3, $id, 1, g(0), g(2));
cek('TC-22', 'Anggota dengan pinjaman terlambat tidak bisa mengajukan baru (400)', $k === 400 && strpos($d['pesan'], 'terlambat') !== false, "status $k");

list($k, $d) = ajukan($a1, $id, 1, g(0), g(2));
cek('TC-23', 'Anggota dengan pinjaman belum lewat tanggal tetap bisa mengajukan', $k === 201, "status $k");

list($k, $r) = req($a3, 'GET', 'api/pinjaman.php?aksi=riwayat');
$tanda = false;
foreach ($r['data'] as $p) { if ($p['status'] === 'Disetujui' && $p['terlambat'] === true) $tanda = true; }
cek('TC-24', 'Riwayat memberi label Terlambat pada pinjaman yang lewat tanggal kembali', $tanda, 'tidak ada label terlambat');

echo "\nTotal: $jumlahCek, gagal: $jumlahGagal (TC-21 dicek setelah server dimulai ulang)\n";
exit($jumlahGagal > 0 ? 1 : 0);

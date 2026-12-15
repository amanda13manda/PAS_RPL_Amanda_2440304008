# SiAlat Nelayan (versi PHP + MySQL)

Aplikasi web untuk mencatat peminjaman peralatan bersama kelompok nelayan.
Tugas PAS Rekayasa Perangkat Lunak, Proyek 8 (Sistem Peminjaman Peralatan Kelompok Nelayan).
Struktur dan cara kerjanya dibuat sama seperti proyek pemweb-obe: PHP biasa untuk API, JavaScript biasa untuk tampilan, database MySQL di Laragon.

## Masalah yang diselesaikan
Peralatan bersama (jaring, pelampung, GPS, cool box) dicatat di buku atau lewat pesan, sehingga ketersediaan, status pinjaman, pengembalian, dan kondisi alat sulit dipantau.

## Fitur
| Fitur | Peran |
|---|---|
| Login dan menu sesuai peran | semua |
| Daftar alat + jumlah tersedia, cari nama, filter kategori | semua |
| Kelola alat (tambah, ubah) | admin |
| Ajukan pinjaman | anggota |
| Setujui / tolak (alasan wajib) | pengurus |
| Catat pengembalian + kondisi alat (baik, rusak ringan, rusak berat) | pengurus |
| Riwayat (anggota: milik sendiri, pengurus dan admin: semua) | semua |
| Laporan per periode dan 5 alat paling sering dipinjam | pengurus, admin |
| Blokir pengajuan bagi anggota yang masih punya pinjaman terlambat (CR-01) | anggota |

Alur status: Diajukan, lalu Disetujui atau Ditolak, lalu Dikembalikan.

Aturan: jumlah minimal 1 dan tidak boleh melebihi tersedia, tanggal pinjam tidak boleh sebelum hari ini, tanggal kembali tidak boleh sebelum tanggal pinjam, durasi maksimal 7 hari. Jumlah tersedia = total - rusak berat - jumlah pada pinjaman yang sedang Disetujui (dihitung lewat query, tidak disimpan).

## Cara menjalankan (Laragon)
1. Salin folder ini ke `C:\laragon\www\sialat-nelayan`.
2. Salin `.env.example` menjadi `.env`, sesuaikan user dan password MySQL kalau perlu.
3. Buat database `sialat_nelayan` (phpMyAdmin atau HeidiSQL), lalu import `data/schema.sql`.
4. Buka terminal Laragon di folder proyek, jalankan `php data/seed_users.php` untuk mengisi data contoh.
5. Buka `http://localhost/sialat-nelayan/` di browser.

Akun demo (fiktif): `admin / admin123`, `pengurus / pengurus123`, `anggota1`, `anggota2`, `anggota3` dengan sandi `anggota123`.
`anggota3` sengaja punya pinjaman yang sudah lewat tanggal kembali, untuk mencoba aturan CR-01.

## Struktur folder
```
api/        _inti.php (fungsi bersama), auth.php, me.php, alat.php, pinjaman.php, laporan.php
config/     database.php (koneksi PDO, baca .env)
data/       schema.sql, seed_users.php
js/         utils, api, menu, app, alat, pinjam, persetujuan, laporan, admin
tests/      pengujian otomatis (lihat TEST_PLAN.md)
docs/       screenshot
index.html, style.css
```

## Menjalankan pengujian
`bash tests/jalankan_uji.sh` (butuh PHP dengan ekstensi curl dan pdo_sqlite). Pengujian memakai database SQLite sementara, bukan MySQL, jadi database sendiri tidak tersentuh. Hasil terakhir ada di `tests/hasil_uji.txt`.

## Keterbatasan
- Belum ada perlindungan CSRF dan pembatasan percobaan login.
- Belum ada halaman kelola pengguna (akun dibuat lewat `seed_users.php`).
- Pengujian otomatis berjalan di SQLite. Kode untuk MySQL (misalnya `FOR UPDATE` saat persetujuan) belum dijalankan di MySQL sungguhan oleh pembuat tulisan ini, jadi coba dulu di Laragon dan laporkan kalau ada error.
- Belum diuji oleh pengguna nyata.
- `APP_TODAY` di `.env` hanya untuk pengujian. Jangan diisi di penggunaan biasa.

## Penggunaan AI
Aplikasi ini dikerjakan dengan bantuan AI (Claude). Rinciannya ada di `AI_USAGE_LOG.md`.

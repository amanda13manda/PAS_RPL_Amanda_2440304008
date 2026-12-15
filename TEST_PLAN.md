# Rencana dan hasil pengujian

Pengujian otomatis ada di `tests/uji_api.php`, dijalankan dengan `bash tests/jalankan_uji.sh`.
Skrip memanggil API lewat HTTP (curl) memakai database SQLite sementara dan tanggal tetap 2026-12-14.

| ID | Kebutuhan | Jenis | Yang diuji | Hasil terakhir |
|---|---|---|---|---|
| TC-01 | FR-01 | Positif | Login anggota dengan data benar | PASS |
| TC-02 | FR-01 | Negatif | Kata sandi salah: 401, tidak ada sesi | PASS |
| TC-03 | FR-02 | Positif | Admin menambah alat valid | PASS |
| TC-04 | FR-02 | Negatif | Jumlah total 0 ditolak 400 | PASS |
| TC-05 | FR-03 | Positif | Total 5, pinjaman Disetujui 2, tersedia 3 | PASS |
| TC-06 | FR-04 | Positif | Ajukan 2 unit, status Diajukan | PASS |
| TC-07 | FR-04 | Negatif | Jumlah melebihi tersedia, 400 | PASS |
| TC-08 | FR-04 | Negatif | Tanggal kembali sebelum tanggal pinjam, 400 | PASS |
| TC-09 | FR-04 | Batas | Durasi 7 hari diterima, 8 hari ditolak | PASS |
| TC-10 | FR-05 | Positif | Setujui, tersedia turun 5 ke 3 | PASS |
| TC-11 | FR-05 | Negatif | Tolak tanpa alasan gagal, dengan alasan berhasil | PASS |
| TC-12 | FR-05 | Negatif | Setujui dua kali, 409 | PASS |
| TC-13 | FR-06 | Positif | Kembali kondisi baik, stok pulih | PASS |
| TC-14 | FR-06 | Batas | Rusak berat menambah jumlah rusak | PASS |
| TC-15 | FR-07 | Negatif | Anggota hanya melihat riwayat sendiri | PASS |
| TC-16 | FR-08 | Positif | Laporan per status dan total unit sesuai | PASS |
| TC-17 | NFR-02 | Negatif | Anggota ke fitur pengurus/admin 403, anonim 401 | PASS |
| TC-18 | NFR-03 | Positif | Kata sandi tersimpan sebagai hash | PASS |
| TC-19 | NFR-04 | Batas | Dua pengajuan bersaing, stok tidak negatif | PASS |
| TC-20 | NFR-01 | Positif | 500+ alat dimuat di bawah 3 detik | PASS |
| TC-21 | NFR-05 | Positif | Data masih ada setelah server dimulai ulang | PASS |
| TC-22 | FR-09 (CR-01) | Negatif | Anggota terlambat tidak bisa mengajukan | PASS |
| TC-23 | FR-04 (regresi) | Positif | Anggota belum terlambat tetap bisa mengajukan | PASS |
| TC-24 | FR-07 (CR-01) | Positif | Label Terlambat pada riwayat | PASS |

Hasil lengkap: `tests/hasil_uji.txt` (24 dari 24 lulus, tidak ada FAIL).

## Catatan jujur
- Uji coba sabotase: saat batas durasi sengaja diubah dari 7 ke 9 hari di kode, TC-09 berubah menjadi FAIL. Setelah dikembalikan ke 7, semua lulus lagi. Ini menunjukkan pengujiannya benar-benar bisa menangkap kesalahan.
- Pengujian berjalan di SQLite, bukan MySQL. Perbedaan yang diketahui: `FOR UPDATE` hanya dipakai di MySQL. Perlu dicoba sekali di Laragon.
- Uji ditulis oleh pembuat kode yang sama, jadi bisa saja ada kasus yang terlewat.
- Pengujian tampilan (klik di browser) hanya dilakukan sekali secara manual lewat otomatisasi untuk mengambil screenshot di `docs/screenshot`. Screenshot memakai tanggal tetap 2026-12-14.
- Belum ada uji CSRF, uji beban nyata, dan uji kemudahan pemakaian.

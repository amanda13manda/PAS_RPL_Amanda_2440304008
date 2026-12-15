-- skema database SiAlat Nelayan
-- cara pakai: buat database sialat_nelayan di phpMyAdmin / HeidiSQL, lalu import file ini

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(30) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    nama VARCHAR(60) NOT NULL,
    role VARCHAR(10) NOT NULL          -- anggota / pengurus / admin
) ENGINE=InnoDB;

CREATE TABLE alat (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(80) NOT NULL,
    kategori VARCHAR(20) NOT NULL,
    jumlah_total INT NOT NULL,
    jumlah_rusak INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE peminjaman (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    alat_id INT NOT NULL,
    jumlah INT NOT NULL,
    tgl_pinjam DATE NOT NULL,
    tgl_kembali DATE NOT NULL,
    status VARCHAR(15) NOT NULL DEFAULT 'Diajukan',  -- Diajukan / Disetujui / Ditolak / Dikembalikan
    alasan_tolak VARCHAR(200) NULL,
    kondisi_kembali VARCHAR(20) NULL,
    diputuskan_oleh INT NULL,
    dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (alat_id) REFERENCES alat(id)
) ENGINE=InnoDB;

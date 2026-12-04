-- =====================================================================
-- Database  : db_kue_mama_kembar
-- Sumber    : Laporan Basis Data UMKM Kue Mama Kembar (Bab IV & Lampiran F)
-- Tambahan  : tabel ADMIN_USERS untuk login dashboard (tidak ada di ERD laporan)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS db_kue_mama_kembar
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_kue_mama_kembar;

DROP TABLE IF EXISTS DETAIL_TRANSAKSI;
DROP TABLE IF EXISTS TRANSAKSI;
DROP TABLE IF EXISTS PENGELUARAN;
DROP TABLE IF EXISTS PELANGGAN;
DROP TABLE IF EXISTS MENU;
DROP TABLE IF EXISTS ADMIN_USERS;

-- ---------- DDL (Bab 4.3) ----------
CREATE TABLE PELANGGAN (
  id_pelanggan   INT AUTO_INCREMENT PRIMARY KEY,
  nama_pelanggan VARCHAR(100) NOT NULL,
  no_wa          VARCHAR(15)  NOT NULL UNIQUE
);

CREATE TABLE MENU (
  id_menu   INT AUTO_INCREMENT PRIMARY KEY,
  nama_menu VARCHAR(100) NOT NULL,
  harga     INT NOT NULL
);

CREATE TABLE TRANSAKSI (
  id_transaksi   INT AUTO_INCREMENT PRIMARY KEY,
  id_pelanggan   INT NULL,
  tipe_transaksi ENUM('Harian','PO') NOT NULL,
  tgl_transaksi  DATE NOT NULL,
  jam_ambil      TIME NULL,
  total_tagihan  INT DEFAULT 0,
  biaya_antar    INT DEFAULT 0,          -- ALTER TABLE pada Bab 4.4 (digabung ke CREATE)
  nominal_dp     INT DEFAULT 0,
  status_bayar   ENUM('Lunas','Belum Lunas') NOT NULL,
  FOREIGN KEY (id_pelanggan) REFERENCES PELANGGAN(id_pelanggan) ON DELETE SET NULL
);

CREATE TABLE DETAIL_TRANSAKSI (
  id_detail    INT AUTO_INCREMENT PRIMARY KEY,
  id_transaksi INT NOT NULL,
  id_menu      INT NOT NULL,
  qty          INT NOT NULL,
  subtotal     INT NOT NULL,
  FOREIGN KEY (id_transaksi) REFERENCES TRANSAKSI(id_transaksi) ON DELETE CASCADE,
  FOREIGN KEY (id_menu)      REFERENCES MENU(id_menu)           ON DELETE CASCADE
);

CREATE TABLE PENGELUARAN (
  id_pengeluaran  INT AUTO_INCREMENT PRIMARY KEY,
  tgl_pengeluaran DATE NOT NULL,
  deskripsi       VARCHAR(255) NOT NULL,
  nominal         INT NOT NULL
);

CREATE INDEX idx_transaksi_tgl  ON TRANSAKSI (tgl_transaksi);
CREATE INDEX idx_pengeluaran_tgl ON PENGELUARAN (tgl_pengeluaran);

-- ---------- Tambahan untuk aplikasi ----------
CREATE TABLE ADMIN_USERS (
  id_admin      INT AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  nama_lengkap  VARCHAR(100) NOT NULL
);

-- Login awal: admin / admin123  (SEGERA ganti, lihat README)
INSERT INTO ADMIN_USERS (username, password_hash, nama_lengkap) VALUES
('admin', '$2y$10$CuUamz2o6GGradS2/b3i8u3U8HrXKyJ2J7pD5izB8AYVYsemCnyFm', 'Bule (Pemilik)');

-- ---------- Master data MENU (Lampiran C: daftar harga & menu) ----------
INSERT INTO MENU (nama_menu, harga) VALUES
-- Rp2.000
('Risol Mayo', 2000), ('Risol Kentang Wortel', 2000), ('Lumpia Rebung', 2000),
('Lumpia Sayur', 2000), ('Lumpia Bihun', 2000), ('Pastel / Jalangkote', 2000),
('Martabak Telur', 2000), ('Donat Seres / Gula', 2000), ('Dadar Gulung', 2000),
('Bingka Labu', 2000), ('Onde-onde', 2000), ('Panada Abon Sapi', 2000),
('Roti Kentang Wortel', 2000), ('Kue Pare', 2000), ('Klepon', 2000),
('Unti KC Ijo / Pisang / Inti Kelapa', 2000), ('Mendut', 2000), ('Roti Pisang', 2000),
-- Rp2.500
('Lemper Abon Sapi', 2500), ('Arem-arem', 2500), ('Putu Ayu', 2500),
('Panada Abon Ikan / Ayam', 2500), ('Lapis Singkong Pelangi', 2500),
('Tahu Isi Sayur / Bihun', 2500), ('Tahu Fantasi', 2500), ('Tahu Bakso', 2500),
('Siomay', 2500), ('Combro', 2500), ('Sanggar Banyu', 2500), ('Gabin Fla', 2500),
('Mageli', 2500), ('Ketan Serundeng', 2500),
-- Rp3.000
('Tahu Fantasi Telur Puyuh', 3000),
('Soes', 3000), ('Pie Buah', 3000), ('Bolu Pandan / Bolu Coklat', 3000),
('Kroket', 3000), ('Bolu Gulung', 3000), ('Bolu Sarang Semut', 3000), ('Aneka Puding', 3000),
-- Rp5.000
('Lemper Abon Ayam / Ikan', 5000);

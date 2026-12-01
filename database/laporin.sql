CREATE DATABASE IF NOT EXISTS laporin CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE laporin;
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(150) NOT NULL,
    email VARCHAR(190) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('masyarakat','petugas','admin') DEFAULT 'masyarakat'
);
CREATE TABLE kategori (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) UNIQUE NOT NULL
);
INSERT INTO kategori(nama) VALUES ('Infrastruktur'),('Kebersihan'),('Lingkungan'),('Pelayanan publik'),('Lainnya');
CREATE TABLE instansi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(150) UNIQUE NOT NULL
);
CREATE TABLE pengaduan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tiket VARCHAR(32) UNIQUE NOT NULL,
    user_id INT NOT NULL,
    kategori INT NOT NULL,
    judul VARCHAR(150) NOT NULL,
    lokasi VARCHAR(255) NOT NULL,
    isi TEXT NOT NULL,
    rahasia BOOLEAN DEFAULT 0,
    bukti MEDIUMBLOB,
    mime VARCHAR(30),
    status VARCHAR(30) DEFAULT 'Dikirim',
    petugas_id INT NULL,
    dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(user_id) REFERENCES users(id),
    FOREIGN KEY(kategori) REFERENCES kategori(id),
    FOREIGN KEY(petugas_id) REFERENCES users(id)
);
CREATE TABLE tanggapan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pengaduan_id INT NOT NULL,
    user_id INT NOT NULL,
    isi TEXT NOT NULL,
    dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(pengaduan_id) REFERENCES pengaduan(id),
    FOREIGN KEY(user_id) REFERENCES users(id)
);

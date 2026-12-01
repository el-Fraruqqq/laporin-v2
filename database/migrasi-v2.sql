USE laporin;
ALTER TABLE users ADD COLUMN IF NOT EXISTS aktif TINYINT NOT NULL DEFAULT 1;
CREATE TABLE IF NOT EXISTS penilaian (
    pengaduan_id INT PRIMARY KEY,
    nilai TINYINT NOT NULL,
    ulasan TEXT,
    FOREIGN KEY (pengaduan_id) REFERENCES pengaduan(id)
);
CREATE TABLE IF NOT EXISTS audit_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    pengaduan_id INT NOT NULL,
    aksi VARCHAR(150) NOT NULL,
    dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (pengaduan_id) REFERENCES pengaduan(id)
);

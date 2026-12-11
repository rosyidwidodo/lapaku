-- Jalankan HANYA jika database lama (tanpa kolom username) sudah terlanjur di-import.
USE lapaku;
ALTER TABLE users ADD COLUMN username VARCHAR(30) NULL AFTER id;
UPDATE users SET username = 'admin' WHERE email = 'admin@lapaku.id';
UPDATE users SET username = 'user'  WHERE email = 'budi@mail.com';
UPDATE users SET username = 'sari'  WHERE email = 'sari@mail.com';
UPDATE users SET username = CONCAT('user', id) WHERE username IS NULL;
ALTER TABLE users MODIFY username VARCHAR(30) NOT NULL, ADD UNIQUE KEY uq_username (username);
-- Reset password akun demo ke admin123 / user123 (di-hash otomatis saat login pertama)
UPDATE users SET password = 'PLAIN:admin123' WHERE username = 'admin';
UPDATE users SET password = 'PLAIN:user123'  WHERE username = 'user';

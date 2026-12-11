-- =========================================================
--  Lapaku E-Commerce  |  Skema + data contoh (MySQL 5.7+/MariaDB 10.3+)
--  Import:  mysql -u root -p < database.sql   (atau lewat phpMyAdmin)
-- =========================================================
DROP DATABASE IF EXISTS lapaku;
CREATE DATABASE lapaku CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lapaku;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(30) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  phone VARCHAR(20) NOT NULL,
  address TEXT,
  city VARCHAR(80),
  postal_code VARCHAR(10),
  password VARCHAR(255) NOT NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  icon VARCHAR(10) DEFAULT '🛍️'
) ENGINE=InnoDB;

CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT NULL,
  name VARCHAR(160) NOT NULL,
  description TEXT,
  price INT NOT NULL,
  discount_percent TINYINT NOT NULL DEFAULT 0,
  stock INT NOT NULL DEFAULT 0,
  sold INT NOT NULL DEFAULT 0,
  weight_gram INT NOT NULL DEFAULT 500,
  image VARCHAR(255),
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
  INDEX (name)
) ENGINE=InnoDB;

CREATE TABLE promos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(120) NOT NULL,
  code VARCHAR(30) NOT NULL UNIQUE,
  description VARCHAR(255),
  type ENUM('percent','nominal') NOT NULL DEFAULT 'percent',
  value INT NOT NULL,
  min_purchase INT NOT NULL DEFAULT 0,
  max_discount INT NOT NULL DEFAULT 0,
  quota INT NOT NULL DEFAULT 100,
  used INT NOT NULL DEFAULT 0,
  color VARCHAR(20) NOT NULL DEFAULT 'teal',
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE carts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  product_id INT NOT NULL,
  qty INT NOT NULL DEFAULT 1,
  UNIQUE KEY uq_cart (user_id, product_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  invoice VARCHAR(40) NOT NULL UNIQUE,
  user_id INT NULL,
  recipient_name VARCHAR(100) NOT NULL,
  recipient_phone VARCHAR(20) NOT NULL,
  shipping_address TEXT NOT NULL,
  courier VARCHAR(40) NOT NULL,
  tracking_number VARCHAR(40),
  payment_method VARCHAR(30) NOT NULL,
  promo_code VARCHAR(30),
  subtotal INT NOT NULL,
  discount INT NOT NULL DEFAULT 0,
  shipping_cost INT NOT NULL DEFAULT 0,
  total INT NOT NULL,
  note VARCHAR(255),
  status ENUM('pending','paid','processing','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending',
  paid_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX (status), INDEX (created_at)
) ENGINE=InnoDB;

CREATE TABLE order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT NULL,
  product_name VARCHAR(160) NOT NULL,
  product_image VARCHAR(255),
  price INT NOT NULL,
  qty INT NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE order_tracking (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  status VARCHAR(20) NOT NULL,
  note VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  user_id INT NULL,
  order_id INT NULL,
  rating TINYINT NOT NULL,
  comment TEXT,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_review (product_id, user_id, order_id),
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
--  DATA CONTOH
--  Password "PLAIN:..." otomatis di-hash (bcrypt) saat login pertama.
--  Admin : username admin / admin123
--  User  : username user  / user123
--  (login juga bisa pakai email)
-- ---------------------------------------------------------
INSERT INTO users (username,name,email,phone,address,city,postal_code,password,role) VALUES
('admin','Admin Lapaku','admin@lapaku.id','081200000000','Jl. Kebon Sirih No. 1','Jakarta Pusat','10340','PLAIN:admin123','admin'),
('user','Budi Santoso','budi@mail.com','081234567890','Jl. Melati No. 12, RT 03/RW 05, Kel. Tebet Barat','Jakarta Selatan','12810','PLAIN:user123','user'),
('sari','Sari Wulandari','sari@mail.com','085712345678','Perum Griya Asri Blok C2 No. 7','Bandung','40286','PLAIN:user123','user');

INSERT INTO categories (name,icon) VALUES
('Elektronik','🎧'),('Fashion Pria','👕'),('Fashion Wanita','👗'),('Kecantikan','💄'),
('Rumah Tangga','🏠'),('Olahraga','⚽'),('Makanan & Minuman','🍜'),('Hobi & Buku','📚');

INSERT INTO products (category_id,name,description,price,discount_percent,stock,sold,image) VALUES
(1,'TWS Earbuds Pro ANC Bluetooth 5.3','Earbuds nirkabel dengan Active Noise Cancelling hingga 35 dB.\n\n• Baterai 6 jam + 24 jam dengan case\n• Mode transparansi\n• Tahan percikan IPX4\n• Garansi resmi 1 tahun',459000,30,48,312,'https://picsum.photos/seed/earbuds/600/600'),
(1,'Powerbank 20000mAh Fast Charging 22.5W','Powerbank kapasitas besar dengan dua port USB-A dan satu USB-C PD. Layar digital menunjukkan sisa daya. Aman dibawa ke kabin pesawat.',289000,15,75,540,'https://picsum.photos/seed/powerbank/600/600'),
(1,'Smartwatch Fit 3 AMOLED 1.8"','Pantau detak jantung, SpO2, tidur, dan 100+ mode olahraga. Layar AMOLED terang, baterai hingga 10 hari. Notifikasi WhatsApp langsung di pergelangan.',649000,20,30,198,'https://picsum.photos/seed/smartwatch/600/600'),
(1,'Keyboard Mekanikal 75% Hot-Swap','Keyboard mekanikal layout 75% dengan switch hot-swappable, RGB per-key, koneksi kabel/Bluetooth/2.4GHz. Keycaps PBT double-shot.',799000,0,4,87,'https://picsum.photos/seed/keyboard/600/600'),
(2,'Kemeja Oxford Lengan Panjang Slim Fit','Kemeja katun Oxford premium, adem dan tidak mudah kusut. Tersedia ukuran S–XXL. Cocok untuk kerja maupun santai.',189000,25,120,860,'https://picsum.photos/seed/shirt/600/600'),
(2,'Celana Chino Stretch Pria','Celana chino bahan twill stretch, nyaman untuk aktivitas seharian. Potongan slim, pinggang dengan karet tersembunyi.',219000,0,64,402,'https://picsum.photos/seed/chino/600/600'),
(3,'Dress Midi Linen Motif Bunga','Dress midi bahan linen rayon yang jatuh dan adem. Motif bunga lembut, kancing depan, busui friendly.',245000,35,40,615,'https://picsum.photos/seed/dress/600/600'),
(3,'Tas Selempang Kulit Sintetis Mini','Tas selempang mungil dengan tali yang bisa diatur. Muat ponsel, dompet, dan kunci. Bahan kulit sintetis tahan air.',139000,10,3,1203,'https://picsum.photos/seed/bag/600/600'),
(4,'Serum Niacinamide 10% + Zinc 30ml','Serum pencerah yang membantu menyamarkan noda hitam dan mengontrol minyak. BPOM, tanpa alkohol, tanpa pewangi.',89000,20,200,2310,'https://picsum.photos/seed/serum/600/600'),
(4,'Sunscreen Gel SPF 50 PA++++','Tabir surya ringan bertekstur gel, tidak lengket dan tanpa whitecast. Cocok untuk kulit berminyak dan berjerawat.',69000,0,150,1780,'https://picsum.photos/seed/sunscreen/600/600'),
(5,'Air Fryer Digital 5 Liter','Masak lebih sehat dengan sedikit minyak. 8 menu preset, layar sentuh, keranjang anti lengket yang mudah dicuci.',899000,28,22,356,'https://picsum.photos/seed/airfryer/600/600'),
(5,'Set Wadah Kaca Kedap Udara 5 pcs','Wadah kaca borosilikat tahan panas, aman untuk microwave dan oven. Tutup dengan 4 pengunci kedap udara.',179000,0,80,290,'https://picsum.photos/seed/container/600/600'),
(6,'Matras Yoga TPE 6mm Anti Slip','Matras yoga dua lapis bahan TPE ramah lingkungan, empuk dan tidak licin. Bonus tali pengikat.',159000,15,55,470,'https://picsum.photos/seed/yogamat/600/600'),
(6,'Sepatu Lari Ringan Breathable','Sepatu lari dengan upper mesh yang bernapas dan sol EVA empuk. Bobot hanya 230 gram per sepatu.',429000,0,36,224,'https://picsum.photos/seed/runningshoe/600/600'),
(7,'Kopi Arabika Gayo 500g (Biji/Bubuk)','Kopi arabika single origin dari dataran tinggi Gayo, Aceh. Roasting medium, catatan rasa cokelat dan buah. Dipanggang setiap minggu.',125000,10,90,980,'https://picsum.photos/seed/coffee/600/600'),
(8,'Novel Bestseller Edisi Bertanda Tangan','Edisi terbatas dengan tanda tangan penulis dan pembatas buku eksklusif. Kertas bookpaper, 420 halaman.',98000,0,12,150,'https://picsum.photos/seed/novel/600/600');

INSERT INTO promos (title,code,description,type,value,min_purchase,max_discount,quota,used,color,start_date,end_date) VALUES
('Diskon Pengguna Baru','BARU50','Potongan 50% maks. Rp50.000 untuk pesanan pertamamu','percent',50,100000,50000,500,12,'teal',CURDATE() - INTERVAL 10 DAY, CURDATE() + INTERVAL 60 DAY),
('Gratis Ongkir','ONGKIRFREE','Potongan Rp20.000 min. belanja Rp150.000','nominal',20000,150000,0,1000,87,'peach',CURDATE() - INTERVAL 5 DAY, CURDATE() + INTERVAL 30 DAY),
('Payday Sale','PAYDAY12','Diskon 12% maks. Rp100.000 khusus tanggal gajian','percent',12,250000,100000,300,40,'lilac',CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 20 DAY);

-- Pesanan contoh supaya dashboard & laporan langsung berisi data
INSERT INTO orders (invoice,user_id,recipient_name,recipient_phone,shipping_address,courier,tracking_number,payment_method,subtotal,discount,shipping_cost,total,status,paid_at,created_at) VALUES
('INV/DEMO/0001',2,'Budi Santoso','081234567890','Jl. Melati No. 12, Jakarta Selatan 12810','jne','JNE0011223344','bca_va',388000,0,15000,403000,'delivered',NOW() - INTERVAL 12 DAY,NOW() - INTERVAL 12 DAY),
('INV/DEMO/0002',3,'Sari Wulandari','085712345678','Perum Griya Asri Blok C2 No. 7, Bandung 40286','sicepat','SCP998877665','gopay',647000,50000,10000,607000,'delivered',NOW() - INTERVAL 9 DAY,NOW() - INTERVAL 9 DAY),
('INV/DEMO/0003',2,'Budi Santoso','081234567890','Jl. Melati No. 12, Jakarta Selatan 12810','jnt','JNT556677889','qris',519000,0,12000,531000,'delivered',NOW() - INTERVAL 6 DAY,NOW() - INTERVAL 6 DAY),
('INV/DEMO/0004',3,'Sari Wulandari','085712345678','Perum Griya Asri Blok C2 No. 7, Bandung 40286','jne','JNE7788990011','ovo',245600,0,15000,260600,'shipped',NOW() - INTERVAL 3 DAY,NOW() - INTERVAL 3 DAY),
('INV/DEMO/0005',2,'Budi Santoso','081234567890','Jl. Melati No. 12, Jakarta Selatan 12810','instant',NULL,'mandiri_va',647280,20000,25000,652280,'paid',NOW() - INTERVAL 1 DAY,NOW() - INTERVAL 1 DAY);

INSERT INTO order_items (order_id,product_id,product_name,product_image,price,qty) VALUES
(1,9,'Serum Niacinamide 10% + Zinc 30ml','https://picsum.photos/seed/serum/600/600',71200,2),
(1,2,'Powerbank 20000mAh Fast Charging 22.5W','https://picsum.photos/seed/powerbank/600/600',245650,1),
(2,7,'Dress Midi Linen Motif Bunga','https://picsum.photos/seed/dress/600/600',159250,2),
(2,5,'Kemeja Oxford Lengan Panjang Slim Fit','https://picsum.photos/seed/shirt/600/600',141750,2),
(3,3,'Smartwatch Fit 3 AMOLED 1.8"','https://picsum.photos/seed/smartwatch/600/600',519200,1),
(4,7,'Dress Midi Linen Motif Bunga','https://picsum.photos/seed/dress/600/600',159250,1),
(4,10,'Sunscreen Gel SPF 50 PA++++','https://picsum.photos/seed/sunscreen/600/600',69000,1),
(5,11,'Air Fryer Digital 5 Liter','https://picsum.photos/seed/airfryer/600/600',647280,1);

INSERT INTO order_tracking (order_id,status,note,created_at) VALUES
(1,'pending','Pesanan dibuat',NOW() - INTERVAL 12 DAY),(1,'paid','Pembayaran terverifikasi',NOW() - INTERVAL 12 DAY),
(1,'shipped','Paket diserahkan ke JNE',NOW() - INTERVAL 11 DAY),(1,'delivered','Paket diterima oleh Budi',NOW() - INTERVAL 9 DAY),
(2,'pending','Pesanan dibuat',NOW() - INTERVAL 9 DAY),(2,'delivered','Paket diterima',NOW() - INTERVAL 7 DAY),
(3,'pending','Pesanan dibuat',NOW() - INTERVAL 6 DAY),(3,'delivered','Paket diterima',NOW() - INTERVAL 4 DAY),
(4,'pending','Pesanan dibuat',NOW() - INTERVAL 3 DAY),(4,'paid','Pembayaran terverifikasi',NOW() - INTERVAL 3 DAY),
(4,'shipped','Paket diserahkan ke JNE, sedang menuju kota tujuan',NOW() - INTERVAL 2 DAY),
(5,'pending','Pesanan dibuat',NOW() - INTERVAL 1 DAY),(5,'paid','Pembayaran terverifikasi',NOW() - INTERVAL 1 DAY);

INSERT INTO reviews (product_id,user_id,order_id,rating,comment,created_at) VALUES
(9,2,1,5,'Teksturnya ringan, cepat meresap. Noda bekas jerawat mulai pudar setelah 2 minggu.',NOW() - INTERVAL 8 DAY),
(2,2,1,4,'Ngecas cepat, cuma agak berat dibawa. Overall worth it.',NOW() - INTERVAL 8 DAY),
(7,3,2,5,'Bahannya adem banget, jahitan rapi. Sesuai foto!',NOW() - INTERVAL 6 DAY),
(5,3,2,4,'Kemejanya bagus, ukuran pas. Pengiriman cepat.',NOW() - INTERVAL 6 DAY),
(3,2,3,5,'Baterai awet, notifikasi lancar. Mantap untuk harga segini.',NOW() - INTERVAL 3 DAY);

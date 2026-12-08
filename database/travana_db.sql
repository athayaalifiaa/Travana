-- =====================================================
-- TRAVANA - travana_db (MySQL / MariaDB XAMPP)
-- Cara pakai: nyalakan Apache + MySQL di XAMPP, buka
-- http://localhost/phpmyadmin > tab Import > pilih file ini > Go
--
-- Akun demo:
--   admin@demo.test / Admin#2026
--   staff@demo.test / Staff#2026
--   user@demo.test  / User#2026
-- =====================================================

CREATE DATABASE IF NOT EXISTS travana_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE travana_db;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  phone VARCHAR(20),
  password VARCHAR(255) NOT NULL,
  role ENUM('user','staff','admin') NOT NULL DEFAULT 'user',
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE destinations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  location VARCHAR(200) NOT NULL,
  description TEXT,
  facilities TEXT,
  address TEXT,
  image VARCHAR(255),
  status ENUM('active','inactive') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB;

CREATE TABLE room_types (
  id INT AUTO_INCREMENT PRIMARY KEY,
  destination_id INT NOT NULL,
  name VARCHAR(100) NOT NULL,
  description TEXT,
  capacity INT NOT NULL,
  price_per_night DECIMAL(12,2) NOT NULL,
  image VARCHAR(255),
  FOREIGN KEY (destination_id) REFERENCES destinations(id)
) ENGINE=InnoDB;

CREATE TABLE rooms (
  id INT AUTO_INCREMENT PRIMARY KEY,
  room_type_id INT NOT NULL,
  room_number VARCHAR(20) NOT NULL,
  `condition` ENUM('good','damaged') NOT NULL DEFAULT 'good',
  status ENUM('available','maintenance','inactive') NOT NULL DEFAULT 'available',
  UNIQUE (room_type_id, room_number),
  FOREIGN KEY (room_type_id) REFERENCES room_types(id)
) ENGINE=InnoDB;

CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  description TEXT
) ENGINE=InnoDB;

CREATE TABLE equipment (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT NOT NULL,
  name VARCHAR(150) NOT NULL,
  description TEXT,
  price_per_day DECIMAL(12,2) NOT NULL,
  total_stock INT NOT NULL DEFAULT 0,
  `condition` ENUM('good','damaged','lost') NOT NULL DEFAULT 'good',
  image VARCHAR(255),
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  FOREIGN KEY (category_id) REFERENCES categories(id)
) ENGINE=InnoDB;

CREATE TABLE articles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  slug VARCHAR(200) NOT NULL UNIQUE,
  content LONGTEXT NOT NULL,
  image VARCHAR(255),
  author_id INT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (author_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE insurance (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  description TEXT,
  price DECIMAL(12,2) NOT NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB;

CREATE TABLE bookings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  booking_code VARCHAR(30) NOT NULL UNIQUE,
  booking_type ENUM('glamping','equipment') NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  insurance_id INT NULL,
  insurance_fee DECIMAL(12,2) NOT NULL DEFAULT 0,
  total_price DECIMAL(12,2) NOT NULL,
  status ENUM('pending','confirmed','cancelled','completed') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CHECK (end_date > start_date),
  INDEX (start_date, end_date),
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (insurance_id) REFERENCES insurance(id)
) ENGINE=InnoDB;

-- item_id mengacu ke rooms.id atau equipment.id sesuai item_type (divalidasi di PHP)
CREATE TABLE booking_details (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL,
  item_type ENUM('room','equipment') NOT NULL,
  item_id INT NOT NULL,
  quantity INT NOT NULL DEFAULT 1,
  price DECIMAL(12,2) NOT NULL,
  subtotal DECIMAL(12,2) NOT NULL,
  CHECK (quantity > 0),
  INDEX (item_type, item_id),
  FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE cancellations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL UNIQUE,
  user_id INT NOT NULL,
  reason TEXT NOT NULL,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  refund_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  staff_note TEXT,
  processed_by INT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (booking_id) REFERENCES bookings(id),
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (processed_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE handovers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL,
  handover_type ENUM('check_out','return') NOT NULL,
  checklist TEXT,
  item_condition ENUM('good','damaged','lost') NOT NULL DEFAULT 'good',
  notes TEXT,
  staff_id INT NULL,
  handover_date DATETIME NULL,
  FOREIGN KEY (booking_id) REFERENCES bookings(id),
  FOREIGN KEY (staff_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE staff_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  staff_id INT NOT NULL,
  action VARCHAR(100) NOT NULL,
  description TEXT,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (staff_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  payment_type ENUM('payment','deposit','refund') NOT NULL DEFAULT 'payment',
  method VARCHAR(50) NOT NULL DEFAULT 'simulasi',
  status ENUM('pending','paid','refunded') NOT NULL DEFAULT 'pending',
  paid_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (booking_id) REFERENCES bookings(id)
) ENGINE=InnoDB;

-- ===================== DATA AWAL =====================
INSERT INTO users (id,name,email,phone,password,role) VALUES
(1,'Admin Travana','admin@demo.test','081200000001','$2y$10$tn/CGnMCLJLPTzAcAwlxsegNdH3PsRFp.o4KLIxuulEyoqtmP5pkS','admin'),
(2,'Staff Travana','staff@demo.test','081200000002','$2y$10$/RfFDypejnL5rBg1j7hXoODB/kNoWxgliB8lGskxVSzhcBEfgBdAC','staff'),
(3,'User Demo','user@demo.test','081200000003','$2y$10$5NI77wdHWmxunuKK.SDr4eJxELMWm9PSAy2bT/XzzF7hrW0.qJbU6','user');

INSERT INTO destinations (id,name,location,description,facilities,address,image) VALUES
(1,'Pinus Hills Glamping','Lembang, Bandung','Glamping di tengah hutan pinus.','Api unggun, sarapan, toilet pribadi, parkir','Jl. Contoh Pinus No. 1, Lembang','pinus.jpg'),
(2,'Lake View Camp','Ciwidey, Bandung','Glamping dengan pemandangan danau.','Sarapan, BBQ, WiFi, parkir','Jl. Contoh Danau No. 2, Ciwidey','lake.jpg'),
(3,'Bromo Sunrise Camp','Probolinggo, Jawa Timur','Glamping dekat kawasan Bromo.','Air panas, sarapan, parkir','Jl. Contoh Bromo No. 3, Probolinggo','bromo.jpg');

INSERT INTO room_types (id,destination_id,name,description,capacity,price_per_night,image) VALUES
(1,1,'Deluxe Tent','Tenda untuk dua orang.',2,400000,'deluxe.jpg'),
(2,1,'Family Tent','Tenda untuk keluarga.',4,700000,'family.jpg'),
(3,2,'Lake Dome','Dome menghadap danau.',2,550000,'dome.jpg'),
(4,3,'Sunrise Cabin','Kabin menghadap timur.',3,600000,'cabin.jpg');

INSERT INTO rooms (id,room_type_id,room_number) VALUES
(1,1,'D-01'),(2,1,'D-02'),(3,2,'F-01'),(4,3,'L-01'),(5,3,'L-02'),(6,4,'S-01');

INSERT INTO categories (id,name) VALUES
(1,'Tenda'),(2,'Sleeping Bag'),(3,'Matras'),(4,'Kompor Portable'),(5,'Lampu Camping'),(6,'Carrier'),(7,'Peralatan Memasak');

INSERT INTO equipment (id,category_id,name,description,price_per_day,total_stock,image) VALUES
(1,1,'Tenda Dome 4 Orang','Tenda tahan hujan.',75000,10,'tenda.jpg'),
(2,2,'Sleeping Bag Polar','Hangat dan ringan.',20000,25,'sleepingbag.jpg'),
(3,3,'Matras Camping','Matras lipat.',10000,30,'matras.jpg'),
(4,4,'Kompor Portable','Kompor gas lipat.',25000,12,'kompor.jpg'),
(5,5,'Lampu Tenda LED','Lampu isi ulang.',15000,20,'lampu.jpg'),
(6,6,'Carrier 60L','Tas gunung 60 liter.',40000,8,'carrier.jpg'),
(7,7,'Cooking Set','Panci dan wajan camping.',30000,10,'cookingset.jpg');

INSERT INTO articles (title,slug,content,image,author_id) VALUES
('Tips Glamping untuk Pemula','tips-glamping-untuk-pemula','Bawa jaket hangat, cek cuaca, dan datang sebelum sore.','artikel1.jpg',2),
('Perlengkapan Camping Wajib','perlengkapan-camping-wajib','Tenda, sleeping bag, matras, lampu, dan obat pribadi.','artikel2.jpg',2),
('Cara Merawat Tenda','cara-merawat-tenda','Keringkan tenda sebelum disimpan agar tidak berjamur.','artikel3.jpg',1);

INSERT INTO insurance (id,name,description,price) VALUES
(1,'Asuransi Pembatalan','Refund penuh jika batal lebih dari 3 hari sebelumnya, 50% jika 3 hari atau kurang.',50000);

INSERT INTO bookings (id,user_id,booking_code,booking_type,start_date,end_date,insurance_id,insurance_fee,total_price,status) VALUES
(1,3,'TRV-20261201-0001','glamping','2026-12-20','2026-12-22',1,50000,850000,'confirmed'),
(2,3,'TRV-20261202-0002','equipment','2026-12-24','2026-12-26',NULL,0,150000,'pending');

INSERT INTO booking_details (booking_id,item_type,item_id,quantity,price,subtotal) VALUES
(1,'room',1,1,400000,800000),
(2,'equipment',1,1,75000,150000);

INSERT INTO payments (booking_id,amount,status,paid_at) VALUES
(1,850000,'paid','2026-12-01 10:00:00'),
(2,150000,'pending',NULL);

INSERT INTO handovers (booking_id,handover_type,checklist,staff_id) VALUES
(1,'check_out','Kunci tenda, kasur, selimut, lampu',2);

INSERT INTO staff_logs (staff_id,action,description) VALUES
(2,'confirm_booking','Mengonfirmasi booking TRV-20261201-0001');

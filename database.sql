CREATE DATABASE IF NOT EXISTS paddleplay CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE paddleplay;
CREATE TABLE IF NOT EXISTS users (
 user_id INT AUTO_INCREMENT PRIMARY KEY,
 full_name VARCHAR(100) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE,
 password VARCHAR(255) NOT NULL,
 role ENUM('player','admin') NOT NULL DEFAULT 'player',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS courts (
 court_id INT AUTO_INCREMENT PRIMARY KEY,
 court_name VARCHAR(100) NOT NULL,
 description VARCHAR(255),
 status ENUM('available','maintenance') NOT NULL DEFAULT 'available',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS reservations (
 reservation_id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 court_id INT NOT NULL,
 reservation_date DATE NOT NULL,
 start_time TIME NOT NULL,
 end_time TIME NOT NULL,
 status ENUM('confirmed','cancelled') NOT NULL DEFAULT 'confirmed',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_res_user FOREIGN KEY(user_id) REFERENCES users(user_id) ON DELETE CASCADE,
 CONSTRAINT fk_res_court FOREIGN KEY(court_id) REFERENCES courts(court_id) ON DELETE RESTRICT,
 INDEX idx_court_schedule(court_id,reservation_date,status)
) ENGINE=InnoDB;
INSERT INTO courts(court_name,description) VALUES
('Court 01','Open-air court · Great for casual matches'),
('Court 02','Covered court · Play rain or shine'),
('Court 03','Competition court · Match-ready surface');
-- After registering your account, promote it to admin in phpMyAdmin:
-- UPDATE users SET role='admin' WHERE email='your-email@example.com';

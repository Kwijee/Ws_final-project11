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
 user_id INT NULL,
 guest_name VARCHAR(100) NULL,
 guest_email VARCHAR(190) NULL,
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
ALTER TABLE reservations MODIFY user_id INT NULL,
 ADD COLUMN IF NOT EXISTS guest_name VARCHAR(100) NULL,
 ADD COLUMN IF NOT EXISTS guest_email VARCHAR(190) NULL;
ALTER TABLE courts MODIFY status ENUM('available','occupied','maintenance') NOT NULL DEFAULT 'available';
CREATE TABLE IF NOT EXISTS bookings (
 booking_id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NULL,
 guest_name VARCHAR(100) NULL,
 guest_email VARCHAR(190) NULL,
 court_id INT NOT NULL,
 reservation_date DATE NOT NULL,
 start_time TIME NOT NULL,
 end_time TIME NOT NULL,
 booking_price DECIMAL(8,2) NOT NULL DEFAULT 18.00,
 status ENUM('pending_payment','confirmed','cancelled') NOT NULL DEFAULT 'pending_payment',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_booking_user FOREIGN KEY(user_id) REFERENCES users(user_id) ON DELETE SET NULL,
 CONSTRAINT fk_booking_court FOREIGN KEY(court_id) REFERENCES courts(court_id) ON DELETE RESTRICT,
 INDEX idx_booking_schedule(court_id,reservation_date,status,start_time,end_time)
) ENGINE=InnoDB;
ALTER TABLE bookings MODIFY status ENUM('pending_payment','confirmed','cancelled') NOT NULL DEFAULT 'pending_payment',
 ADD COLUMN IF NOT EXISTS booking_price DECIMAL(8,2) NOT NULL DEFAULT 18.00;
INSERT IGNORE INTO bookings(booking_id,user_id,guest_name,guest_email,court_id,reservation_date,start_time,end_time,booking_price,status,created_at)
SELECT reservation_id,user_id,guest_name,guest_email,court_id,reservation_date,start_time,end_time,18.00,
 CASE WHEN status='cancelled' THEN 'cancelled' ELSE 'confirmed' END,created_at
FROM reservations;
CREATE TABLE IF NOT EXISTS payments (
 payment_id INT AUTO_INCREMENT PRIMARY KEY,
 booking_id INT NOT NULL UNIQUE,
 amount DECIMAL(8,2) NOT NULL,
 method ENUM('online','cash') NOT NULL,
 status ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
 paid_at TIMESTAMP NULL DEFAULT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_payment_booking FOREIGN KEY(booking_id) REFERENCES bookings(booking_id) ON DELETE CASCADE
) ENGINE=InnoDB;
ALTER TABLE payments MODIFY method ENUM('card','wallet','cash','online') NOT NULL;
UPDATE payments SET method='online' WHERE method IN ('card','wallet');
ALTER TABLE payments MODIFY method ENUM('online','cash') NOT NULL;
CREATE TABLE IF NOT EXISTS payment_status_history (
 history_id INT AUTO_INCREMENT PRIMARY KEY,
 payment_id INT NOT NULL,
 admin_id INT NULL,
 previous_status ENUM('pending','paid','failed','refunded') NOT NULL,
 new_status ENUM('pending','paid','failed','refunded') NOT NULL,
 note VARCHAR(255) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_payment_history_payment FOREIGN KEY(payment_id) REFERENCES payments(payment_id) ON DELETE CASCADE,
 CONSTRAINT fk_payment_history_admin FOREIGN KEY(admin_id) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;
UPDATE courts SET court_name=REPLACE(court_name,'Court 0','Court ') WHERE court_name IN ('Court 01','Court 02','Court 03');
INSERT INTO courts(court_name,description)
SELECT seed.court_name,seed.description FROM (
 SELECT 'Court 1' AS court_name,'Open-air court · Great for casual matches' AS description
 UNION ALL SELECT 'Court 2','Covered court · Play rain or shine'
 UNION ALL SELECT 'Court 3','Competition court · Match-ready surface'
 UNION ALL SELECT 'Court 4','Shaded court · Comfortable all-day play'
 UNION ALL SELECT 'Court 5','Practice court · Perfect your next shot'
) seed WHERE NOT EXISTS (SELECT 1 FROM courts c WHERE c.court_name=seed.court_name);
CREATE TABLE IF NOT EXISTS open_play_sessions (
 session_id INT AUTO_INCREMENT PRIMARY KEY,
 title VARCHAR(120) NOT NULL,
 session_date DATE NOT NULL,
 start_time TIME NOT NULL,
 end_time TIME NOT NULL,
 venue VARCHAR(120) NOT NULL,
 court_id INT NOT NULL,
 price DECIMAL(8,2) NOT NULL DEFAULT 12.00,
 capacity INT NOT NULL DEFAULT 12,
 status ENUM('open','full','cancelled') NOT NULL DEFAULT 'open',
 CONSTRAINT fk_openplay_court FOREIGN KEY(court_id) REFERENCES courts(court_id) ON DELETE RESTRICT
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS open_play_joins (
 join_id INT AUTO_INCREMENT PRIMARY KEY,
 session_id INT NOT NULL,
 user_id INT NULL,
 player_name VARCHAR(100) NOT NULL,
 player_email VARCHAR(190) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_openplay_player(session_id,player_email),
 CONSTRAINT fk_openplay_session FOREIGN KEY(session_id) REFERENCES open_play_sessions(session_id) ON DELETE CASCADE,
 CONSTRAINT fk_openplay_user FOREIGN KEY(user_id) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS tournaments (
 tournament_id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL,
 tournament_date DATE NOT NULL,
 start_time TIME NOT NULL,
 end_time TIME NOT NULL,
 venue VARCHAR(120) NOT NULL,
 description VARCHAR(255) NOT NULL,
 registration_status ENUM('open','full','closed') NOT NULL DEFAULT 'open'
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS tournament_registrations (
 registration_id INT AUTO_INCREMENT PRIMARY KEY,
 tournament_id INT NOT NULL,
 user_id INT NULL,
 player_name VARCHAR(100) NOT NULL,
 player_email VARCHAR(190) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_tournament_player(tournament_id,player_email),
 CONSTRAINT fk_tournament_event FOREIGN KEY(tournament_id) REFERENCES tournaments(tournament_id) ON DELETE CASCADE,
 CONSTRAINT fk_tournament_user FOREIGN KEY(user_id) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;
INSERT INTO open_play_sessions(title,session_date,start_time,end_time,venue,court_id,price,capacity)
SELECT 'All Levels Open Play',CURDATE()+INTERVAL 2 DAY,'18:00','20:00','PaddlePlay Center',court.court_id,12.00,12
FROM (SELECT MIN(court_id) AS court_id FROM courts) court
WHERE court.court_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM open_play_sessions WHERE title='All Levels Open Play');
INSERT INTO tournaments(name,tournament_date,start_time,end_time,venue,description)
SELECT 'PaddlePlay Weekend Rally',CURDATE()+INTERVAL 14 DAY,'09:00','16:00','PaddlePlay Center','A friendly doubles round-robin for players of all levels.'
WHERE NOT EXISTS (SELECT 1 FROM tournaments WHERE name='PaddlePlay Weekend Rally');
-- Provision administrators by setting role='admin' for a securely-created @admin.com account.

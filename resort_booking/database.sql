-- ============================================================
--  DavaoResorts Booking System — Database
--  Import this file in phpMyAdmin or run via MySQL CLI
--  Database: resort_booking
-- ============================================================

CREATE DATABASE IF NOT EXISTS resort_booking
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE resort_booking;

-- ─── USERS ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  full_name   VARCHAR(120)  NOT NULL,
  email       VARCHAR(180)  NOT NULL UNIQUE,
  password    VARCHAR(255)  NOT NULL,
  role        ENUM('admin','guest','owner') NOT NULL DEFAULT 'guest',
  phone       VARCHAR(20)   DEFAULT NULL,
  created_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ─── RESORTS ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS resorts (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(150)  NOT NULL,
  location      VARCHAR(200)  NOT NULL,
  category      VARCHAR(80)   NOT NULL,
  description   TEXT          NOT NULL,
  emoji         VARCHAR(10)   NOT NULL DEFAULT '🏖️',
  color         VARCHAR(10)   NOT NULL DEFAULT '#006d77',
  rating        DECIMAL(2,1)  NOT NULL DEFAULT 4.5,
  is_active     TINYINT(1)    NOT NULL DEFAULT 1,
  is_popular    TINYINT(1)    NOT NULL DEFAULT 0,
  created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ─── ROOMS ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS rooms (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  resort_id     INT           NOT NULL,
  room_type     VARCHAR(120)  NOT NULL,
  price_per_night DECIMAL(10,2) NOT NULL,
  capacity      INT           NOT NULL DEFAULT 2,
  is_available  TINYINT(1)    NOT NULL DEFAULT 1,
  FOREIGN KEY (resort_id) REFERENCES resorts(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ─── AMENITIES ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS amenities (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  resort_id  INT          NOT NULL,
  name       VARCHAR(80)  NOT NULL,
  FOREIGN KEY (resort_id) REFERENCES resorts(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ─── BOOKINGS ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS bookings (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  booking_ref    VARCHAR(20)   NOT NULL UNIQUE,
  user_id        INT           NOT NULL,
  resort_id      INT           NOT NULL,
  room_id        INT           NOT NULL,
  check_in       DATE          NOT NULL,
  check_out      DATE          NOT NULL,
  guests         INT           NOT NULL DEFAULT 1,
  subtotal       DECIMAL(10,2) NOT NULL,
  tax_amount     DECIMAL(10,2) NOT NULL,
  total_amount   DECIMAL(10,2) NOT NULL,
  payment_method ENUM('gcash','maya','card','cash') NOT NULL DEFAULT 'gcash',
  special_req    TEXT          DEFAULT NULL,
  status         ENUM('Pending','Confirmed','Checked-in','Cancelled','Declined') NOT NULL DEFAULT 'Pending',
  payment_proof  VARCHAR(255)  DEFAULT NULL,
  payment_status ENUM('Unpaid','Uploaded','Verified','Rejected') NOT NULL DEFAULT 'Unpaid',
  owner_notes    TEXT          DEFAULT NULL,
  created_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE,
  FOREIGN KEY (resort_id) REFERENCES resorts(id) ON DELETE CASCADE,
  FOREIGN KEY (room_id)   REFERENCES rooms(id)   ON DELETE CASCADE
) ENGINE=InnoDB;

-- ─── NOTIFICATIONS ────────────────────────────────────────
CREATE TABLE IF NOT EXISTS notifications (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  user_id    INT          NOT NULL,
  message    TEXT         NOT NULL,
  is_read    TINYINT(1)   NOT NULL DEFAULT 0,
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ─── RESORT OWNER MAPPING ─────────────────────────────────
CREATE TABLE IF NOT EXISTS resort_owners (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  user_id    INT NOT NULL,
  resort_id  INT NOT NULL,
  UNIQUE KEY uq_owner_resort (user_id, resort_id),
  FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE,
  FOREIGN KEY (resort_id) REFERENCES resorts(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
--  SEED DATA
-- ============================================================

-- Admin account  (password: password)
-- Guest account  (password: password)
-- Owner account  (password: password)
INSERT INTO users (full_name, email, password, role, phone) VALUES
('Admin User',    'admin@davaoresorts.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '+63 82 123 4567'),
('Maria Santos',  'guest@email.com',       '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'guest', '09171234567'),
('Juan dela Cruz','juan@email.com',        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'guest', '09189876543'),
('Resort Owner',  'owner@davaoresorts.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'owner', '+63 82 987 6543');

-- NOTE: The hashed passwords above are Laravel's default bcrypt hash for "password".
-- We use PHP password_hash() at runtime, so seed passwords are set via UPDATE below.
-- Run this block once to set proper passwords:
-- UPDATE users SET password = '$2y$10$...' WHERE email = ...
-- OR simply register via the web form.

-- Resorts (Davao City only)
INSERT INTO resorts (name, location, category, description, emoji, color, rating, is_popular, image) VALUES
('Eden Nature Park & Resort', 'Toril, Davao City',      'Nature Resort', 'Perched 3,000 feet above sea level, Eden offers cool mountain air, sweeping city views, and adventure activities in a lush forest canopy.', '🌿', '#3d7a47', 4.7, 1, 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&q=80'),
('Waterfront Insular Hotel',  'Lanang, Davao City',    'Hotel Resort',  'Set on 11 hectares of tropical gardens along Davao Gulf, Waterfront Insular is Davao''s premier hotel resort with world-class amenities.', '🏨', '#4a3728', 4.8, 1, 'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=800&q=80'),
('Azuela Cove Resort',        'Panacan, Davao City',   'Cove Resort',   'A serene cove retreat offering modern accommodations with stunning views of the Davao Gulf, perfect for leisure and corporate events.', '🌊', '#1a5276', 4.6, 1, 'https://images.unsplash.com/photo-1571003123894-1f0594d2b5d9?w=800&q=80');

-- Rooms
INSERT INTO rooms (resort_id, room_type, price_per_night, capacity) VALUES
(1,'Treehouse Cabin',      4800.00, 2),
(1,'Mountain Villa',       7500.00, 4),
(1,'Glamping Tent',        3200.00, 2),
(2,'Deluxe Room',          7200.00, 2),
(2,'Club Room',           10500.00, 2),
(2,'Junior Suite',        18000.00, 4),
(3,'Standard Room',        4200.00, 2),
(3,'Deluxe Room',          6500.00, 2),
(3,'Suite',               11000.00, 4);

-- Amenities
INSERT INTO amenities (resort_id, name) VALUES
(1,'Nature Trails'),(1,'Zip Line'),(1,'Pool'),(1,'Restaurant'),(1,'Bird Watching'),(1,'Camping'),
(2,'Lagoon Pool'),(2,'Spa'),(2,'3 Restaurants'),(2,'Tennis'),(2,'Gym'),(2,'Business Center'),
(3,'Pool'),(3,'Restaurant'),(3,'Function Hall'),(3,'Bar'),(3,'Parking'),(3,'WiFi');

-- Sample bookings (user_id 2 = Maria, user_id 3 = Juan)
INSERT INTO bookings (booking_ref, user_id, resort_id, room_id, check_in, check_out, guests, subtotal, tax_amount, total_amount, payment_method, special_req, status, payment_status) VALUES
('BK-10001', 2, 1,  2, '2026-03-20','2026-03-23', 2, 22500.00,  2700.00, 25200.00, 'gcash', '',                 'Confirmed', 'Verified'),
('BK-10002', 3, 2,  5, '2026-03-25','2026-03-27', 4, 21000.00,  2520.00, 23520.00, 'maya',  'Extra towels',     'Pending',   'Unpaid'),
('BK-10003', 2, 3,  8, '2026-04-01','2026-04-03', 2, 19500.00,  2340.00, 21840.00, 'card',  '',                 'Confirmed', 'Verified'),
('BK-10004', 3, 1,  3, '2026-04-05','2026-04-07', 3, 14400.00,  1728.00, 16128.00, 'gcash', '',                 'Cancelled', 'Rejected'),
('BK-10005', 2, 2,  6, '2026-04-15','2026-04-17', 2, 31500.00,  3780.00, 35280.00, 'maya',  'Anniversary trip', 'Pending',   'Uploaded');

-- Resort owner mapping (user_id 4 = Resort Owner, owns resorts 1 and 2)
INSERT INTO resort_owners (user_id, resort_id) VALUES (4, 1), (4, 2), (4, 3);

-- ============================================================
--  MIGRATION: Run these if upgrading an existing database
-- ============================================================
-- ALTER TABLE users MODIFY COLUMN role ENUM('admin','guest','owner') NOT NULL DEFAULT 'guest';
-- ALTER TABLE bookings ADD COLUMN payment_proof VARCHAR(255) DEFAULT NULL AFTER status;
-- ALTER TABLE bookings ADD COLUMN payment_status ENUM('Unpaid','Uploaded','Verified','Rejected') NOT NULL DEFAULT 'Unpaid' AFTER payment_proof;
-- ALTER TABLE bookings ADD COLUMN owner_notes TEXT DEFAULT NULL AFTER payment_status;
-- ALTER TABLE bookings MODIFY COLUMN status ENUM('Pending','Confirmed','Checked-in','Cancelled','Declined') NOT NULL DEFAULT 'Pending';
-- CREATE TABLE IF NOT EXISTS notifications (...) -- see above
-- CREATE TABLE IF NOT EXISTS resort_owners (...) -- see above
-- ALTER TABLE resorts ADD COLUMN is_popular TINYINT(1) NOT NULL DEFAULT 0;

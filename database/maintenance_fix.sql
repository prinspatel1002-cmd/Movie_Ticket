-- Maintenance Fix and Seed for BookWithMe
-- Run this in phpMyAdmin on the bookwithme_db database

-- 1) Ensure core tables exist
CREATE TABLE IF NOT EXISTS theaters (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(200) NOT NULL,
  city VARCHAR(100) NOT NULL,
  address VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS screens (
  id INT AUTO_INCREMENT PRIMARY KEY,
  theater_id INT NOT NULL,
  name VARCHAR(100) NOT NULL,
  seat_rows INT NOT NULL DEFAULT 10,
  seat_cols INT NOT NULL DEFAULT 12,
  FOREIGN KEY (theater_id) REFERENCES theaters(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS shows (
  id INT AUTO_INCREMENT PRIMARY KEY,
  type ENUM('movie','event') NOT NULL,
  ref_id INT NOT NULL,
  theater_id INT NOT NULL,
  screen_id INT NULL,
  show_datetime DATETIME NOT NULL,
  price DECIMAL(8,2) NOT NULL,
  INDEX (type, ref_id, show_datetime)
);

CREATE TABLE IF NOT EXISTS booking_seats (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL,
  seat_label VARCHAR(10) NOT NULL,
  UNIQUE KEY booking_seat_unique (booking_id, seat_label)
);

CREATE TABLE IF NOT EXISTS show_sold_seats (
  id INT AUTO_INCREMENT PRIMARY KEY,
  show_id INT NOT NULL,
  seat_label VARCHAR(10) NOT NULL,
  UNIQUE KEY show_seat_unique (show_id, seat_label)
);

-- Add missing columns in legacy DBs
ALTER TABLE movies ADD COLUMN IF NOT EXISTS duration INT;
ALTER TABLE movies ADD COLUMN IF NOT EXISTS rating DECIMAL(2,1);
ALTER TABLE movies ADD COLUMN IF NOT EXISTS price DECIMAL(8,2) DEFAULT 0;
ALTER TABLE movies ADD COLUMN IF NOT EXISTS description TEXT;

ALTER TABLE events ADD COLUMN IF NOT EXISTS venue VARCHAR(200);
ALTER TABLE events ADD COLUMN IF NOT EXISTS event_date DATE;
ALTER TABLE events ADD COLUMN IF NOT EXISTS event_time TIME;
ALTER TABLE events ADD COLUMN IF NOT EXISTS price DECIMAL(8,2) DEFAULT 0;
ALTER TABLE events ADD COLUMN IF NOT EXISTS description TEXT;
ALTER TABLE events ADD COLUMN IF NOT EXISTS max_capacity INT;

-- normalize screens legacy columns
-- MariaDB-safe normalization (no IF/THEN blocks)
ALTER TABLE screens ADD COLUMN IF NOT EXISTS seat_rows INT;
ALTER TABLE screens ADD COLUMN IF NOT EXISTS seat_cols INT;
UPDATE screens SET seat_rows = COALESCE(seat_rows, `rows`) WHERE seat_rows IS NULL;
UPDATE screens SET seat_cols = COALESCE(seat_cols, `cols`) WHERE seat_cols IS NULL;
ALTER TABLE screens DROP COLUMN IF EXISTS `rows`;
ALTER TABLE screens DROP COLUMN IF EXISTS `cols`;

-- 2) Seed a default theater if none exists
INSERT INTO theaters (name, city, address)
SELECT 'Default Theater','YourCity','Main Road' WHERE NOT EXISTS (SELECT 1 FROM theaters);

-- 3) Create one future show for each movie without any future show
INSERT INTO shows (type, ref_id, theater_id, screen_id, show_datetime, price)
SELECT 'movie', m.id,
       (SELECT id FROM theaters ORDER BY id LIMIT 1) AS theater_id,
       NULL,
       DATE_ADD(NOW(), INTERVAL 1 DAY) AS show_datetime,
       CASE WHEN IFNULL(m.price,0) <= 0 THEN 200.00 ELSE m.price END AS price
FROM movies m
WHERE NOT EXISTS (
  SELECT 1 FROM shows s WHERE s.type='movie' AND s.ref_id=m.id AND s.show_datetime >= NOW()
);

-- 4) Create one future show for each event without any future show
INSERT INTO shows (type, ref_id, theater_id, screen_id, show_datetime, price)
SELECT 'event', e.id,
       (SELECT id FROM theaters ORDER BY id LIMIT 1) AS theater_id,
       NULL,
       DATE_ADD(NOW(), INTERVAL 2 DAY) AS show_datetime,
       CASE WHEN IFNULL(e.price,0) <= 0 THEN 200.00 ELSE e.price END AS price
FROM events e
WHERE NOT EXISTS (
  SELECT 1 FROM shows s WHERE s.type='event' AND s.ref_id=e.id AND s.show_datetime >= NOW()
);

-- Done. Refresh your booking page.


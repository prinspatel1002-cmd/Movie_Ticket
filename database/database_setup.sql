-- BookWithMe Database Setup
-- Run this in phpMyAdmin or MySQL command line

CREATE DATABASE IF NOT EXISTS bookwithme_db;
USE bookwithme_db;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(15),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Movies table
CREATE TABLE IF NOT EXISTS movies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    genre VARCHAR(100),
    release_date DATE,
    duration INT, -- in minutes
    rating DECIMAL(2,1),
    poster VARCHAR(255),
    description TEXT,
    price DECIMAL(8,2) DEFAULT 0,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Events table
CREATE TABLE IF NOT EXISTS events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    category VARCHAR(100),
    venue VARCHAR(200),
    event_date DATE,
    event_time TIME,
    price DECIMAL(8,2) DEFAULT 0,
    poster VARCHAR(255),
    description TEXT,
    max_capacity INT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Bookings table
CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    user_name VARCHAR(100) NOT NULL,
    user_email VARCHAR(100) NOT NULL,
    user_phone VARCHAR(15),
    movie_id INT NULL,
    event_id INT NULL,
    show_id INT NULL,
    tickets INT NOT NULL,
    total_amount DECIMAL(10,2),
    booking_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'confirmed', 'cancelled') DEFAULT 'pending',
    payment_status ENUM('pending', 'paid', 'failed') DEFAULT 'pending',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE CASCADE,
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
    FOREIGN KEY (show_id) REFERENCES shows(id) ON DELETE SET NULL
);

-- Admin table
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Theaters table
CREATE TABLE IF NOT EXISTS theaters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    city VARCHAR(100) NOT NULL,
    address VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Screens within theaters (for movies)
CREATE TABLE IF NOT EXISTS screens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    theater_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    rows INT NOT NULL DEFAULT 10,
    cols INT NOT NULL DEFAULT 12,
    FOREIGN KEY (theater_id) REFERENCES theaters(id) ON DELETE CASCADE
);

-- Shows for movies or events
CREATE TABLE IF NOT EXISTS shows (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type ENUM('movie','event') NOT NULL,
    ref_id INT NOT NULL, -- movie_id or event_id depending on type
    theater_id INT NOT NULL,
    screen_id INT NULL,
    show_datetime DATETIME NOT NULL,
    price DECIMAL(8,2) NOT NULL,
    FOREIGN KEY (theater_id) REFERENCES theaters(id) ON DELETE CASCADE,
    FOREIGN KEY (screen_id) REFERENCES screens(id) ON DELETE SET NULL
);

-- Seats booked per booking
CREATE TABLE IF NOT EXISTS booking_seats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    seat_label VARCHAR(10) NOT NULL,
    UNIQUE KEY booking_seat_unique (booking_id, seat_label),
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
);

-- Track sold seats per show (fast lookup)
CREATE TABLE IF NOT EXISTS show_sold_seats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    show_id INT NOT NULL,
    seat_label VARCHAR(10) NOT NULL,
    UNIQUE KEY show_seat_unique (show_id, seat_label),
    FOREIGN KEY (show_id) REFERENCES shows(id) ON DELETE CASCADE
);

-- Contact messages table
CREATE TABLE IF NOT EXISTS contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('new', 'read', 'replied') DEFAULT 'new'
);

-- Insert sample data
INSERT INTO movies (title, genre, release_date, duration, rating, poster, description, price) VALUES
('Avengers Endgame', 'Action, Sci-Fi', '2019-04-26', 181, 8.4, 'FILM-1.jpg', 'After the devastating events of Avengers: Infinity War, the universe is in ruins.', 250.00),
('Jawan', 'Action, Drama', '2023-09-07', 169, 7.8, 'FILM-2.jpg', 'A high-octane action thriller that outlines the emotional journey of a man.', 200.00),
('Inception', 'Sci-Fi, Thriller', '2010-07-16', 148, 8.8, 'https://m.media-amazon.com/images/I/71c05lTE03L._AC_SY679_.jpg', 'A thief who steals corporate secrets through dream-sharing technology.', 300.00);

INSERT INTO events (title, category, venue, event_date, event_time, price, poster, description, max_capacity) VALUES
('Live Concert', 'Music', 'Ahmedabad Stadium', '2024-12-25', '19:00:00', 500.00, 'event-1.jpg', 'Amazing live music concert with top artists.', 1000),
('Stand-Up Comedy', 'Comedy', 'Comedy Club', '2024-12-30', '20:00:00', 300.00, 'event-2.jpg', 'Laugh your heart out with hilarious comedy show.', 200),
('Navaratri Festival', 'Cultural', 'City Ground', '2024-09-22', '18:00:00', 100.00, 'event-3.jpg', 'Traditional Navaratri celebration with Garba and Dandiya.', 500);

INSERT INTO admins (username, email, password) VALUES
('admin', 'admin@bookwithme.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'); -- password: password

-- Sample theaters, screens and shows
INSERT INTO theaters (name, city, address) VALUES
('PVR Cinemas Alpha', 'Ahmedabad', 'Alpha Mall, Vastrapur'),
('INOX City Center', 'Ahmedabad', 'City Center, CG Road');

INSERT INTO screens (theater_id, name, rows, cols) VALUES
(1, 'Screen 1', 10, 12),
(1, 'Screen 2', 12, 14),
(2, 'Audi 1', 10, 10);

-- Create two sample shows for a movie and one for an event
INSERT INTO shows (type, ref_id, theater_id, screen_id, show_datetime, price) VALUES
('movie', 1, 1, 1, DATE_ADD(NOW(), INTERVAL 1 DAY), 250.00),
('movie', 2, 2, 3, DATE_ADD(NOW(), INTERVAL 2 DAY), 220.00),
('event', 1, 2, NULL, '2024-12-25 19:00:00', 500.00);

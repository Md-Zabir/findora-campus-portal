CREATE DATABASE IF NOT EXISTS lost_found_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE lost_found_db;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(30) NULL,
    role ENUM('student', 'admin') NOT NULL DEFAULT 'student',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(80) NOT NULL UNIQUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    item_type ENUM('lost', 'found') NOT NULL,
    location VARCHAR(160) NOT NULL,
    item_date DATE NOT NULL,
    image VARCHAR(255) NULL,
    status ENUM('pending', 'approved', 'rejected', 'resolved') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_items_search (status, item_type, category_id),
    INDEX idx_items_user (user_id, created_at),
    CONSTRAINT fk_items_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_items_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS recovery_requests (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    item_id INT UNSIGNED NOT NULL,
    requester_id INT UNSIGNED NOT NULL,
    message TEXT NOT NULL,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_requests_item_status (item_id, status),
    INDEX idx_requests_requester (requester_id, created_at),
    CONSTRAINT fk_requests_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
    CONSTRAINT fk_requests_requester FOREIGN KEY (requester_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    message VARCHAR(255) NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_notifications_user (user_id, is_read, created_at),
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO users (id, name, email, password, phone, role) VALUES
(1, 'Campus Administrator', 'admin@university.edu', '$2y$10$bIqFlk7l/rZ4WlGpY7T1YOzH8Npsaj.2ixCWi9gSgpb5oxoQUJmei', NULL, 'admin'),
(2, 'Alex Student', 'student@university.edu', '$2y$10$0w3fXXIaoTyjIcYfDkeYKOE.i5kYFuT9Qh1rf3/APpGxnls424g/y', '555-0101', 'student'),
(3, 'Jordan Lee', 'jordan@university.edu', '$2y$10$0w3fXXIaoTyjIcYfDkeYKOE.i5kYFuT9Qh1rf3/APpGxnls424g/y', '555-0102', 'student');

INSERT IGNORE INTO categories (id, category_name) VALUES
(1, 'Electronics'),
(2, 'Bags & Backpacks'),
(3, 'Books & Notes'),
(4, 'Keys & ID Cards'),
(5, 'Clothing'),
(6, 'Other');

INSERT IGNORE INTO items (id, user_id, category_id, title, description, item_type, location, item_date, status) VALUES
(1, 2, 1, 'Black wireless earbuds', 'Small black charging case with wireless earbuds inside.', 'lost', 'Main Library, second floor', CURRENT_DATE - INTERVAL 2 DAY, 'approved'),
(2, 3, 2, 'Blue water bottle', 'Reusable blue bottle left near the lecture hall entrance.', 'found', 'Science Building, Room 104', CURRENT_DATE - INTERVAL 1 DAY, 'approved'),
(3, 2, 3, 'Calculus notebook', 'Spiral notebook with a name written inside the front cover.', 'lost', 'Engineering Block', CURRENT_DATE, 'pending');

INSERT IGNORE INTO recovery_requests (id, item_id, requester_id, message, status) VALUES
(1, 2, 2, 'I believe this may be mine. I can describe the stickers on it.', 'pending');

INSERT INTO notifications (user_id, message, is_read)
SELECT 2, 'Welcome! You can report an item or browse approved campus listings.', 0
WHERE NOT EXISTS (SELECT 1 FROM notifications WHERE user_id = 2 AND message = 'Welcome! You can report an item or browse approved campus listings.');

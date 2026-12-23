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

UPDATE items SET image = 'demo-earbuds.svg'
WHERE title = 'Black wireless earbuds' AND image IS NULL
  AND user_id = (SELECT id FROM users WHERE email = 'student@university.edu');
UPDATE items SET image = 'demo-bottle.svg'
WHERE title = 'Blue water bottle' AND image IS NULL
  AND user_id = (SELECT id FROM users WHERE email = 'jordan@university.edu');
UPDATE items SET image = 'demo-notebook.svg'
WHERE title = 'Calculus notebook' AND image IS NULL
  AND user_id = (SELECT id FROM users WHERE email = 'student@university.edu');

INSERT INTO users (name, email, password, phone, role)
SELECT 'Morgan Sample', 'morgan.sample@example.com', '$2y$10$0w3fXXIaoTyjIcYfDkeYKOE.i5kYFuT9Qh1rf3/APpGxnls424g/y', '555-0103', 'student'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'morgan.sample@example.com');
INSERT INTO users (name, email, password, phone, role)
SELECT 'Jamie Sample', 'jamie.sample@example.com', '$2y$10$0w3fXXIaoTyjIcYfDkeYKOE.i5kYFuT9Qh1rf3/APpGxnls424g/y', '555-0104', 'student'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'jamie.sample@example.com');

INSERT INTO items (user_id, category_id, title, description, item_type, location, item_date, image, status)
SELECT u.id, c.id, 'Silver keys with red tag', 'A small set of silver keys on a bright red campus tag.', 'found',
       'Student Union, front desk', CURRENT_DATE - INTERVAL 1 DAY, 'demo-keys.svg', 'approved'
FROM users u JOIN categories c ON c.category_name = 'Keys & ID Cards'
WHERE u.email = 'morgan.sample@example.com'
  AND NOT EXISTS (SELECT 1 FROM items i WHERE i.user_id = u.id AND i.title = 'Silver keys with red tag');

INSERT INTO items (user_id, category_id, title, description, item_type, location, item_date, image, status)
SELECT u.id, c.id, 'Olive canvas backpack', 'An olive canvas backpack with a small stitched patch on the front.', 'lost',
       'West Lecture Hall', CURRENT_DATE - INTERVAL 2 DAY, 'demo-backpack.svg', 'approved'
FROM users u JOIN categories c ON c.category_name = 'Bags & Backpacks'
WHERE u.email = 'morgan.sample@example.com'
  AND NOT EXISTS (SELECT 1 FROM items i WHERE i.user_id = u.id AND i.title = 'Olive canvas backpack');

INSERT INTO items (user_id, category_id, title, description, item_type, location, item_date, image, status)
SELECT u.id, c.id, 'Green study notebook', 'A green notebook with a checkmark design on the cover.', 'found',
       'Arts Building, Room 203', CURRENT_DATE - INTERVAL 1 DAY, 'demo-notebook.svg', 'approved'
FROM users u JOIN categories c ON c.category_name = 'Books & Notes'
WHERE u.email = 'jamie.sample@example.com'
  AND NOT EXISTS (SELECT 1 FROM items i WHERE i.user_id = u.id AND i.title = 'Green study notebook');

INSERT INTO items (user_id, category_id, title, description, item_type, location, item_date, image, status)
SELECT u.id, c.id, 'Wireless earbuds in navy case', 'A pair of wireless earbuds in a dark navy charging case.', 'lost',
       'North Library, quiet study area', CURRENT_DATE - INTERVAL 3 DAY, 'demo-earbuds.svg', 'approved'
FROM users u JOIN categories c ON c.category_name = 'Electronics'
WHERE u.email = 'jamie.sample@example.com'
  AND NOT EXISTS (SELECT 1 FROM items i WHERE i.user_id = u.id AND i.title = 'Wireless earbuds in navy case');

INSERT INTO items (user_id, category_id, title, description, item_type, location, item_date, image, status)
SELECT u.id, c.id, 'Blue reusable bottle', 'A blue reusable bottle with a silver cap, left behind after class.', 'found',
       'Science Building, Room 104', CURRENT_DATE, 'demo-bottle.svg', 'approved'
FROM users u JOIN categories c ON c.category_name = 'Other'
WHERE u.email = 'morgan.sample@example.com'
  AND NOT EXISTS (SELECT 1 FROM items i WHERE i.user_id = u.id AND i.title = 'Blue reusable bottle');

INSERT IGNORE INTO recovery_requests (id, item_id, requester_id, message, status) VALUES
(1, 2, 2, 'I believe this may be mine. I can describe the stickers on it.', 'pending');

INSERT INTO notifications (user_id, message, is_read)
SELECT 2, 'Welcome! You can report an item or browse approved campus listings.', 0
WHERE NOT EXISTS (SELECT 1 FROM notifications WHERE user_id = 2 AND message = 'Welcome! You can report an item or browse approved campus listings.');

INSERT INTO notifications (user_id, message)
SELECT id, 'Welcome to Findora! Browse the sample listings or report a campus item.'
FROM users
WHERE email IN ('morgan.sample@example.com', 'jamie.sample@example.com')
  AND NOT EXISTS (
      SELECT 1 FROM notifications n
      WHERE n.user_id = users.id AND n.message = 'Welcome to Findora! Browse the sample listings or report a campus item.'
  );

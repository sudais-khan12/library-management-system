-- Library Management System database
-- Import this file into MySQL (phpMyAdmin / HeidiSQL / CLI) before running the app.

CREATE DATABASE IF NOT EXISTS library_management_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE library_management_system;

-- --------------------------------------------------------
-- users
-- --------------------------------------------------------
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(30) DEFAULT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin','librarian','member') NOT NULL DEFAULT 'member',
    status ENUM('active','pending','inactive','suspended') NOT NULL DEFAULT 'pending',
    profile_image VARCHAR(255) DEFAULT NULL,
    address VARCHAR(255) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- categories
-- --------------------------------------------------------
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- books
-- --------------------------------------------------------
CREATE TABLE books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    author VARCHAR(150) NOT NULL,
    isbn VARCHAR(30) DEFAULT NULL UNIQUE,
    category_id INT DEFAULT NULL,
    publisher VARCHAR(150) DEFAULT NULL,
    publication_year YEAR DEFAULT NULL,
    edition VARCHAR(30) DEFAULT NULL,
    description TEXT,
    cover_image VARCHAR(255) DEFAULT NULL,
    shelf_location VARCHAR(50) DEFAULT NULL,
    total_copies INT NOT NULL DEFAULT 0,
    available_copies INT NOT NULL DEFAULT 0,
    price DECIMAL(10,2) DEFAULT 0.00,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- book_copies (per-copy inventory tracking)
-- --------------------------------------------------------
CREATE TABLE book_copies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    book_id INT NOT NULL,
    accession_no VARCHAR(30) NOT NULL UNIQUE,
    status ENUM('available','issued','lost','damaged') NOT NULL DEFAULT 'available',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- issues (borrow transactions)
-- --------------------------------------------------------
CREATE TABLE issues (
    id INT AUTO_INCREMENT PRIMARY KEY,
    copy_id INT NOT NULL,
    book_id INT NOT NULL,
    member_id INT NOT NULL,
    issued_by INT NOT NULL,
    issue_date DATE NOT NULL,
    due_date DATE NOT NULL,
    return_date DATE DEFAULT NULL,
    status ENUM('issued','returned','overdue','lost') NOT NULL DEFAULT 'issued',
    renewal_count INT NOT NULL DEFAULT 0,
    due_reminder_sent TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (copy_id) REFERENCES book_copies(id),
    FOREIGN KEY (book_id) REFERENCES books(id),
    FOREIGN KEY (member_id) REFERENCES users(id),
    FOREIGN KEY (issued_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- fines
-- --------------------------------------------------------
CREATE TABLE fines (
    id INT AUTO_INCREMENT PRIMARY KEY,
    issue_id INT DEFAULT NULL,
    member_id INT NOT NULL,
    type ENUM('overdue','lost','damage') NOT NULL DEFAULT 'overdue',
    amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    status ENUM('pending','paid','waived') NOT NULL DEFAULT 'pending',
    paid_date DATE DEFAULT NULL,
    payment_reference VARCHAR(40) DEFAULT NULL,
    remarks VARCHAR(255) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (issue_id) REFERENCES issues(id) ON DELETE SET NULL,
    FOREIGN KEY (member_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- book_reviews (verified-borrower ratings & reviews)
-- --------------------------------------------------------
CREATE TABLE book_reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    book_id INT NOT NULL,
    member_id INT NOT NULL,
    rating TINYINT NOT NULL,
    review TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_book_member (book_id, member_id),
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
    FOREIGN KEY (member_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- reservations
-- --------------------------------------------------------
CREATE TABLE reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    book_id INT NOT NULL,
    member_id INT NOT NULL,
    reserved_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending','ready','fulfilled','cancelled') NOT NULL DEFAULT 'pending',
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
    FOREIGN KEY (member_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- notifications
-- --------------------------------------------------------
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    message VARCHAR(255) NOT NULL,
    link VARCHAR(255) DEFAULT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- activity_logs (audit trail)
-- --------------------------------------------------------
CREATE TABLE activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    action VARCHAR(100) NOT NULL,
    description VARCHAR(255) DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- settings (single row config)
-- --------------------------------------------------------
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    library_name VARCHAR(150) NOT NULL DEFAULT 'City Central Library',
    fine_per_day DECIMAL(6,2) NOT NULL DEFAULT 0.50,
    loan_period_days INT NOT NULL DEFAULT 14,
    max_books_per_member INT NOT NULL DEFAULT 5,
    max_renewals INT NOT NULL DEFAULT 2,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Seed data
-- --------------------------------------------------------

INSERT INTO settings (library_name, fine_per_day, loan_period_days, max_books_per_member, max_renewals) VALUES
('City Central Library', 0.50, 14, 5, 2);

-- Default accounts (passwords shown are plain-text for first login, change after setup)
-- admin@library.com     / Admin@123
-- librarian@library.com / Librarian@123
-- member@library.com    / Member@123
INSERT INTO users (full_name, email, phone, password_hash, role, status) VALUES
('System Administrator', 'admin@library.com', '0400000001', '$2y$10$PIOICnIt7lwKzzrOARd3buvGNpZnepuBtO9I/V7oHwMjLNESN5Wlq', 'admin', 'active'),
('Sarah Mitchell', 'librarian@library.com', '0400000002', '$2y$10$88RbyIWP8AW3ig3EwhzYveFUVy5k9bawvJghnTKA66ao.JonnBugC', 'librarian', 'active'),
('James Carter', 'member@library.com', '0400000003', '$2y$10$gmb8z2X.WlrMumMgqIdfmubsMO64LDmcfZcNjXm2R66V4BhnrrvGG', 'member', 'active');

INSERT INTO categories (name, description) VALUES
('Fiction', 'Novels and imaginative storytelling'),
('Science & Technology', 'Computing, engineering and applied sciences'),
('History', 'Historical accounts and biographies'),
('Business', 'Management, finance and entrepreneurship'),
('Children', 'Books for younger readers');

INSERT INTO books (title, author, isbn, category_id, publisher, publication_year, edition, description, shelf_location, total_copies, available_copies, price) VALUES
('The Silent Ocean', 'Laura Bennett', '9780001112223', 1, 'Harbor Press', 2019, '1st', 'A sweeping story of loss and discovery set along the Australian coast.', 'A1-01', 3, 3, 24.99),
('Clean Code Practices', 'Robert Hansen', '9780002223334', 2, 'TechPrint Books', 2021, '2nd', 'Practical guidance for writing maintainable software.', 'B2-04', 2, 2, 45.00),
('Empires of the Pacific', 'Michael Owusu', '9780003334445', 3, 'Meridian Publishing', 2018, '1st', 'A detailed history of Pacific trade empires.', 'C1-02', 2, 2, 32.50),
('Startup Foundations', 'Priya Nair', '9780004445556', 4, 'Ventures Press', 2022, '1st', 'A founder''s guide to building a company from zero.', 'D3-01', 3, 3, 29.95),
('The Curious Fox', 'Emily Turner', '9780005556667', 5, 'Bright Owl Books', 2020, '1st', 'An illustrated adventure for young readers.', 'E1-05', 4, 4, 15.00),
('Database Systems Explained', 'Daniel Kim', '9780006667778', 2, 'TechPrint Books', 2023, '3rd', 'A modern introduction to relational and NoSQL databases.', 'B2-07', 2, 2, 52.00);

INSERT INTO book_copies (book_id, accession_no, status) VALUES
(1, 'LIB-000001', 'available'), (1, 'LIB-000002', 'available'), (1, 'LIB-000003', 'available'),
(2, 'LIB-000004', 'available'), (2, 'LIB-000005', 'available'),
(3, 'LIB-000006', 'available'), (3, 'LIB-000007', 'available'),
(4, 'LIB-000008', 'available'), (4, 'LIB-000009', 'available'), (4, 'LIB-000010', 'available'),
(5, 'LIB-000011', 'available'), (5, 'LIB-000012', 'available'), (5, 'LIB-000013', 'available'), (5, 'LIB-000014', 'available'),
(6, 'LIB-000015', 'available'), (6, 'LIB-000016', 'available');

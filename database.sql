-- Library Book Reservation & Fine Management System Database Schema

CREATE DATABASE IF NOT EXISTS library_system;
USE library_system;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('student', 'librarian') DEFAULT 'student',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Books table
CREATE TABLE IF NOT EXISTS books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    isbn VARCHAR(20) UNIQUE NOT NULL,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(100) NOT NULL,
    availability_status ENUM('available', 'reserved') DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Reservations table
CREATE TABLE IF NOT EXISTS reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    book_id INT NOT NULL,
    reserved_date DATE NOT NULL,
    due_date DATE NOT NULL,
    returned_date DATE NULL,
    fine_amount DECIMAL(10, 2) DEFAULT 0.00,
    status ENUM('active', 'returned', 'overdue') DEFAULT 'active',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Remember me tokens table
CREATE TABLE IF NOT EXISTS remember_me_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token VARCHAR(64) UNIQUE NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Note: Users will be created by install.php with proper password hashes
-- Default accounts:
-- Librarian: admin@library.com / admin123
-- Student: john@student.com / student123
-- Student: jane@student.com / student123

-- Insert sample books
INSERT INTO books (isbn, title, author, availability_status) VALUES
('978-0134685991', 'Eloquent JavaScript', 'Marijn Haverbeke', 'available'),
('978-0596007126', 'Head First Design Patterns', 'Eric Freeman', 'available'),
('978-0132350884', 'Clean Code', 'Robert C. Martin', 'available'),
('978-0201633610', 'Design Patterns', 'Gang of Four', 'available'),
('978-0596517748', 'JavaScript: The Good Parts', 'Douglas Crockford', 'available'),
('978-0321125217', 'Domain-Driven Design', 'Eric Evans', 'available'),
('978-0135957059', 'The Pragmatic Programmer', 'Andrew Hunt', 'available'),
('978-0134685992', 'You Dont Know JS', 'Kyle Simpson', 'available'),
('978-1491952026', 'Learning PHP, MySQL & JavaScript', 'Robin Nixon', 'available'),
('978-0134685993', 'PHP: The Right Way', 'Josh Lockhart', 'available')
ON DUPLICATE KEY UPDATE title=title;

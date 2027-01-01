/* 
 * ======================================================
 *                    DATABASE CREATION                  
 * ======================================================
 */

-- 1. Create the database if it does not exist yet
CREATE DATABASE IF NOT EXISTS news_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- 2. Use the database
USE news_db;

-- ==================== Users Table ====================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ==================== News Table ====================
CREATE TABLE IF NOT EXISTS news (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,        -- News title
    content TEXT NOT NULL,              -- News content
    user_id INT,                        -- Author (foreign key)
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ==================== Admin User ====================
-- No admin is seeded with a fixed password. Create one after the import:
--   php bin/create-admin.php <username> "Full Name"
-- (password from ADMIN_PASSWORD, or a random one that is printed once)

-- ==================== Insert Initial News ====================
INSERT INTO news (title, content, user_id)
VALUES (
    'Laravel 11 Released!',
    'Laravel 11 is now lighter and more powerful! The new features will blow your mind. 🔥',
    NULL
);
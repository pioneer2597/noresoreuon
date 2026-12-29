CREATE DATABASE IF NOT EXISTS noretsoret_uon
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE noretsoret_uon;

CREATE TABLE IF NOT EXISTS members (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  phone VARCHAR(25) NOT NULL,
  phone_normalized VARCHAR(20) NOT NULL,
  campus VARCHAR(80) NOT NULL,
  year_of_study VARCHAR(40) NOT NULL,
  ministry VARCHAR(80) NOT NULL DEFAULT 'General Membership',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_members_phone_norm (phone_normalized)
);
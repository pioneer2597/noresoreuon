USE noretsoret_uon;

CREATE TABLE IF NOT EXISTS contact_messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL,
  phone VARCHAR(20) DEFAULT NULL,
  subject VARCHAR(160) NOT NULL,
  message TEXT NOT NULL,
  inquiry_type ENUM('general', 'prayer', 'feedback') NOT NULL DEFAULT 'general',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS gallery_events (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_key VARCHAR(64) NOT NULL UNIQUE,
  title VARCHAR(160) NOT NULL,
  event_date_label VARCHAR(80) DEFAULT NULL,
  cover_image VARCHAR(255) NOT NULL,
  is_upcoming TINYINT(1) NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS gallery_photos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id INT UNSIGNED NOT NULL,
  image_path VARCHAR(255) NOT NULL,
  caption VARCHAR(255) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  CONSTRAINT fk_gallery_photos_event
    FOREIGN KEY (event_id) REFERENCES gallery_events(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS leaders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  spiritual_year VARCHAR(20) NOT NULL,
  full_name VARCHAR(120) NOT NULL,
  role_title VARCHAR(120) NOT NULL,
  photo_path VARCHAR(255) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  INDEX idx_leaders_year (spiritual_year)
);

INSERT IGNORE INTO gallery_events (event_key, title, event_date_label, cover_image, is_upcoming) VALUES
  ('bonding-night', 'Bonding Night', NULL, 'images/m21.jpeg', 0),
  ('first-year-retreat', 'Joint First Year Retreat & Bonding', '19/10/2025', 'images/24.jpeg', 0),
  ('family-dec-2026', 'Family Retreat & Bonding', '12/12/2026', 'images/B1.jpeg', 0),
  ('bomet-mission', 'Bomet Mega-Mission', '30th Jan – 7th Feb, 2027', 'images/352828952077296708.jpg', 1)
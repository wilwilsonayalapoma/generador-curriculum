CREATE DATABASE IF NOT EXISTS curriculum_app
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE curriculum_app;

CREATE TABLE IF NOT EXISTS curricula (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(150) NOT NULL,
  profile TEXT,
  phone VARCHAR(50),
  email VARCHAR(150),
  social VARCHAR(255),
  license VARCHAR(100),
  hobbies VARCHAR(255),
  accent_color CHAR(7) NOT NULL DEFAULT '#b91c1c',
  accent_enabled TINYINT(1) NOT NULL DEFAULT 1,
  sidebar_background TINYINT(1) NOT NULL DEFAULT 1,
  sidebar_accent TINYINT(1) NOT NULL DEFAULT 0,
  text_color CHAR(7) NOT NULL DEFAULT '#172033',
  font_family VARCHAR(30) NOT NULL DEFAULT 'Arial',
  paper_size ENUM('a4', 'letter', 'oficio') NOT NULL DEFAULT 'a4',
  background_fit ENUM('cover', 'contain', 'stretch') NOT NULL DEFAULT 'cover',
  photo_path VARCHAR(255),
  background_path VARCHAR(255),
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_curricula_full_name (full_name),
  INDEX idx_curricula_updated_at (updated_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS curriculum_entries (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  curriculum_id INT UNSIGNED NOT NULL,
  section_type ENUM('hobbies', 'skills', 'experience', 'education', 'extra') NOT NULL,
  title VARCHAR(255),
  subtitle VARCHAR(255),
  entry_year SMALLINT UNSIGNED,
  description TEXT,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0,
  INDEX idx_entries_curriculum_order (curriculum_id, section_type, sort_order),
  CONSTRAINT fk_entries_curriculum
    FOREIGN KEY (curriculum_id) REFERENCES curricula(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS curriculum_socials (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  curriculum_id INT UNSIGNED NOT NULL,
  network VARCHAR(30) NOT NULL,
  custom_name VARCHAR(60),
  value VARCHAR(255) NOT NULL,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0,
  INDEX idx_socials_curriculum_order (curriculum_id, sort_order),
  CONSTRAINT fk_socials_curriculum
    FOREIGN KEY (curriculum_id) REFERENCES curricula(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Actualiza instalaciones creadas con la primera versión del proyecto.
ALTER TABLE curricula
  ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NOT NULL
    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;
ALTER TABLE curricula
  ADD COLUMN IF NOT EXISTS sidebar_accent TINYINT(1) NOT NULL DEFAULT 0
    AFTER accent_color;
ALTER TABLE curricula
  ADD COLUMN IF NOT EXISTS sidebar_background TINYINT(1) NOT NULL DEFAULT 1
    AFTER accent_enabled;
ALTER TABLE curricula
  ADD COLUMN IF NOT EXISTS accent_enabled TINYINT(1) NOT NULL DEFAULT 1
    AFTER accent_color;
ALTER TABLE curricula
  ADD COLUMN IF NOT EXISTS text_color CHAR(7) NOT NULL DEFAULT '#172033'
    AFTER sidebar_accent;
ALTER TABLE curricula
  ADD COLUMN IF NOT EXISTS font_family VARCHAR(30) NOT NULL DEFAULT 'Arial'
    AFTER text_color;
ALTER TABLE curricula
  ADD COLUMN IF NOT EXISTS paper_size ENUM('a4', 'letter', 'oficio') NOT NULL DEFAULT 'a4'
    AFTER font_family;
ALTER TABLE curricula
  ADD COLUMN IF NOT EXISTS background_fit ENUM('cover', 'contain', 'stretch') NOT NULL DEFAULT 'cover'
    AFTER paper_size;
CREATE INDEX IF NOT EXISTS idx_curricula_full_name ON curricula (full_name);
CREATE INDEX IF NOT EXISTS idx_curricula_updated_at ON curricula (updated_at);
ALTER TABLE curriculum_entries
  MODIFY section_type ENUM('hobbies', 'skills', 'experience', 'education', 'extra') NOT NULL;
CREATE INDEX IF NOT EXISTS idx_entries_curriculum_order
  ON curriculum_entries (curriculum_id, section_type, sort_order);

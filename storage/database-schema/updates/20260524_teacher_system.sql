-- Teacher System: separate teacher accounts with course management
-- Run this SQL in phpMyAdmin

CREATE TABLE IF NOT EXISTS teachers (
  id          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  email       VARCHAR(150)    NOT NULL,
  password    VARCHAR(255)    NOT NULL,
  temp_password TINYINT(1)    NOT NULL DEFAULT 1,
  temp_password_expires_at DATETIME DEFAULT NULL,
  name        VARCHAR(150)    DEFAULT NULL,
  cpf         VARCHAR(14)     DEFAULT NULL,
  phone       VARCHAR(20)     DEFAULT NULL,
  agreed_to_privacy TINYINT(1) NOT NULL DEFAULT 0,
  active      TINYINT(1)      NOT NULL DEFAULT 1,
  created_at  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_teacher_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE courses
  ADD COLUMN IF NOT EXISTS teacher_id INT UNSIGNED DEFAULT NULL AFTER category_id,
  ADD KEY idx_course_teacher (teacher_id),
  ADD CONSTRAINT fk_course_teacher FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE SET NULL;

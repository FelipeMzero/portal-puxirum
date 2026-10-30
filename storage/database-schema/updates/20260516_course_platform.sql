-- Migration to transform Portal Puxirum into a robust LMS (Udemy-like)
-- Date: 2026-05-16

USE puxirum_db;

-- 1. Create Categories Table
CREATE TABLE categories (
  id          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  name        VARCHAR(100)  NOT NULL,
  slug        VARCHAR(100)  NOT NULL,
  description TEXT          DEFAULT NULL,
  created_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_category_slug (slug)
) ENGINE=InnoDB;

-- 2. Create Users Table (Students)
CREATE TABLE users (
  id          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  name        VARCHAR(150)  NOT NULL,
  email       VARCHAR(150)  NOT NULL,
  cpf         VARCHAR(14)   NOT NULL,
  phone       VARCHAR(20)   DEFAULT NULL,
  password    VARCHAR(255)  NOT NULL,
  
  -- Address fields
  cep         VARCHAR(9)    DEFAULT NULL,
  street      VARCHAR(200)  DEFAULT NULL,
  number      VARCHAR(20)   DEFAULT NULL,
  neighborhood VARCHAR(100)  DEFAULT NULL,
  
  temp_password TINYINT(1)  NOT NULL DEFAULT 0, -- If 1, must change password
  created_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_user_email (email),
  UNIQUE KEY uq_user_cpf   (cpf)
) ENGINE=InnoDB;

-- 3. Modify Courses Table
ALTER TABLE courses 
  ADD COLUMN category_id INT UNSIGNED DEFAULT NULL AFTER id,
  ADD CONSTRAINT fk_course_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL;

-- 4. Create Modules Table
CREATE TABLE modules (
  id          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  course_id   INT UNSIGNED  NOT NULL,
  title       VARCHAR(200)  NOT NULL,
  sort_order  SMALLINT      NOT NULL DEFAULT 0,
  created_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_module_course (course_id),
  CONSTRAINT fk_module_course FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. Create Lessons Table
CREATE TABLE lessons (
  id          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  module_id   INT UNSIGNED  NOT NULL,
  title       VARCHAR(200)  NOT NULL,
  content     TEXT          DEFAULT NULL,
  video_url   VARCHAR(500)  DEFAULT NULL, -- Link for video (YouTube, Vimeo, etc.)
  duration_m  SMALLINT      DEFAULT 0,
  sort_order  SMALLINT      NOT NULL DEFAULT 0,
  created_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_lesson_module (module_id),
  CONSTRAINT fk_lesson_module FOREIGN KEY (module_id) REFERENCES modules (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. Create Lesson Completions Table
CREATE TABLE lesson_completions (
  user_id     INT UNSIGNED  NOT NULL,
  lesson_id   INT UNSIGNED  NOT NULL,
  completed_at TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, lesson_id),
  CONSTRAINT fk_comp_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_comp_lesson FOREIGN KEY (lesson_id) REFERENCES lessons (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 7. Create Password Reset Requests Table
CREATE TABLE password_reset_requests (
  id          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  user_id     INT UNSIGNED  NOT NULL,
  status      ENUM('pending', 'completed', 'canceled') NOT NULL DEFAULT 'pending',
  temp_pwd    VARCHAR(20)   DEFAULT NULL,
  expires_at  DATETIME      DEFAULT NULL,
  created_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_reset_user (user_id),
  CONSTRAINT fk_reset_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 8. Create Certificates Table
CREATE TABLE certificates (
  id          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  user_id     INT UNSIGNED  NOT NULL,
  course_id   INT UNSIGNED  NOT NULL,
  code        VARCHAR(50)   NOT NULL, -- Unique verification code
  issued_at   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cert_code (code),
  CONSTRAINT fk_cert_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_cert_course FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 9. Update Enrollments Table to link to Users
ALTER TABLE enrollments 
  ADD COLUMN user_id INT UNSIGNED DEFAULT NULL AFTER course_id,
  ADD CONSTRAINT fk_enrollment_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE;

-- Insert some default categories
INSERT INTO categories (name, slug) VALUES 
('Tecnologia', 'tecnologia'),
('Saúde', 'saude'),
('Negócios', 'negocios'),
('Educação', 'educacao');

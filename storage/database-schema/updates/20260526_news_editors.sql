-- News Editors System: separate accounts for news management
CREATE TABLE IF NOT EXISTS news_editors (
  id          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  email       VARCHAR(150)    NOT NULL,
  password    VARCHAR(255)    NOT NULL,
  temp_password TINYINT(1)    NOT NULL DEFAULT 1,
  temp_password_expires_at DATETIME DEFAULT NULL,
  name        VARCHAR(150)    DEFAULT NULL,
  phone       VARCHAR(20)     DEFAULT NULL,
  agreed_to_privacy TINYINT(1) NOT NULL DEFAULT 0,
  active      TINYINT(1)      NOT NULL DEFAULT 1,
  created_at  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_news_editor_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default editor (password: editor123 - change after first login)
INSERT INTO news_editors (email, password, temp_password, temp_password_expires_at) VALUES
('editor@puxirum.ufopa.edu.br', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, DATE_ADD(NOW(), INTERVAL 48 HOUR));

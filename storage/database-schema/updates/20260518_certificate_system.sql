-- Certificates System: Turmas (classes) + File upload per student
-- Database: puxirum_v2

CREATE TABLE IF NOT EXISTS turmas (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  course_id INT UNSIGNED NOT NULL,
  nome VARCHAR(200) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_turma_course (course_id),
  CONSTRAINT fk_turma_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE enrollments
  ADD COLUMN turma_id INT UNSIGNED DEFAULT NULL AFTER course_id,
  ADD KEY idx_enr_turma (turma_id),
  ADD CONSTRAINT fk_enr_turma FOREIGN KEY (turma_id) REFERENCES turmas(id) ON DELETE SET NULL;

ALTER TABLE certificates
  ADD COLUMN file_id INT UNSIGNED DEFAULT NULL AFTER code,
  ADD COLUMN enrollment_id INT UNSIGNED DEFAULT NULL AFTER course_id,
  MODIFY COLUMN user_id INT UNSIGNED DEFAULT NULL,
  ADD KEY idx_cert_file (file_id),
  ADD KEY idx_cert_enrollment (enrollment_id),
  ADD CONSTRAINT fk_cert_file FOREIGN KEY (file_id) REFERENCES media(id) ON DELETE SET NULL,
  ADD CONSTRAINT fk_cert_enrollment FOREIGN KEY (enrollment_id) REFERENCES enrollments(id) ON DELETE CASCADE;

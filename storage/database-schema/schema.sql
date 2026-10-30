-- Portal Puxirum - Schema SQL Completo
-- MySQL 8.0+ | charset: utf8mb4

CREATE DATABASE IF NOT EXISTS puxirum_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE puxirum_db;

CREATE TABLE admin_users (
  id         INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  name       VARCHAR(100)    NOT NULL,
  email      VARCHAR(150)    NOT NULL,
  password   VARCHAR(255)    NOT NULL,
  role       ENUM('superadmin','editor') NOT NULL DEFAULT 'editor',
  created_at TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admin_email (email)
) ENGINE=InnoDB;

CREATE TABLE media (
  id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  filename      VARCHAR(255)  NOT NULL,
  original_name VARCHAR(255)  DEFAULT NULL,
  mime_type     VARCHAR(100)  DEFAULT NULL,
  type          ENUM('image','video','document') NOT NULL,
  size_bytes    BIGINT        DEFAULT NULL,
  path          VARCHAR(500)  NOT NULL,
  alt_text      VARCHAR(255)  DEFAULT NULL,
  uploaded_by   INT UNSIGNED  DEFAULT NULL,
  created_at    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_media_type (type),
  CONSTRAINT fk_media_admin
    FOREIGN KEY (uploaded_by) REFERENCES admin_users (id)
    ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE courses (
  id           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  title        VARCHAR(200)  NOT NULL,
  slug         VARCHAR(200)  NOT NULL,
  description  TEXT          DEFAULT NULL,
  level        ENUM('iniciante','intermediario','avancado') NOT NULL DEFAULT 'iniciante',
  status       ENUM('inscricoes_abertas','em_andamento','concluido') NOT NULL DEFAULT 'inscricoes_abertas',
  duration_h   SMALLINT      NOT NULL DEFAULT 20,
  max_students SMALLINT      NOT NULL DEFAULT 45,
  thumbnail_id INT UNSIGNED  DEFAULT NULL,
  featured     TINYINT(1)    NOT NULL DEFAULT 0,
  created_at   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_course_slug (slug),
  KEY idx_course_status  (status),
  KEY idx_course_featured (featured),
  CONSTRAINT fk_course_thumb
    FOREIGN KEY (thumbnail_id) REFERENCES media (id)
    ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE posts (
  id           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  title        VARCHAR(250)  NOT NULL,
  slug         VARCHAR(250)  NOT NULL,
  summary      TEXT          DEFAULT NULL,
  content      LONGTEXT      DEFAULT NULL,
  thumbnail_id INT UNSIGNED  DEFAULT NULL,
  published    TINYINT(1)    NOT NULL DEFAULT 0,
  published_at DATETIME      DEFAULT NULL,
  created_at   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_post_slug (slug),
  KEY idx_post_published     (published),
  KEY idx_post_published_at  (published_at),
  CONSTRAINT fk_post_thumb
    FOREIGN KEY (thumbnail_id) REFERENCES media (id)
    ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE materials (
  id          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  title       VARCHAR(200)  NOT NULL,
  description TEXT          DEFAULT NULL,
  type        ENUM('apostila','slides','exercicios','manual','outro') NOT NULL DEFAULT 'apostila',
  course_id   INT UNSIGNED  DEFAULT NULL,
  level       ENUM('iniciante','intermediario','avancado') NOT NULL DEFAULT 'iniciante',
  file_id     INT UNSIGNED  DEFAULT NULL,
  featured    TINYINT(1)    NOT NULL DEFAULT 0,
  created_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_material_type    (type),
  KEY idx_material_course  (course_id),
  KEY idx_material_featured (featured),
  CONSTRAINT fk_material_course
    FOREIGN KEY (course_id) REFERENCES courses (id)
    ON DELETE SET NULL,
  CONSTRAINT fk_material_file
    FOREIGN KEY (file_id) REFERENCES media (id)
    ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE gallery (
  id         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  media_id   INT UNSIGNED  NOT NULL,
  caption    VARCHAR(255)  DEFAULT NULL,
  sort_order SMALLINT      NOT NULL DEFAULT 0,
  created_at TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_gallery_order (sort_order),
  CONSTRAINT fk_gallery_media
    FOREIGN KEY (media_id) REFERENCES media (id)
    ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE course_ratings (
  id         INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  course_id  INT UNSIGNED    NOT NULL,
  user_id    INT UNSIGNED    NOT NULL,
  rating     TINYINT UNSIGNED NOT NULL,
  review     TEXT            DEFAULT NULL,
  created_at TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP       NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_rating (course_id, user_id),
  KEY idx_rating_course (course_id),
  CONSTRAINT fk_rating_course
    FOREIGN KEY (course_id) REFERENCES courses (id)
    ON DELETE CASCADE,
  CONSTRAINT fk_rating_user
    FOREIGN KEY (user_id) REFERENCES users (id)
    ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE activity_logs (
  id         INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  user_type  ENUM('admin','aluno','visitante') NOT NULL DEFAULT 'visitante',
  user_id    INT UNSIGNED    DEFAULT NULL,
  user_name  VARCHAR(150)    DEFAULT NULL,
  action     VARCHAR(100)    NOT NULL,
  details    VARCHAR(500)    DEFAULT NULL,
  ip_address VARCHAR(45)     DEFAULT NULL,
  user_agent VARCHAR(500)    DEFAULT NULL,
  created_at TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_logs_created (created_at),
  KEY idx_logs_action (action),
  KEY idx_logs_user (user_type, user_id)
) ENGINE=InnoDB;

CREATE TABLE testimonials (
  id         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  name       VARCHAR(100)  NOT NULL,
  role       VARCHAR(100)  DEFAULT NULL,
  content    TEXT          NOT NULL,
  photo_id   INT UNSIGNED  DEFAULT NULL,
  published  TINYINT(1)    NOT NULL DEFAULT 1,
  sort_order SMALLINT      NOT NULL DEFAULT 0,
  created_at TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_testimonial_published (published),
  CONSTRAINT fk_testimonial_photo
    FOREIGN KEY (photo_id) REFERENCES media (id)
    ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE enrollments (
  id         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  course_id  INT UNSIGNED  NOT NULL,
  name       VARCHAR(150)  NOT NULL,
  email      VARCHAR(150)  NOT NULL,
  phone      VARCHAR(20)   DEFAULT NULL,
  created_at TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_enrollment_course (course_id),
  KEY idx_enrollment_email  (email),
  CONSTRAINT fk_enrollment_course
    FOREIGN KEY (course_id) REFERENCES courses (id)
    ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO admin_users (name, email, password, role) VALUES
(
  'Administrador',
  'admin@puxirum.ufopa.edu.br',
  '$2y$10$ag4X39IhIDmOyuwIptb7AO4X9J7DZpJLkOIxVF.Y5F2uvLLFPERL.',
  'superadmin'
);

INSERT INTO courses (title, slug, description, level, status, duration_h, max_students, featured) VALUES
('Informática Básica',   'informatica-basica',   'Aprenda os fundamentos da informática, desde ligar o computador até navegar na internet com segurança.', 'iniciante', 'inscricoes_abertas', 20, 45, 1),
('Aplicativos Google',   'aplicativos-google',   'Domine as ferramentas do Google: Gmail, Drive, Docs, Sheets e muito mais para facilitar seu dia a dia.',  'iniciante', 'em_andamento',       20, 45, 1),
('Cibersegurança',       'ciberseguranca',        'Prepare-se para proteger sistemas, redes e dados contra ameaças digitais.',                               'intermediario', 'inscricoes_abertas', 20, 45, 1),
('Navegação na Internet','navegacao-internet',    'Aprenda a navegar na internet com segurança, fazer pesquisas eficientes e identificar sites confiáveis.',  'iniciante', 'concluido',          20, 45, 0),
('Segurança Digital',    'seguranca-digital',     'Proteja-se contra golpes online, crie senhas seguras e mantenha seus dados pessoais protegidos.',          'iniciante', 'em_andamento',       20, 45, 0),
('Banco Digital e PIX',  'banco-digital-pix',     'Aprenda a usar aplicativos bancários, fazer PIX e gerenciar suas finanças pelo celular.',                  'iniciante', 'inscricoes_abertas', 20, 45, 0);

INSERT INTO posts (title, slug, summary, content, published, published_at) VALUES
(
  'Aula Inaugural do curso de Informática 60+ para idosos',
  'aula-inaugural-informatica-60-mais',
  'Informática Básica para idosos, em parceria com Prefeitura Municipal de Oriximiná, Secretaria de Assistência Social e apoio da PROCCE.',
  'Informática Básica para idosos, em parceria com Prefeitura Municipal de Oriximiná, Secretaria de Assistência Social e apoio da PROCCE. A aula inaugural reuniu mais de 40 participantes entusiasmados com a nova experiência digital.',
  1, '2025-10-01 08:00:00'
),
(
  'Informática Básica para alunos do EJAI Campo Quilombola',
  'informatica-basica-ejai-campo-quilombola',
  'Alunos do EJAI Campo Quilombola recebem certificado de conclusão do Curso de Informática Básica.',
  'Alunos do EJAI Campo Quilombola recebem certificado de conclusão do Curso de Informática Básica. Uma conquista que representa mais acesso e oportunidades para a comunidade.',
  1, '2025-11-10 08:00:00'
),
(
  'Projeto Puxirum estabelece parceria com EETEPA',
  'puxirum-parceria-eetepa',
  'A parceria envolve atividades de ensino e extensão voltada aos discentes da instituição e formação de professores em tecnologias educacionais.',
  'A parceria entre o Puxirum TI e a EETEPA envolve atividades de ensino e extensão voltadas aos discentes da instituição e formação de professores em tecnologias educacionais.',
  1, '2025-11-05 08:00:00'
);

INSERT INTO testimonials (name, role, content, published, sort_order) VALUES
('Dona Maria',  'Aluno',        'Aprendi a usar o computador pela primeira vez aos 62 anos! Agora consigo conversar com meus netos pelo WhatsApp.', 1, 1),
('João Silva',  'Aluno',        'O curso me ajudou a conseguir um emprego melhor. Hoje trabalho com tecnologia graças ao Puxirum da TI.',            1, 2),
('Ana Costa',   'Colaboradora', 'Fui voluntária no projeto! Posso afirmar que foi minha melhor experiência acadêmica.',                              1, 3);

INSERT INTO materials (title, description, type, level, featured, course_id) VALUES
('Apostila Informática 60+',          'Guia Completo para iniciantes', 'apostila', 'iniciante', 1, 1),
('Apostila Informática traduzida Wai Wai', 'Guia Completo para iniciantes', 'apostila', 'iniciante', 1, 1),
('Slides Cibersegurança',             'Guia Completo para iniciantes', 'slides',   'intermediario', 1, 3);

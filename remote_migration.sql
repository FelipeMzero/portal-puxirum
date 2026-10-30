-- Remote non-destructive schema & unified admin migration for u590214208_puxirum
SET NAMES utf8mb4;

-- 1. Ensure admin_users columns
SET @dbname = DATABASE();

SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = 'admin_users' AND COLUMN_NAME = 'permissions') = 0,
    'ALTER TABLE admin_users ADD COLUMN permissions TEXT DEFAULT NULL AFTER role',
    'SELECT 1'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = 'admin_users' AND COLUMN_NAME = 'cpf') = 0,
    'ALTER TABLE admin_users ADD COLUMN cpf VARCHAR(14) DEFAULT NULL AFTER permissions',
    'SELECT 1'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = 'admin_users' AND COLUMN_NAME = 'phone') = 0,
    'ALTER TABLE admin_users ADD COLUMN phone VARCHAR(20) DEFAULT NULL AFTER cpf',
    'SELECT 1'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = 'admin_users' AND COLUMN_NAME = 'photo') = 0,
    'ALTER TABLE admin_users ADD COLUMN photo VARCHAR(255) DEFAULT NULL AFTER phone',
    'SELECT 1'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = 'admin_users' AND COLUMN_NAME = 'agreed_to_privacy') = 0,
    'ALTER TABLE admin_users ADD COLUMN agreed_to_privacy TINYINT(1) NOT NULL DEFAULT 0 AFTER photo',
    'SELECT 1'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = 'admin_users' AND COLUMN_NAME = 'active') = 0,
    'ALTER TABLE admin_users ADD COLUMN active TINYINT(1) NOT NULL DEFAULT 1 AFTER agreed_to_privacy',
    'SELECT 1'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = 'admin_users' AND COLUMN_NAME = 'updated_at') = 0,
    'ALTER TABLE admin_users ADD COLUMN updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at',
    'SELECT 1'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2. Ensure materials columns (module_id, lesson_id, flexible type)
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = 'materials' AND COLUMN_NAME = 'module_id') = 0,
    'ALTER TABLE materials ADD COLUMN module_id INT UNSIGNED DEFAULT NULL AFTER course_id',
    'SELECT 1'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = 'materials' AND COLUMN_NAME = 'lesson_id') = 0,
    'ALTER TABLE materials ADD COLUMN lesson_id INT UNSIGNED DEFAULT NULL AFTER module_id',
    'SELECT 1'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

ALTER TABLE materials MODIFY COLUMN type VARCHAR(50) NOT NULL DEFAULT 'apostila';

-- 3. Ensure forum_posts.user_id is nullable for teacher/admin replies
ALTER TABLE forum_posts MODIFY COLUMN user_id INT UNSIGNED DEFAULT NULL;

-- 4. Ensure courses.type column
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = 'courses' AND COLUMN_NAME = 'type') = 0,
    'ALTER TABLE courses ADD COLUMN type ENUM(\'online\',\'presencial\') NOT NULL DEFAULT \'online\' AFTER level',
    'SELECT 1'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 5. Ensure enrollments.cpf column
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = 'enrollments' AND COLUMN_NAME = 'cpf') = 0,
    'ALTER TABLE enrollments ADD COLUMN cpf VARCHAR(14) DEFAULT NULL AFTER turma_id',
    'SELECT 1'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 6. Migrate teachers and news_editors into unified admin_users
UPDATE admin_users SET permissions = 'courses,forum,materials,certificates,documents,posts,media,testimonials,partners,team,messages,users,admins,logs' WHERE role = 'superadmin';

INSERT IGNORE INTO admin_users (name, email, password, temp_password, temp_password_expires_at, role, permissions, cpf, phone, agreed_to_privacy, active, created_at)
SELECT COALESCE(NULLIF(name, ''), SUBSTRING_INDEX(email, '@', 1)), email, password, temp_password, temp_password_expires_at, 'editor', 'courses,forum,materials', cpf, phone, agreed_to_privacy, active, created_at
FROM teachers;

INSERT IGNORE INTO admin_users (name, email, password, temp_password, temp_password_expires_at, role, permissions, phone, agreed_to_privacy, active, created_at)
SELECT COALESCE(NULLIF(name, ''), SUBSTRING_INDEX(email, '@', 1)), email, password, temp_password, temp_password_expires_at, 'editor', 'posts,media', phone, agreed_to_privacy, active, created_at
FROM news_editors;

-- 7. Fix categories UTF-8
UPDATE categories SET name = 'Saúde' WHERE slug = 'saude';
UPDATE categories SET name = 'Negócios' WHERE slug = 'negocios';
UPDATE categories SET name = 'Educação' WHERE slug = 'educacao';

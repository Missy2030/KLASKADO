-- ============================================================================
-- SQL FINAL COMPLET - WAVETALK ÉDU
-- Toutes les tables et colonnes pour le système complet
-- ============================================================================

-- ÉTAPE 1: Structure users avec XP et quiz refusals
-- ============================================================================
ALTER TABLE users 
ADD COLUMN IF NOT EXISTS experience INT DEFAULT 0,
ADD COLUMN IF NOT EXISTS level INT DEFAULT 1,
ADD COLUMN IF NOT EXISTS quiz_refusals INT DEFAULT 0,
ADD COLUMN IF NOT EXISTS forced_quiz TINYINT(1) DEFAULT 0,
ADD COLUMN IF NOT EXISTS theme_preference VARCHAR(10) DEFAULT 'light';

CREATE INDEX IF NOT EXISTS idx_users_level ON users(level);

-- ÉTAPE 2: user_progress avec course_id direct
-- ============================================================================
ALTER TABLE user_progress
ADD COLUMN IF NOT EXISTS course_id INT DEFAULT NULL,
ADD COLUMN IF NOT EXISTS listened_time INT DEFAULT 0,
ADD COLUMN IF NOT EXISTS last_position FLOAT DEFAULT 0,
ADD COLUMN IF NOT EXISTS completed TINYINT(1) DEFAULT 0,
ADD COLUMN IF NOT EXISTS quiz_completed TINYINT(1) DEFAULT 0,
ADD COLUMN IF NOT EXISTS quiz_score INT DEFAULT NULL,
ADD COLUMN IF NOT EXISTS rewarded TINYINT(1) DEFAULT 0,
ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
ADD COLUMN IF NOT EXISTS created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP;

CREATE INDEX IF NOT EXISTS idx_progress_user_course ON user_progress(user_id, course_id);

-- ÉTAPE 3: quiz_attempts
-- ============================================================================
CREATE TABLE IF NOT EXISTS quiz_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    quiz_id INT NOT NULL,
    course_id INT DEFAULT NULL,
    score INT NOT NULL,
    total_questions INT DEFAULT 10,
    passed TINYINT(1) DEFAULT 0,
    attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_quiz (user_id, quiz_id),
    INDEX idx_attempted (attempted_at DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ÉTAPE 4: quizzes avec course_id
-- ============================================================================
ALTER TABLE quizzes
ADD COLUMN IF NOT EXISTS course_id INT DEFAULT NULL,
ADD COLUMN IF NOT EXISTS passing_score INT DEFAULT 7,
ADD COLUMN IF NOT EXISTS is_active TINYINT(1) DEFAULT 1;

CREATE INDEX IF NOT EXISTS idx_quiz_course ON quizzes(course_id);

-- ÉTAPE 5: certificates
-- ============================================================================
CREATE TABLE IF NOT EXISTS certificates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    course_id INT NOT NULL,
    certificate_url VARCHAR(255) NOT NULL,
    certificate_code VARCHAR(50) UNIQUE NOT NULL,
    issued_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    download_count INT DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_course (user_id, course_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ÉTAPE 6: Initialiser les valeurs par défaut
-- ============================================================================
UPDATE users 
SET 
    experience = COALESCE(experience, 0),
    level = COALESCE(level, 1),
    quiz_refusals = COALESCE(quiz_refusals, 0),
    forced_quiz = COALESCE(forced_quiz, 0),
    theme_preference = COALESCE(theme_preference, 'light')
WHERE id > 0;

-- ÉTAPE 7: Créer un quiz par défaut pour chaque cours actif
-- ============================================================================
INSERT IGNORE INTO quizzes (title, description, course_id, passing_score, is_active)
SELECT 
    CONCAT('Quiz - ', title),
    CONCAT('Évaluez vos connaissances en ', subject),
    id,
    7,
    1
FROM courses
WHERE is_active = 1
AND id NOT IN (SELECT DISTINCT course_id FROM quizzes WHERE course_id IS NOT NULL);

-- ============================================================================
-- ✅ SQL TERMINÉ AVEC SUCCÈS !
-- ============================================================================

SELECT '✅ Base de données configurée !' as Status;
SELECT COUNT(*) as 'Utilisateurs', SUM(experience) as 'XP Total' FROM users;
SELECT COUNT(*) as 'Quiz disponibles' FROM quizzes WHERE is_active = 1;

-- ================================================================
-- SQL CORRECTIONS V3 — WaveTalk Édu
-- Exécuter après SQL_COMPLET_FINAL.sql et SQL_NOUVELLES_TABLES.sql
-- ================================================================

-- 1. TABLE QUIZ_QUESTIONS (manquante !)
CREATE TABLE IF NOT EXISTS quiz_questions (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    quiz_id         INT NOT NULL,
    question_text   TEXT NOT NULL,
    order_index     INT DEFAULT 0,
    explanation     TEXT NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_quiz_questions (quiz_id),
    FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. TABLE QUIZ_OPTIONS
CREATE TABLE IF NOT EXISTS quiz_options (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    question_id INT NOT NULL,
    option_text TEXT NOT NULL,
    is_correct  TINYINT(1) DEFAULT 0,
    INDEX idx_quiz_options (question_id),
    FOREIGN KEY (question_id) REFERENCES quiz_questions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Colonnes pièces d'or (si pas encore ajoutées)
ALTER TABLE users 
    ADD COLUMN IF NOT EXISTS coins INT DEFAULT 0,
    ADD COLUMN IF NOT EXISTS coins_total_earned INT DEFAULT 0,
    ADD COLUMN IF NOT EXISTS quiz_streak INT DEFAULT 0,
    ADD COLUMN IF NOT EXISTS last_quiz_date DATE NULL;

-- 4. Colonnes is_active pour users
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS is_active TINYINT(1) DEFAULT 1;

-- 5. coin_transactions
CREATE TABLE IF NOT EXISTS coin_transactions (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    amount      INT NOT NULL,
    reason      VARCHAR(100) NOT NULL,
    description VARCHAR(255),
    course_id   INT NULL,
    created_at  DATETIME DEFAULT NOW(),
    INDEX idx_coins_user (user_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. user_sessions (anti-double connexion)
CREATE TABLE IF NOT EXISTS user_sessions (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL,
    session_token   VARCHAR(128) NOT NULL UNIQUE,
    device_info     VARCHAR(255),
    ip_address      VARCHAR(45),
    created_at      DATETIME DEFAULT NOW(),
    last_activity   DATETIME DEFAULT NOW(),
    is_active       TINYINT(1) DEFAULT 1,
    INDEX idx_session_token (session_token),
    INDEX idx_session_user (user_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. teacher_profiles
CREATE TABLE IF NOT EXISTS teacher_profiles (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL UNIQUE,
    subjects        VARCHAR(500),
    grade_levels    VARCHAR(500),
    bio             TEXT,
    school_name     VARCHAR(255),
    is_verified     TINYINT(1) DEFAULT 0,
    created_at      DATETIME DEFAULT NOW(),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. parent_alerts
CREATE TABLE IF NOT EXISTS parent_alerts (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    parent_id   INT NOT NULL,
    student_id  INT NOT NULL,
    alert_type  VARCHAR(50) NOT NULL,
    message     TEXT NOT NULL,
    is_read     TINYINT(1) DEFAULT 0,
    created_at  DATETIME DEFAULT NOW(),
    INDEX idx_parent_alerts (parent_id, is_read),
    FOREIGN KEY (parent_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. coin_withdrawals (pièces → vrai argent)
CREATE TABLE IF NOT EXISTS coin_withdrawals (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL,
    coins_spent     INT NOT NULL,
    amount_fcfa     INT NOT NULL,        -- montant en FCFA
    mobile_number   VARCHAR(20) NOT NULL, -- numéro Mobile Money
    operator        VARCHAR(20) NOT NULL, -- MTN / Moov
    status          ENUM('pending','approved','paid','rejected') DEFAULT 'pending',
    admin_note      TEXT NULL,
    requested_at    DATETIME DEFAULT NOW(),
    processed_at    DATETIME NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_withdrawals_user (user_id),
    INDEX idx_withdrawals_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. video_uploads (remplace YouTube)
CREATE TABLE IF NOT EXISTS video_uploads (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    course_id   INT NOT NULL,
    file_path   VARCHAR(500) NOT NULL,
    file_size   BIGINT DEFAULT 0,
    duration    INT DEFAULT 0,  -- secondes
    mime_type   VARCHAR(50) DEFAULT 'video/mp4',
    uploaded_at DATETIME DEFAULT NOW(),
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Ajouter colonne video_path aux courses (pour upload direct)
ALTER TABLE courses
    ADD COLUMN IF NOT EXISTS video_path VARCHAR(500) NULL,
    ADD COLUMN IF NOT EXISTS video_type ENUM('upload','youtube') DEFAULT 'youtube',
    ADD COLUMN IF NOT EXISTS teacher_id INT NULL;

SELECT '✅ Corrections V3 appliquées avec succès !' as Status;

-- ================================================================
-- WAVETALK ÉDU — NOUVELLES TABLES v3
-- Pièces d'or, sessions uniques, teachers, suivi parents amélioré
-- ================================================================

-- 1. PIÈCES D'OR (coins) — liées aux points/quiz
ALTER TABLE users 
    ADD COLUMN IF NOT EXISTS coins INT DEFAULT 0,
    ADD COLUMN IF NOT EXISTS coins_total_earned INT DEFAULT 0,
    ADD COLUMN IF NOT EXISTS quiz_streak INT DEFAULT 0,
    ADD COLUMN IF NOT EXISTS last_quiz_date DATE NULL;

-- 2. TABLE TRANSACTIONS PIÈCES (historique complet)
CREATE TABLE IF NOT EXISTS coin_transactions (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    amount      INT NOT NULL,           -- positif = gagné, négatif = dépensé
    reason      VARCHAR(100) NOT NULL,  -- 'quiz_passed','perfect_score','streak_bonus','daily_login'
    description VARCHAR(255),
    course_id   INT NULL,
    created_at  DATETIME DEFAULT NOW(),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_coins_user (user_id),
    INDEX idx_coins_date (created_at)
);

-- 3. SESSIONS UNIQUES (anti-double connexion)
CREATE TABLE IF NOT EXISTS user_sessions (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL,
    session_token   VARCHAR(128) NOT NULL UNIQUE,
    device_info     VARCHAR(255),       -- navigateur/OS
    ip_address      VARCHAR(45),
    created_at      DATETIME DEFAULT NOW(),
    last_activity   DATETIME DEFAULT NOW(),
    is_active       TINYINT(1) DEFAULT 1,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_session_token (session_token),
    INDEX idx_session_user (user_id)
);

-- 4. TABLE TEACHERS (profil enseignant étendu)
CREATE TABLE IF NOT EXISTS teacher_profiles (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL UNIQUE,
    subjects        VARCHAR(500),       -- JSON: ["maths","physique"]
    grade_levels    VARCHAR(500),       -- JSON: ["3ème","2nde","1ère"]
    bio             TEXT,
    qualifications  VARCHAR(500),
    school_name     VARCHAR(255),
    is_verified     TINYINT(1) DEFAULT 0,
    verification_code VARCHAR(32),
    total_students  INT DEFAULT 0,
    average_rating  DECIMAL(3,2) DEFAULT 0.00,
    created_at      DATETIME DEFAULT NOW(),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 5. ALERTES PARENTS (nouveau)
CREATE TABLE IF NOT EXISTS parent_alerts (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    parent_id   INT NOT NULL,
    student_id  INT NOT NULL,
    alert_type  ENUM('inactivity','low_score','milestone','streak') NOT NULL,
    message     TEXT NOT NULL,
    is_read     TINYINT(1) DEFAULT 0,
    created_at  DATETIME DEFAULT NOW(),
    FOREIGN KEY (parent_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_parent_alerts (parent_id, is_read)
);

-- 6. CLASSEMENT HEBDOMADAIRE
CREATE TABLE IF NOT EXISTS weekly_leaderboard (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    week_start  DATE NOT NULL,
    coins_earned INT DEFAULT 0,
    quizzes_passed INT DEFAULT 0,
    rank_position INT NULL,
    UNIQUE KEY unique_user_week (user_id, week_start),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 7. Ajouter rôle teacher au registre (si pas déjà présent)
-- ALTER TABLE users MODIFY COLUMN role ENUM('student','parent','teacher','admin') DEFAULT 'student';

-- Données initiales : barème des pièces
-- Quiz réussi (≥ 5/10)   → +10 pièces
-- Quiz parfait (10/10)   → +25 pièces  
-- Série de 3 quiz (streak) → +15 pièces bonus
-- Série de 7 quiz         → +40 pièces bonus
-- Connexion quotidienne   → +2 pièces
-- Premier cours terminé   → +50 pièces
-- Certification obtenue   → +100 pièces

-- 8. Table de retrait Mobile Money
CREATE TABLE IF NOT EXISTS withdrawal_requests (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    coins_amount INT NOT NULL,
    fcfa_amount  INT NOT NULL,         -- coins * 5
    phone        VARCHAR(20) NOT NULL,
    provider     VARCHAR(50) NOT NULL, -- MTN, Moov, Wave
    status       ENUM('pending','processing','paid','rejected') DEFAULT 'pending',
    admin_note   TEXT NULL,
    created_at   DATETIME DEFAULT NOW(),
    processed_at DATETIME NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_withdrawals (user_id, status)
);

-- 9. Modifier courses pour accepter chemin fichier local (plus d'URL YouTube)
-- ALTER TABLE courses MODIFY COLUMN video_url VARCHAR(500) COMMENT 'Chemin local: private/videos/vid_xxx.mp4';

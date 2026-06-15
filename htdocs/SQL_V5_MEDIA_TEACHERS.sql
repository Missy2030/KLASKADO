-- ================================================================
-- WaveTalk Édu v5 — Médias BLOB + Validation enseignants
-- ================================================================

-- 1. Statut de validation des enseignants
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS teacher_status ENUM('pending','approved','rejected') DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS teacher_subject VARCHAR(100) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS teacher_school  VARCHAR(200) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS teacher_note    TEXT DEFAULT NULL; -- note de rejet admin

-- Mettre les enseignants existants en 'approved' par défaut
UPDATE users SET teacher_status='approved' WHERE role='teacher' AND teacher_status IS NULL;
UPDATE teacher_profiles SET is_verified=1 WHERE user_id IN (SELECT id FROM users WHERE role='teacher' AND teacher_status='approved');

-- 2. Médias dans courses: type + données BLOB + thumbnail
ALTER TABLE courses
    ADD COLUMN IF NOT EXISTS media_type      ENUM('video','audio') DEFAULT 'video',
    ADD COLUMN IF NOT EXISTS content_blob    LONGBLOB DEFAULT NULL,   -- fichier complet en DB
    ADD COLUMN IF NOT EXISTS thumbnail_blob  MEDIUMBLOB DEFAULT NULL, -- image couverture
    ADD COLUMN IF NOT EXISTS thumbnail_mime  VARCHAR(30) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS content_mime    VARCHAR(60) DEFAULT NULL, -- ex: video/mp4, audio/mpeg
    ADD COLUMN IF NOT EXISTS file_size       BIGINT DEFAULT 0,         -- taille en octets
    ADD COLUMN IF NOT EXISTS original_name   VARCHAR(255) DEFAULT NULL;

-- Index pour chercher par type media
CREATE INDEX IF NOT EXISTS idx_courses_media ON courses(media_type, is_active);

-- 3. Matières audio par défaut
-- (géré en PHP, pas en SQL — plus flexible)

SELECT '✅ Migration v5 médias + enseignants OK' as Status;
SELECT COUNT(*) as 'Enseignants approuvés' FROM users WHERE role='teacher' AND teacher_status='approved';

-- ================================================================
-- COMPTE ADMINISTRATEUR PAR DÉFAUT
-- Méthode 1 (recommandée) : ouvrir http://localhost:2500/CREATE_ADMIN.php
-- Méthode 2 (phpMyAdmin) : exécuter ce bloc SQL
-- ================================================================
-- NOTE: Le hash ci-dessous correspond au mot de passe: WaveTalk@Admin2026
-- Changez-le dès la première connexion !
-- Pour générer un nouveau hash: SELECT PASSWORD('votre_mdp') -- NON, utiliser CREATE_ADMIN.php

-- Vérifier si la colonne role accepte 'admin':
ALTER TABLE users MODIFY COLUMN role ENUM('student','parent','teacher','admin') DEFAULT 'student';

-- Ajouter les nouvelles colonnes si pas encore fait:
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS teacher_status  ENUM('pending','approved','rejected') DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS teacher_subject VARCHAR(100) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS teacher_school  VARCHAR(200) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS teacher_note    TEXT DEFAULT NULL;

-- Le compte admin est créé via CREATE_ADMIN.php (voir ci-dessus)
-- Ou manuellement via phpMyAdmin en utilisant CREATE_ADMIN.php pour obtenir le hash bcrypt

-- GAWHYPE database schema
-- Import with: mysql -u root gawype_db < database_schema.sql
-- or paste into phpMyAdmin > SQL.
--
-- Existing installations can import this file: CREATE TABLE IF NOT EXISTS keeps
-- the current tables, and the settings seed only fills missing keys.

CREATE DATABASE IF NOT EXISTS gawype_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE gawype_db;

CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    firebase_uid VARCHAR(128) NOT NULL,
    email VARCHAR(254) NOT NULL,
    display_name VARCHAR(120) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_login_at DATETIME NULL,
    UNIQUE KEY uniq_users_firebase_uid (firebase_uid),
    UNIQUE KEY uniq_users_email (email)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS login_history (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    firebase_uid VARCHAR(128) NOT NULL,
    email VARCHAR(254) NOT NULL,
    login_status VARCHAR(20) NOT NULL DEFAULT 'success',
    session_hash CHAR(64) NULL,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(255) NULL,
    login_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_login_history_firebase_uid (firebase_uid),
    KEY idx_login_history_login_at (login_at),
    KEY idx_login_history_status (login_status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_activity (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    firebase_uid VARCHAR(128) NOT NULL,
    email VARCHAR(254) NOT NULL,
    activity_type VARCHAR(50) NOT NULL,
    page VARCHAR(191) NULL,
    details VARCHAR(255) NULL,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_user_activity_firebase_uid (firebase_uid),
    KEY idx_user_activity_type (activity_type),
    KEY idx_user_activity_created_at (created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS videos (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(160) NOT NULL,
    description TEXT NULL,
    video_url VARCHAR(500) NOT NULL,
    thumbnail_url VARCHAR(500) NULL,
    status ENUM('published', 'draft') NOT NULL DEFAULT 'draft',
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_videos_status_sort (status, sort_order, id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS site_settings (
    setting_key VARCHAR(64) NOT NULL PRIMARY KEY,
    setting_value TEXT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Instagram section settings. Existing values are preserved on re-import.
INSERT INTO site_settings (setting_key, setting_value) VALUES
    ('instagram_profile_url', 'https://www.instagram.com/'),
    ('instagram_explore_url', 'https://www.instagram.com/'),
    ('instagram_enabled', '1')
ON DUPLICATE KEY UPDATE setting_key = VALUES(setting_key);

-- Starter video library for a fresh install. You can edit or remove these
-- videos from Admin > Videos after importing the schema.
INSERT INTO videos (title, description, video_url, thumbnail_url, status, sort_order)
SELECT * FROM (
    SELECT
        'Understanding your cycle' AS title,
        'A gentle introduction to the menstrual cycle, what is typical, and when it may be worth asking for support.' AS description,
        'https://interactive-examples.mdn.mozilla.net/media/cc0-videos/flower.mp4' AS video_url,
        'https://images.unsplash.com/photo-1490750967868-88aa4486c946?auto=format&fit=crop&w=900&q=80' AS thumbnail_url,
        'published' AS status,
        1 AS sort_order
    UNION ALL
    SELECT
        'Nutrition and everyday energy',
        'Simple, realistic food habits that can support your energy, mood, and long-term wellbeing.',
        'https://interactive-examples.mdn.mozilla.net/media/cc0-videos/flower.mp4',
        'https://images.unsplash.com/photo-1498837167922-ddd27525d352?auto=format&fit=crop&w=900&q=80',
        'published',
        2
    UNION ALL
    SELECT
        'Caring for your mental wellbeing',
        'Practical, compassionate ways to manage stress and make space for emotional health day to day.',
        'https://interactive-examples.mdn.mozilla.net/media/cc0-videos/flower.mp4',
        'https://images.unsplash.com/photo-1506126613408-eca07ce68773?auto=format&fit=crop&w=900&q=80',
        'published',
        3
) AS starter_videos
WHERE NOT EXISTS (SELECT 1 FROM videos LIMIT 1);

CREATE TABLE IF NOT EXISTS login_attempts (
    email VARCHAR(254) NOT NULL PRIMARY KEY,
    failed_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    locked_until DATETIME NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

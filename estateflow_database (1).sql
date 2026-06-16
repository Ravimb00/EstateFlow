-- ================================================================
--  EstateFlow — Complete Database
--  Based on full codebase analysis (all 30+ files)
--
--  HOW TO IMPORT:
--  Option 1 (Terminal): mysql -u root -p < estateflow_database.sql
--  Option 2 (phpMyAdmin): Import tab → choose this file → Go
-- ================================================================

CREATE DATABASE IF NOT EXISTS `estateflow_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `estateflow_db`;

-- ================================================================
-- TABLE 1: users
-- Used in: user_login, user_signup, verify_otp, forgot_password,
--          users.php, manage_jv, manage_outrate, manage_builders,
--          login_process, logout_all, settings
-- ================================================================
CREATE TABLE IF NOT EXISTS `users` (
  `id`            INT          NOT NULL AUTO_INCREMENT,
  `first_name`    VARCHAR(100) NOT NULL DEFAULT '',
  `last_name`     VARCHAR(100) NOT NULL DEFAULT '',
  `name`          VARCHAR(200) NOT NULL DEFAULT '',
  `email`         VARCHAR(150) NOT NULL,
  `password`      VARCHAR(255) NOT NULL,
  `phone`         VARCHAR(20)  DEFAULT NULL,
  `photo`         VARCHAR(255) DEFAULT NULL,
  `role`          VARCHAR(30)  NOT NULL DEFAULT 'user',
  `is_verified`   TINYINT(1)   NOT NULL DEFAULT 0,
  `otp_code`      VARCHAR(10)  DEFAULT NULL,
  `otp_expiry`    DATETIME     DEFAULT NULL,
  `session_token` VARCHAR(255) DEFAULT NULL,
  `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ================================================================
-- TABLE 2: admin
-- Used in: admin_login, admin_dashboard, settings,
--          send_otp, get_admin_id, webauthn_ajax
-- ================================================================
CREATE TABLE IF NOT EXISTS `admin` (
  `id`                 INT          NOT NULL AUTO_INCREMENT,
  `name`               VARCHAR(100) NOT NULL DEFAULT 'Admin',
  `email`              VARCHAR(150) NOT NULL,
  `password`           VARCHAR(255) NOT NULL,
  `photo`              VARCHAR(255) DEFAULT NULL,
  `biometric_enabled`  TINYINT(1)   NOT NULL DEFAULT 0,
  `webauthn_challenge` VARCHAR(255) DEFAULT NULL,
  `session_token`      VARCHAR(255) DEFAULT NULL,
  `created_at`         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admin_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ================================================================
-- TABLE 3: admin_otp
-- Used in: send_otp.php (admin 2FA login via email OTP)
-- ================================================================
CREATE TABLE IF NOT EXISTS `admin_otp` (
  `id`         INT         NOT NULL AUTO_INCREMENT,
  `admin_id`   INT         NOT NULL,
  `otp_code`   VARCHAR(10) NOT NULL,
  `otp_type`   VARCHAR(30) NOT NULL DEFAULT 'login',
  `expires_at` DATETIME    NOT NULL,
  `used`       TINYINT(1)  NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_adminotp_adminid` (`admin_id`),
  CONSTRAINT `fk_adminotp_admin`
    FOREIGN KEY (`admin_id`) REFERENCES `admin`(`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ================================================================
-- TABLE 4: admin_credentials  (WebAuthn / Fingerprint)
-- Used in: webauthn_ajax.php, settings.php
-- Supports multiple fingerprints per admin
-- ================================================================
CREATE TABLE IF NOT EXISTS `admin_credentials` (
  `id`            INT          NOT NULL AUTO_INCREMENT,
  `admin_id`      INT          NOT NULL,
  `credential_id` TEXT         NOT NULL,
  `public_key`    TEXT         DEFAULT NULL,
  `label`         VARCHAR(100) NOT NULL DEFAULT 'Fingerprint',
  `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_admincred_adminid` (`admin_id`),
  CONSTRAINT `fk_admincred_admin`
    FOREIGN KEY (`admin_id`) REFERENCES `admin`(`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ================================================================
-- TABLE 5: jv_lands
-- Used in: user_jv_lands.php, manage_jv.php, admin_dashboard.php
-- ================================================================
CREATE TABLE IF NOT EXISTS `jv_lands` (
  `id`           INT            NOT NULL AUTO_INCREMENT,
  `land_name`    VARCHAR(255)   NOT NULL,
  `location`     VARCHAR(255)   NOT NULL DEFAULT '',
  `builder`      VARCHAR(255)   NOT NULL DEFAULT '',
  `acres`        DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
  `deal_value`   VARCHAR(100)   NOT NULL DEFAULT '',
  `status`       VARCHAR(30)    NOT NULL DEFAULT 'Pending',
  `submitted_by` VARCHAR(200)   DEFAULT NULL,
  `user_id`      INT            DEFAULT NULL,
  `created_at`   TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_jv_userid`  (`user_id`),
  KEY `idx_jv_status`  (`status`),
  KEY `idx_jv_location`(`location`),
  CONSTRAINT `fk_jv_user`
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ================================================================
-- TABLE 6: outrate_lands
-- Used in: user_outrate_lands.php, manage_outrate.php,
--          admin_dashboard.php
-- ================================================================
CREATE TABLE IF NOT EXISTS `outrate_lands` (
  `id`             INT           NOT NULL AUTO_INCREMENT,
  `land_name`      VARCHAR(255)  NOT NULL,
  `location`       VARCHAR(255)  NOT NULL DEFAULT '',
  `owner_name`     VARCHAR(255)  NOT NULL DEFAULT '',
  `acres`          DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `expected_price` VARCHAR(100)  NOT NULL DEFAULT '',
  `status`         VARCHAR(30)   NOT NULL DEFAULT 'Pending',
  `submitted_by`   VARCHAR(200)  DEFAULT NULL,
  `user_id`        INT           DEFAULT NULL,
  `created_at`     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_outrate_userid`  (`user_id`),
  KEY `idx_outrate_status`  (`status`),
  KEY `idx_outrate_location`(`location`),
  CONSTRAINT `fk_outrate_user`
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ================================================================
-- TABLE 7: builders
-- Used in: user_builders.php, manage_builders.php,
--          admin_dashboard.php
-- ================================================================
CREATE TABLE IF NOT EXISTS `builders` (
  `id`             INT          NOT NULL AUTO_INCREMENT,
  `user_id`        INT          DEFAULT NULL,
  `builder_name`   VARCHAR(255) NOT NULL,
  `location`       VARCHAR(255) NOT NULL DEFAULT '',
  `contact_number` VARCHAR(20)  NOT NULL DEFAULT '',
  `email`          VARCHAR(150) DEFAULT NULL,
  `purpose_type`   VARCHAR(30)  NOT NULL DEFAULT '',
  `jv_type`        VARCHAR(50)  NOT NULL DEFAULT '',
  `status`         VARCHAR(30)  NOT NULL DEFAULT 'pending',
  `created_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_builders_userid` (`user_id`),
  KEY `idx_builders_status` (`status`),
  CONSTRAINT `fk_builders_user`
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- ================================================================
-- SAMPLE DATA
-- ================================================================

-- ── Admin ──────────────────────────────────────────────────────
-- Email    : estateflowofficial@gmail.com
-- Password : #Admin@estateflow
-- Hash generated via: hash.php → password_hash("#Admin@estateflow", PASSWORD_DEFAULT)
INSERT INTO `admin` (`name`, `email`, `password`, `biometric_enabled`) VALUES
('EstateFlow Admin', 'estateflowofficial@gmail.com',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 0);

-- NOTE: The above hash is a placeholder. After import, run hash.php
-- to generate correct hash and update:
-- UPDATE admin SET password='<new_hash>' WHERE email='estateflowofficial@gmail.com';

-- ── Sample Users ───────────────────────────────────────────────
-- Password for both: "password" (bcrypt test hash)
INSERT INTO `users` (`first_name`,`last_name`,`name`,`email`,`password`,`role`,`is_verified`) VALUES
('Ravi',  'Kumar',  'Ravi Kumar',   'ravi@gmail.com',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 1),
('Priya', 'Sharma', 'Priya Sharma', 'priya@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 1),
('Arjun', 'Reddy',  'Arjun Reddy',  'arjun@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 1);

-- ── Sample JV Lands ────────────────────────────────────────────
INSERT INTO `jv_lands` (`land_name`,`location`,`builder`,`acres`,`deal_value`,`status`,`submitted_by`,`user_id`) VALUES
('Sunshine Acres',       'Whitefield, Bengaluru',   'Prestige Group',    5.50, '2.5 Cr',  'Pending',  'ravi@gmail.com',  1),
('Green Valley Layout',  'Sarjapur Road, Bengaluru','Brigade Group',     3.00, '1.8 Cr',  'approved', 'priya@gmail.com', 2),
('Hilltop JV Land',      'Kanakapura, Bengaluru',   'Sobha Developers',  8.00, '4.2 Cr',  'Pending',  'ravi@gmail.com',  1),
('BTM Extension Plot',   'BTM Layout, Bengaluru',   'Godrej Properties', 2.25, '3.1 Cr',  'Rejected', 'arjun@gmail.com', 3),
('Hebbal Green Acres',   'Hebbal, Bengaluru',        'Puravankara',       6.00, '5.5 Cr',  'approved', 'priya@gmail.com', 2);

-- ── Sample Outrate Lands ───────────────────────────────────────
INSERT INTO `outrate_lands` (`land_name`,`location`,`owner_name`,`acres`,`expected_price`,`status`,`submitted_by`,`user_id`) VALUES
('MG Road Commercial',   'MG Road, Bengaluru',       'Suresh Reddy',  1.20, '8 Cr',    'Pending',  '1', 1),
('Electronic City Plot', 'Electronic City, Bengaluru','Ramesh Naidu', 2.50, '3.5 Cr',  'approved', '2', 2),
('Hebbal Residential',   'Hebbal, Bengaluru',         'Venkat Rao',   0.75, '1.2 Cr',  'Pending',  '1', 1),
('Sarjapur Main Road',   'Sarjapur, Bengaluru',       'Kiran Murthy', 1.80, '2.8 Cr',  'Rejected', '3', 3),
('Whitefield IT Parcel', 'Whitefield, Bengaluru',     'Deepa Nair',   3.40, '6.0 Cr',  'approved', '2', 2);

-- ── Sample Builders ────────────────────────────────────────────
INSERT INTO `builders` (`user_id`,`builder_name`,`location`,`contact_number`,`email`,`purpose_type`,`jv_type`,`status`) VALUES
(1, 'Prestige Constructions', 'Whitefield, Bengaluru',   '9876543210', 'prestige@example.com',  'JV',      'Villa',     'available'),
(2, 'Brigade Developers',     'Sarjapur, Bengaluru',     '9876543211', 'brigade@example.com',   'JV',      'Apartment', 'pending'),
(1, 'Sobha Builders',         'Kanakapura, Bengaluru',   '9876543212', 'sobha@example.com',     'Outrate', '',          'available'),
(2, 'Godrej Properties',      'Hebbal, Bengaluru',       '9876543213', 'godrej@example.com',    'JV',      'Layout',    'unavailable'),
(3, 'Puravankara Ltd',        'Electronic City, Bengaluru','9876543214','pura@example.com',     'Outrate', '',          'pending'),
(1, 'Salarpuria Sattva',      'Whitefield, Bengaluru',   '9876543215', 'sattva@example.com',    'JV',      'Apartment', 'available');


-- ================================================================
-- config/db.php — Update this in your project:
-- ================================================================
--
--  <?php
--  $conn = mysqli_connect("localhost","root","","estateflow_db");
--  if(!$conn){ die("Connection failed: ".mysqli_connect_error()); }
--
-- ================================================================
-- FULL TABLE SUMMARY
-- ================================================================
--  TABLE               ROWS  PURPOSE
--  users               3     All registered users (buyers/agents)
--  admin               1     Admin panel login
--  admin_otp           0     Admin 2FA OTP codes
--  admin_credentials   0     Fingerprint/WebAuthn credentials
--  jv_lands            5     Joint Venture land deals
--  outrate_lands       5     Outrate property submissions
--  builders            6     Builder/developer registrations
-- ================================================================
-- PASSWORDS (for testing)
-- ================================================================
--  Admin  : estateflowofficial@gmail.com / Update via hash.php
--  Users  : ravi@gmail.com / password
--           priya@gmail.com / password
--           arjun@gmail.com / password
--
--  To generate correct admin password:
--  1. Open hash.php in browser
--  2. Copy the hash output
--  3. Run: UPDATE admin SET password='<hash>'
--           WHERE email='estateflowofficial@gmail.com';
-- ================================================================
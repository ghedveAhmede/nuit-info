-- =====================================================================
-- LogWatch database schema
-- Compatible with MySQL 8 and MariaDB 10.4+ (XAMPP / WAMP).
--
-- Import order: schema.sql, then seed.sql.
-- Or run: php database/install.php
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS actions;
DROP TABLE IF EXISTS incident_logs;
DROP TABLE IF EXISTS incidents;
DROP TABLE IF EXISTS logs;
DROP TABLE IF EXISTS components;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- USERS: people who use LogWatch.
-- role decides what they may do (see app/Core/Auth.php).
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100) NOT NULL,
    email         VARCHAR(150) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('admin', 'operator', 'developer') NOT NULL DEFAULT 'operator',
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- COMPONENTS: servers, databases, services... that can produce errors.
-- ---------------------------------------------------------------------
CREATE TABLE components (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    type        ENUM('server', 'database', 'service', 'network', 'application', 'storage') NOT NULL,
    environment ENUM('production', 'staging', 'development') NOT NULL DEFAULT 'production',
    status      ENUM('operational', 'degraded', 'down', 'maintenance') NOT NULL DEFAULT 'operational',
    host        VARCHAR(150) NULL,
    description TEXT NULL,
    owner_id    INT UNSIGNED NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_components_name (name),
    KEY idx_components_status (status),
    CONSTRAINT fk_components_owner FOREIGN KEY (owner_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- LOGS: one recorded error or event.
--
-- fingerprint groups identical errors to detect recurrences:
--   SHA1(component_id + '|' + lower-case message with numbers replaced by '#')
-- It is computed in PHP by App\Services\LogFingerprint.
-- ---------------------------------------------------------------------
CREATE TABLE logs (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    component_id   INT UNSIGNED NOT NULL,
    severity       ENUM('debug', 'info', 'warning', 'error', 'critical') NOT NULL,
    status         ENUM('new', 'acknowledged', 'resolved') NOT NULL DEFAULT 'new',
    message        VARCHAR(500) NOT NULL,
    error_code     VARCHAR(60) NULL,
    details        TEXT NULL,          -- stack trace, raw output, context
    probable_cause TEXT NULL,          -- what the operator thinks caused it
    fingerprint    CHAR(40) NOT NULL,
    occurred_at    DATETIME NOT NULL,  -- when the error happened on the system
    created_by     INT UNSIGNED NULL,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_logs_occurred (occurred_at),
    KEY idx_logs_component_occurred (component_id, occurred_at),
    KEY idx_logs_severity_occurred (severity, occurred_at),
    KEY idx_logs_status (status),
    KEY idx_logs_fingerprint (fingerprint),
    CONSTRAINT fk_logs_component FOREIGN KEY (component_id) REFERENCES components (id) ON DELETE RESTRICT,
    CONSTRAINT fk_logs_creator FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- INCIDENTS: a problem being handled, grouping one or more logs.
-- ---------------------------------------------------------------------
CREATE TABLE incidents (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title        VARCHAR(150) NOT NULL,
    description  TEXT NULL,
    severity     ENUM('low', 'medium', 'high', 'critical') NOT NULL DEFAULT 'medium',
    status       ENUM('open', 'investigating', 'resolved', 'closed') NOT NULL DEFAULT 'open',
    component_id INT UNSIGNED NULL,     -- main component affected
    assigned_to  INT UNSIGNED NULL,     -- person responsible
    reported_by  INT UNSIGNED NULL,
    root_cause   TEXT NULL,             -- filled in when resolved
    opened_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resolved_at  DATETIME NULL,
    updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_incidents_status (status),
    KEY idx_incidents_opened (opened_at),
    CONSTRAINT fk_incidents_component FOREIGN KEY (component_id) REFERENCES components (id) ON DELETE SET NULL,
    CONSTRAINT fk_incidents_assignee FOREIGN KEY (assigned_to) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_incidents_reporter FOREIGN KEY (reported_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- INCIDENT_LOGS: many-to-many link between incidents and logs.
-- ---------------------------------------------------------------------
CREATE TABLE incident_logs (
    incident_id INT UNSIGNED NOT NULL,
    log_id      INT UNSIGNED NOT NULL,
    linked_by   INT UNSIGNED NULL,
    linked_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (incident_id, log_id),
    KEY idx_incident_logs_log (log_id),
    CONSTRAINT fk_incident_logs_incident FOREIGN KEY (incident_id) REFERENCES incidents (id) ON DELETE CASCADE,
    CONSTRAINT fk_incident_logs_log FOREIGN KEY (log_id) REFERENCES logs (id) ON DELETE CASCADE,
    CONSTRAINT fk_incident_logs_user FOREIGN KEY (linked_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- ACTIONS: the timeline of an incident (notes, investigations, fixes,
-- status changes, assignments).
-- ---------------------------------------------------------------------
CREATE TABLE actions (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    incident_id INT UNSIGNED NOT NULL,
    user_id     INT UNSIGNED NULL,
    type        ENUM('note', 'investigation', 'fix', 'status_change', 'assignment') NOT NULL,
    description TEXT NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_actions_incident (incident_id, created_at),
    CONSTRAINT fk_actions_incident FOREIGN KEY (incident_id) REFERENCES incidents (id) ON DELETE CASCADE,
    CONSTRAINT fk_actions_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Fraud Monitoring feature: schema additions
-- Run this against the existing voting_system database:
--   mysql -u root voting_system < fraud_monitoring_schema.sql

USE voting_system;

-- Records every security-relevant event (logins, votes) so the fraud
-- monitoring agent has something to analyze. Nothing in this table is
-- ever used to automatically block anything - it's read-only input
-- for the agent.
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_type VARCHAR(50) NOT NULL,        -- e.g. voter_login_success, voter_login_failed,
                                             --      admin_login_success, admin_login_failed, vote_cast
    actor_type ENUM('voter', 'admin', 'unknown') NOT NULL DEFAULT 'unknown',
    actor_id INT NULL,                      -- voters.id or admins.id, when known
    identifier VARCHAR(100) NULL,           -- voter_id / username as typed, even if login failed
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(255) NULL,
    details TEXT NULL,                      -- free-form JSON/context (position_id, candidate_id, etc.)
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_event_type (event_type),
    INDEX idx_actor (actor_type, actor_id),
    INDEX idx_ip (ip_address),
    INDEX idx_created_at (created_at)
);

-- Alerts raised by the Fraud Monitoring Assistant (ADK agent). Alerts are
-- purely informational/investigative - the agent only ever inserts rows
-- here, it never modifies voters, votes, or election data.
CREATE TABLE IF NOT EXISTS fraud_alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category VARCHAR(50) NOT NULL,          -- multiple_login_attempts, unusual_voting_pattern,
                                             -- unexpected_location, bot_activity, other
    severity ENUM('low', 'medium', 'high') NOT NULL DEFAULT 'medium',
    title VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,              -- agent's explanation of what it found and why
    evidence TEXT NULL,                     -- JSON snapshot of the underlying data points
    related_identifier VARCHAR(100) NULL,   -- voter_id / IP / username the alert is about, if any
    status ENUM('new', 'investigating', 'dismissed', 'resolved') NOT NULL DEFAULT 'new',
    reviewed_by INT NULL,                   -- admins.id
    reviewed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reviewed_by) REFERENCES admins(id) ON DELETE SET NULL,
    INDEX idx_status (status),
    INDEX idx_severity (severity),
    INDEX idx_created_at (created_at)
);

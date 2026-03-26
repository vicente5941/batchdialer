-- ============================================================
-- BATCH DIALER - SignalWire + PHP + MySQL
-- ============================================================

CREATE DATABASE IF NOT EXISTS batchdialer CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE batchdialer;

-- USUARIOS (admin y agentes)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'agent') DEFAULT 'agent',
    sip_username VARCHAR(100) NULL COMMENT 'Usuario SIP para softphone',
    sip_password VARCHAR(100) NULL COMMENT 'Password SIP para softphone',
    phone_number VARCHAR(20) NULL COMMENT 'Número de teléfono del agente',
    active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- CAMPAÑAS
CREATE TABLE campaigns (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    description TEXT NULL,
    status ENUM('active','paused','completed','draft') DEFAULT 'draft',
    dial_rate INT DEFAULT 1 COMMENT 'Llamadas simultáneas por agente',
    caller_id VARCHAR(20) NULL COMMENT 'Número saliente (SignalWire)',
    max_attempts INT DEFAULT 3,
    retry_delay INT DEFAULT 60 COMMENT 'Minutos entre reintentos',
    dial_timeout INT DEFAULT 30 COMMENT 'Segundos para esperar respuesta',
    created_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- LEADS
CREATE TABLE leads (
    id INT AUTO_INCREMENT PRIMARY KEY,
    campaign_id INT NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(150) NULL,
    company VARCHAR(150) NULL,
    notes TEXT NULL,
    status ENUM('pending','calling','contacted','no_answer','busy','callback','do_not_call','failed') DEFAULT 'pending',
    priority INT DEFAULT 5 COMMENT '1=alta, 10=baja',
    attempts INT DEFAULT 0,
    last_attempt_at TIMESTAMP NULL,
    callback_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE,
    INDEX idx_status (status),
    INDEX idx_campaign_status (campaign_id, status),
    INDEX idx_priority (priority)
) ENGINE=InnoDB;

-- LLAMADAS
CREATE TABLE calls (
    id INT AUTO_INCREMENT PRIMARY KEY,
    lead_id INT NOT NULL,
    campaign_id INT NOT NULL,
    agent_id INT NULL,
    signalwire_call_sid VARCHAR(100) NULL UNIQUE COMMENT 'SID de SignalWire',
    direction ENUM('outbound','inbound') DEFAULT 'outbound',
    status ENUM('initiated','ringing','answered','completed','failed','busy','no-answer','canceled') DEFAULT 'initiated',
    disposition ENUM('contacted','no_answer','busy','callback','do_not_call','voicemail','other') NULL,
    disposition_notes TEXT NULL,
    duration INT DEFAULT 0 COMMENT 'Duración en segundos',
    recording_url VARCHAR(500) NULL,
    caller_id VARCHAR(20) NULL,
    started_at TIMESTAMP NULL,
    answered_at TIMESTAMP NULL,
    ended_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE,
    FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE,
    FOREIGN KEY (agent_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_signalwire_sid (signalwire_call_sid),
    INDEX idx_agent_status (agent_id, status),
    INDEX idx_campaign (campaign_id)
) ENGINE=InnoDB;

-- SESIONES DE AGENTES
CREATE TABLE agent_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    agent_id INT NOT NULL UNIQUE,
    status ENUM('available','on_call','paused','offline') DEFAULT 'offline',
    campaign_id INT NULL COMMENT 'Campaña asignada actualmente',
    current_call_id INT NULL,
    current_lead_id INT NULL,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    logged_in_at TIMESTAMP NULL,
    FOREIGN KEY (agent_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- CALLBACKS
CREATE TABLE callbacks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    lead_id INT NOT NULL,
    agent_id INT NULL,
    campaign_id INT NOT NULL,
    scheduled_at TIMESTAMP NOT NULL,
    notes TEXT NULL,
    status ENUM('pending','completed','missed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE,
    FOREIGN KEY (agent_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE,
    INDEX idx_scheduled (scheduled_at, status)
) ENGINE=InnoDB;

-- NÚMEROS / DID
CREATE TABLE numbers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    phone_number VARCHAR(20) NOT NULL UNIQUE,
    friendly_name VARCHAR(100) NULL,
    campaign_id INT NULL,
    active TINYINT(1) DEFAULT 1,
    signalwire_sid VARCHAR(100) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- CAMPAÑA-AGENTE (asignaciones)
CREATE TABLE campaign_agents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    campaign_id INT NOT NULL,
    agent_id INT NOT NULL,
    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_assignment (campaign_id, agent_id),
    FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE,
    FOREIGN KEY (agent_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- WEBHOOK LOGS
CREATE TABLE webhook_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    call_sid VARCHAR(100) NULL,
    event_type VARCHAR(50) NULL,
    payload JSON NULL,
    processed TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_call_sid (call_sid)
) ENGINE=InnoDB;

-- CONFIGURACIÓN GLOBAL
CREATE TABLE settings (
    setting_key VARCHAR(100) PRIMARY KEY,
    setting_value TEXT NULL,
    description VARCHAR(255) NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Valores por defecto de configuración
INSERT INTO settings (setting_key, setting_value, description) VALUES
('ngrok_url', 'https://abc123.ngrok-free.app', 'URL pública de ngrok'),
('signalwire_project_id', '', 'SignalWire Project ID'),
('signalwire_api_token', '', 'SignalWire API Token'),
('signalwire_space_url', '', 'SignalWire Space URL (ej: yourspace.signalwire.com)'),
('dialer_interval', '10', 'Segundos entre ciclos del dialer automático'),
('max_concurrent_calls', '5', 'Máximo de llamadas simultáneas'),
('business_hours_start', '09:00', 'Hora inicio de marcado'),
('business_hours_end', '18:00', 'Hora fin de marcado');

-- Usuario administrador por defecto
-- Email: admin@batchdialer.local  |  Password: Admin123!
-- Para cambiar el password: UPDATE users SET password = PASSWORD_HASH WHERE id = 1;
INSERT INTO users (name, email, password, role) VALUES
('Administrador', 'admin@batchdialer.local', '$2y$10$TKh8H1.PfsDTlsm/5Tm5.uZDmQ2kOzIxLqRHwpWHaFXpMqQJ6gW2i', 'admin');
-- Agente de prueba
-- Email: agente@batchdialer.local  |  Password: Admin123!
INSERT INTO users (name, email, password, role, phone_number) VALUES
('Agente Demo', 'agente@batchdialer.local', '$2y$10$TKh8H1.PfsDTlsm/5Tm5.uZDmQ2kOzIxLqRHwpWHaFXpMqQJ6gW2i', 'agent', '+15551234567');

INSERT INTO agent_sessions (agent_id, status) VALUES (2, 'offline');

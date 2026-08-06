-- =====================================================================
-- OneVault — Unified Shareholder Services Portal
-- Relational Database Schema (MySQL / MariaDB dialect, for XAMPP)
-- =====================================================================
-- Import this file in phpMyAdmin (or via `mysql` CLI) into an empty
-- database called `onevault` BEFORE importing seed.sql.
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- 1. USERS  (Shareholders + Admins, one login for the whole portal)
-- ---------------------------------------------------------------------
CREATE TABLE users (
    user_id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name         VARCHAR(150)  NOT NULL,
    pan_or_client_id  VARCHAR(20)   NOT NULL UNIQUE,   -- single login identifier
    email             VARCHAR(150)  NOT NULL UNIQUE,
    phone             VARCHAR(15),
    password_hash     VARCHAR(255)  NOT NULL,
    mfa_secret        VARCHAR(255),                    -- TOTP secret, nullable if MFA off
    role              VARCHAR(20)   NOT NULL DEFAULT 'SHAREHOLDER',
    status            VARCHAR(20)   NOT NULL DEFAULT 'ACTIVE',
    created_at        TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_login_at     TIMESTAMP     NULL,
    CONSTRAINT chk_users_role CHECK (role IN ('SHAREHOLDER','COMPANY_ADMIN','SYSTEM_ADMIN','AUDITOR')),
    CONSTRAINT chk_users_status CHECK (status IN ('ACTIVE','LOCKED','DISABLED'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 2. COMPANIES  (master list of listed companies / issuers)
-- ---------------------------------------------------------------------
CREATE TABLE companies (
    company_id     BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name           VARCHAR(150) NOT NULL,
    sector         VARCHAR(100),
    isin           VARCHAR(12)  NOT NULL UNIQUE,
    rta_name       VARCHAR(150),               -- Registrar & Transfer Agent servicing this company
    exchange_name  VARCHAR(20),                -- e.g. NSE, BSE  (named exchange_name: EXCHANGE is a reserved word in MySQL 8)
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 3. COMPANY_LINKS  (maps a user's identity to their record at each company/RTA)
--    This is the join that makes "one password -> many companies" possible.
-- ---------------------------------------------------------------------
CREATE TABLE company_links (
    link_id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id           BIGINT UNSIGNED NOT NULL,
    company_id        BIGINT UNSIGNED NOT NULL,
    folio_no          VARCHAR(30),
    dp_id             VARCHAR(20),                 -- Depository Participant ID (demat)
    client_id_at_rta  VARCHAR(30),                 -- shareholder's ID in that RTA's own system
    linked_date       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_company_links (user_id, company_id),
    CONSTRAINT fk_cl_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_cl_company FOREIGN KEY (company_id) REFERENCES companies(company_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE INDEX idx_company_links_user ON company_links(user_id);
CREATE INDEX idx_company_links_company ON company_links(company_id);

-- ---------------------------------------------------------------------
-- 4. HOLDINGS  (current position per company link — 1:1 with company_links)
-- ---------------------------------------------------------------------
CREATE TABLE holdings (
    holding_id        BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    link_id           BIGINT UNSIGNED NOT NULL UNIQUE,
    quantity          DECIMAL(18,0) NOT NULL DEFAULT 0,
    avg_cost          DECIMAL(14,4) NOT NULL DEFAULT 0,
    current_price     DECIMAL(14,4) NOT NULL DEFAULT 0,
    is_pledged        TINYINT(1) NOT NULL DEFAULT 0,
    lock_in_until     DATE,
    last_price_update TIMESTAMP NULL,
    CONSTRAINT fk_h_link FOREIGN KEY (link_id) REFERENCES company_links(link_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 5. TRANSACTIONS  (ledger of buy/sell/transfer/transmission/bonus/split)
-- ---------------------------------------------------------------------
CREATE TABLE transactions (
    txn_id       BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    link_id      BIGINT UNSIGNED NOT NULL,
    txn_type     VARCHAR(20) NOT NULL,
    quantity     DECIMAL(18,0) NOT NULL,
    price        DECIMAL(14,4),
    txn_date     DATE NOT NULL,
    remarks      VARCHAR(255),
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_t_link FOREIGN KEY (link_id) REFERENCES company_links(link_id) ON DELETE CASCADE,
    CONSTRAINT chk_txn_type CHECK (txn_type IN ('BUY','SELL','TRANSFER_IN','TRANSFER_OUT','TRANSMISSION','BONUS','SPLIT'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE INDEX idx_txn_link_date ON transactions(link_id, txn_date);

-- ---------------------------------------------------------------------
-- 6. DIVIDENDS  (declared at company level, one row per declaration)
-- ---------------------------------------------------------------------
CREATE TABLE dividends (
    dividend_id      BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_id       BIGINT UNSIGNED NOT NULL,
    dividend_type    VARCHAR(20) NOT NULL DEFAULT 'FINAL',
    per_share_amount DECIMAL(10,4) NOT NULL,
    record_date      DATE NOT NULL,
    payment_date     DATE,
    announced_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_d_company FOREIGN KEY (company_id) REFERENCES companies(company_id) ON DELETE CASCADE,
    CONSTRAINT chk_dividend_type CHECK (dividend_type IN ('INTERIM','FINAL','SPECIAL'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 7. DIVIDEND_CREDITS  (per-shareholder payout derived from a dividend + holding)
-- ---------------------------------------------------------------------
CREATE TABLE dividend_credits (
    credit_id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    dividend_id       BIGINT UNSIGNED NOT NULL,
    link_id           BIGINT UNSIGNED NOT NULL,
    quantity_eligible DECIMAL(18,0) NOT NULL,
    gross_amount      DECIMAL(14,2) NOT NULL,
    tds_amount        DECIMAL(14,2) NOT NULL DEFAULT 0,
    net_amount        DECIMAL(14,2) NOT NULL,
    status            VARCHAR(15) NOT NULL DEFAULT 'PENDING',
    credited_date     DATE,
    UNIQUE KEY uq_dividend_credits (dividend_id, link_id),
    CONSTRAINT fk_dc_dividend FOREIGN KEY (dividend_id) REFERENCES dividends(dividend_id) ON DELETE CASCADE,
    CONSTRAINT fk_dc_link FOREIGN KEY (link_id) REFERENCES company_links(link_id) ON DELETE CASCADE,
    CONSTRAINT chk_dc_status CHECK (status IN ('PENDING','PAID','FAILED'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 8. CORPORATE_ACTIONS  (AGM/EGM, bonus, split, buyback, rights issue, etc.)
-- ---------------------------------------------------------------------
CREATE TABLE corporate_actions (
    action_id      BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_id     BIGINT UNSIGNED NOT NULL,
    action_type    VARCHAR(30) NOT NULL,
    description    VARCHAR(500),
    record_date    DATE,
    effective_date DATE,
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ca_company FOREIGN KEY (company_id) REFERENCES companies(company_id) ON DELETE CASCADE,
    CONSTRAINT chk_action_type CHECK (action_type IN ('AGM','EGM','BONUS','SPLIT','BUYBACK','RIGHTS_ISSUE','MERGER','OTHER'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 9. VOTING_RESOLUTIONS  (e-voting items, optionally tied to a corporate action)
-- ---------------------------------------------------------------------
CREATE TABLE voting_resolutions (
    resolution_id       BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_id          BIGINT UNSIGNED NOT NULL,
    corporate_action_id BIGINT UNSIGNED,
    resolution_text     VARCHAR(500) NOT NULL,
    voting_start        TIMESTAMP NOT NULL,
    voting_end          TIMESTAMP NOT NULL,
    status              VARCHAR(15) NOT NULL DEFAULT 'OPEN',
    CONSTRAINT fk_vr_company FOREIGN KEY (company_id) REFERENCES companies(company_id) ON DELETE CASCADE,
    CONSTRAINT fk_vr_action FOREIGN KEY (corporate_action_id) REFERENCES corporate_actions(action_id) ON DELETE SET NULL,
    CONSTRAINT chk_vr_status CHECK (status IN ('OPEN','CLOSED','WITHDRAWN'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 10. VOTES  (a shareholder's cast vote on a resolution — one per user/resolution)
-- ---------------------------------------------------------------------
CREATE TABLE votes (
    vote_id       BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id       BIGINT UNSIGNED NOT NULL,
    resolution_id BIGINT UNSIGNED NOT NULL,
    choice_value  VARCHAR(10) NOT NULL,   -- named choice_value: CHOICE reads oddly as bare column but is fine; kept distinct for clarity
    cast_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_votes (user_id, resolution_id),
    CONSTRAINT fk_v_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_v_resolution FOREIGN KEY (resolution_id) REFERENCES voting_resolutions(resolution_id) ON DELETE CASCADE,
    CONSTRAINT chk_v_choice CHECK (choice_value IN ('FOR','AGAINST','ABSTAIN'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 11. DOCUMENTS  (annual reports, notices, statements published per company)
-- ---------------------------------------------------------------------
CREATE TABLE documents (
    document_id     BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_id      BIGINT UNSIGNED NOT NULL,
    title           VARCHAR(200) NOT NULL,
    doc_type        VARCHAR(30) NOT NULL,
    file_url        VARCHAR(500) NOT NULL,
    published_date  DATE NOT NULL DEFAULT (CURRENT_DATE),
    CONSTRAINT fk_doc_company FOREIGN KEY (company_id) REFERENCES companies(company_id) ON DELETE CASCADE,
    CONSTRAINT chk_doc_type CHECK (doc_type IN ('ANNUAL_REPORT','AGM_NOTICE','DIVIDEND_STATEMENT','TAX_STATEMENT','OTHER'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 12. GRIEVANCES  (shareholder service requests / complaints, tracked to SLA)
-- ---------------------------------------------------------------------
CREATE TABLE grievances (
    grievance_id  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id       BIGINT UNSIGNED NOT NULL,
    company_id    BIGINT UNSIGNED,
    category      VARCHAR(40) NOT NULL,
    description   VARCHAR(1000) NOT NULL,
    status        VARCHAR(15) NOT NULL DEFAULT 'OPEN',
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    sla_due_date  DATE,
    resolved_at   TIMESTAMP NULL,
    CONSTRAINT fk_g_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_g_company FOREIGN KEY (company_id) REFERENCES companies(company_id) ON DELETE SET NULL,
    CONSTRAINT chk_g_category CHECK (category IN ('BANK_MANDATE','ADDRESS_CHANGE','NOMINEE_UPDATE','DIVIDEND_NOT_RECEIVED','OTHER')),
    CONSTRAINT chk_g_status CHECK (status IN ('OPEN','IN_PROGRESS','RESOLVED','CLOSED'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 12A. COMPANY_MESSAGES  (direct shareholder -> company contact, outside the
--      formal grievance/SLA workflow — e.g. a quick query to the IR desk)
-- ---------------------------------------------------------------------
CREATE TABLE company_messages (
    message_id      BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         BIGINT UNSIGNED NOT NULL,
    company_id      BIGINT UNSIGNED NOT NULL,
    subject         VARCHAR(200) NOT NULL,
    message_body    VARCHAR(2000) NOT NULL,
    reference_no    VARCHAR(20) NOT NULL UNIQUE,       -- e.g. MSG-482913
    delivery_status VARCHAR(15) NOT NULL DEFAULT 'DELIVERED',
    company_read_at TIMESTAMP NULL,                    -- set when the company admin opens it
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_cm_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_cm_company FOREIGN KEY (company_id) REFERENCES companies(company_id) ON DELETE CASCADE,
    CONSTRAINT chk_cm_status CHECK (delivery_status IN ('QUEUED','DELIVERED','FAILED'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE INDEX idx_company_messages_user ON company_messages(user_id);
CREATE INDEX idx_company_messages_company ON company_messages(company_id);

-- ---------------------------------------------------------------------
-- 13. NOTIFICATIONS  (alerts: dividend, AGM, voting deadline, KYC expiry,
--      company-message delivery/reply, grievance updates, etc.)
-- ---------------------------------------------------------------------
CREATE TABLE notifications (
    notification_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         BIGINT UNSIGNED NOT NULL,
    type            VARCHAR(30) NOT NULL,
    message         VARCHAR(300) NOT NULL,
    source_type     VARCHAR(30),
    source_id       BIGINT UNSIGNED,
    is_read         TINYINT(1) NOT NULL DEFAULT 0,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_n_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT chk_n_type CHECK (type IN ('DIVIDEND','AGM','VOTING_DEADLINE','KYC_EXPIRY','GRIEVANCE_UPDATE','COMPANY_MESSAGE','GENERAL'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 14. AUDIT_LOGS  (immutable trail for logins, votes, and data changes)
-- ---------------------------------------------------------------------
CREATE TABLE audit_logs (
    log_id       BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id      BIGINT UNSIGNED,
    action_type  VARCHAR(50) NOT NULL,       -- e.g. LOGIN, VOTE_CAST, PROFILE_UPDATE
    entity_type  VARCHAR(50),                -- e.g. 'votes', 'grievances'
    entity_id    BIGINT UNSIGNED,
    ip_address   VARCHAR(45),
    details      JSON,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_al_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE INDEX idx_audit_user_date ON audit_logs(user_id, created_at);

-- =====================================================================
-- Sample helper view: consolidated portfolio value per user
-- =====================================================================
CREATE VIEW v_user_portfolio AS
SELECT
    u.user_id,
    u.full_name,
    c.name           AS company_name,
    h.quantity,
    h.avg_cost,
    h.current_price,
    (h.quantity * h.current_price) AS current_value,
    (h.quantity * (h.current_price - h.avg_cost)) AS unrealized_gain
FROM users u
JOIN company_links cl ON cl.user_id = u.user_id
JOIN holdings h        ON h.link_id = cl.link_id
JOIN companies c        ON c.company_id = cl.company_id;

SET FOREIGN_KEY_CHECKS = 1;

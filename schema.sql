-- ================================================================
-- ReimburseApp — Full Production Schema v3
-- Run this file once: mysql -u root -p < schema.sql
-- ================================================================

CREATE DATABASE IF NOT EXISTS reimbursement_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE reimbursement_db;

-- ================================================================
-- TABLE: companies
-- Multi-tenant root. Every user/expense belongs to a company.
-- ================================================================
CREATE TABLE IF NOT EXISTS companies (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(150)  NOT NULL,
    country         VARCHAR(100)  NOT NULL DEFAULT '',
    currency        VARCHAR(10)   NOT NULL DEFAULT 'USD',   -- base currency
    logo_path       VARCHAR(255)  NULL,
    is_active       TINYINT(1)    NOT NULL DEFAULT 1,
    created_at      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ================================================================
-- TABLE: users
-- All roles live here. manager_id creates the hierarchy.
-- ================================================================
CREATE TABLE IF NOT EXISTS users (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_id      INT UNSIGNED  NOT NULL,
    name            VARCHAR(100)  NOT NULL,
    email           VARCHAR(150)  NOT NULL,
    password        VARCHAR(255)  NOT NULL,
    role            ENUM('admin','manager','finance','director','cfo','employee')
                                  NOT NULL DEFAULT 'employee',
    manager_id      INT UNSIGNED  NULL,
    department      VARCHAR(100)  NULL,
    is_active       TINYINT(1)    NOT NULL DEFAULT 1,
    last_login      TIMESTAMP     NULL,
    created_at      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_email_company (email, company_id),
    FOREIGN KEY fk_user_company  (company_id) REFERENCES companies(id) ON DELETE CASCADE,
    FOREIGN KEY fk_user_manager  (manager_id) REFERENCES users(id)     ON DELETE SET NULL
);

-- ================================================================
-- TABLE: categories
-- Expense categories with optional per-company max amounts.
-- ================================================================
CREATE TABLE IF NOT EXISTS categories (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_id      INT UNSIGNED  NULL,          -- NULL = global default
    name            VARCHAR(100)  NOT NULL,
    description     TEXT          NULL,
    max_amount      DECIMAL(12,2) NULL,
    is_active       TINYINT(1)    NOT NULL DEFAULT 1,

    FOREIGN KEY fk_cat_company (company_id) REFERENCES companies(id) ON DELETE CASCADE
);

-- ================================================================
-- TABLE: workflows
-- Approval workflow templates. Each company can have many.
-- ================================================================
CREATE TABLE IF NOT EXISTS workflows (
    id                      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_id              INT UNSIGNED  NOT NULL,
    name                    VARCHAR(100)  NOT NULL,
    description             TEXT          NULL,
    auto_approve_threshold  DECIMAL(5,2)  NOT NULL DEFAULT 60.00,
    is_active               TINYINT(1)    NOT NULL DEFAULT 1,
    created_by              INT UNSIGNED  NOT NULL,
    created_at              TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY fk_wf_company    (company_id) REFERENCES companies(id) ON DELETE CASCADE,
    FOREIGN KEY fk_wf_created_by (created_by) REFERENCES users(id)
);

-- ================================================================
-- TABLE: workflow_steps
-- Ordered steps inside a workflow. Each step = one approver level.
-- ================================================================
CREATE TABLE IF NOT EXISTS workflow_steps (
    id                      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    workflow_id             INT UNSIGNED  NOT NULL,
    step_order              TINYINT       NOT NULL,
    approver_role           ENUM('manager','finance','director','cfo') NOT NULL,
    approver_user_id        INT UNSIGNED  NULL,   -- specific user override
    is_auto_approve_trigger TINYINT(1)    NOT NULL DEFAULT 0,  -- CFO override flag

    FOREIGN KEY fk_step_workflow (workflow_id)       REFERENCES workflows(id)     ON DELETE CASCADE,
    FOREIGN KEY fk_step_user     (approver_user_id)  REFERENCES users(id)         ON DELETE SET NULL,
    UNIQUE KEY uq_step_order (workflow_id, step_order)
);

-- ================================================================
-- TABLE: approval_rules
-- Conditional rules evaluated before/after each approval step.
-- rule_type: 'percentage' | 'specific_approver' | 'hybrid'
-- ================================================================
CREATE TABLE IF NOT EXISTS approval_rules (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_id      INT UNSIGNED  NOT NULL,
    workflow_id     INT UNSIGNED  NULL,           -- NULL = applies to all workflows
    rule_type       ENUM('percentage','specific_approver','hybrid') NOT NULL,
    threshold_pct   DECIMAL(5,2)  NULL,           -- for percentage / hybrid
    trigger_user_id INT UNSIGNED  NULL,           -- for specific_approver / hybrid
    description     VARCHAR(255)  NULL,
    is_active       TINYINT(1)    NOT NULL DEFAULT 1,
    created_at      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY fk_rule_company  (company_id)      REFERENCES companies(id)  ON DELETE CASCADE,
    FOREIGN KEY fk_rule_workflow (workflow_id)      REFERENCES workflows(id)  ON DELETE CASCADE,
    FOREIGN KEY fk_rule_trigger  (trigger_user_id)  REFERENCES users(id)      ON DELETE SET NULL
);

-- ================================================================
-- TABLE: expenses
-- Core entity. One row per submitted expense.
-- ================================================================
CREATE TABLE IF NOT EXISTS expenses (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_id       INT UNSIGNED  NOT NULL,
    employee_id      INT UNSIGNED  NOT NULL,
    category_id      INT UNSIGNED  NOT NULL,
    workflow_id      INT UNSIGNED  NULL,
    amount           DECIMAL(12,2) NOT NULL,
    currency         VARCHAR(10)   NOT NULL DEFAULT 'USD',
    converted_amount DECIMAL(12,2) NULL,          -- in company base currency
    description      TEXT          NOT NULL,
    expense_date     DATE          NOT NULL,
    receipt_path     VARCHAR(255)  NULL,
    status           ENUM('pending','in_review','approved','rejected')
                                   NOT NULL DEFAULT 'pending',
    current_step     TINYINT       NOT NULL DEFAULT 1,
    is_duplicate     TINYINT(1)    NOT NULL DEFAULT 0,  -- fraud flag
    submitted_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_employee   (employee_id),
    INDEX idx_status     (status),
    INDEX idx_date       (expense_date),
    INDEX idx_company    (company_id),

    FOREIGN KEY fk_exp_company  (company_id)  REFERENCES companies(id)   ON DELETE CASCADE,
    FOREIGN KEY fk_exp_employee (employee_id) REFERENCES users(id),
    FOREIGN KEY fk_exp_category (category_id) REFERENCES categories(id),
    FOREIGN KEY fk_exp_workflow (workflow_id) REFERENCES workflows(id)    ON DELETE SET NULL
);

-- ================================================================
-- TABLE: approvals
-- One row per approver per expense. Tracks each decision.
-- ================================================================
CREATE TABLE IF NOT EXISTS approvals (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    expense_id       INT UNSIGNED  NOT NULL,
    workflow_step_id INT UNSIGNED  NOT NULL,
    approver_id      INT UNSIGNED  NOT NULL,
    action           ENUM('pending','approved','rejected','waiting') NOT NULL DEFAULT 'pending',
    comments         TEXT          NULL,
    acted_at         TIMESTAMP     NULL,
    created_at       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_approver_pending (approver_id, action),
    INDEX idx_expense_approvals (expense_id),

    FOREIGN KEY fk_appr_expense  (expense_id)       REFERENCES expenses(id)        ON DELETE CASCADE,
    FOREIGN KEY fk_appr_step     (workflow_step_id)  REFERENCES workflow_steps(id),
    FOREIGN KEY fk_appr_approver (approver_id)       REFERENCES users(id)
);

-- ================================================================
-- TABLE: approval_steps  (audit trail per step decision)
-- Immutable record of every approval action taken.
-- ================================================================
CREATE TABLE IF NOT EXISTS approval_steps (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    expense_id       INT UNSIGNED  NOT NULL,
    step_number      TINYINT       NOT NULL,
    approver_id      INT UNSIGNED  NOT NULL,
    approver_role    VARCHAR(50)   NOT NULL,
    action           ENUM('approved','rejected','escalated','auto_approved') NOT NULL,
    comments         TEXT          NULL,
    rule_triggered   VARCHAR(100)  NULL,   -- e.g. 'percentage_60', 'cfo_override'
    acted_at         TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_as_expense (expense_id),

    FOREIGN KEY fk_as_expense  (expense_id)  REFERENCES expenses(id) ON DELETE CASCADE,
    FOREIGN KEY fk_as_approver (approver_id) REFERENCES users(id)
);

-- ================================================================
-- TABLE: audit_logs
-- Immutable log of every action in the system.
-- ================================================================
CREATE TABLE IF NOT EXISTS audit_logs (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_id  INT UNSIGNED  NULL,
    user_id     INT UNSIGNED  NULL,
    action      VARCHAR(100)  NOT NULL,
    entity      VARCHAR(50)   NOT NULL,
    entity_id   INT UNSIGNED  NULL,
    detail      TEXT          NULL,
    ip_address  VARCHAR(45)   NULL,
    user_agent  VARCHAR(255)  NULL,
    created_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_al_user   (user_id),
    INDEX idx_al_entity (entity, entity_id),
    INDEX idx_al_time   (created_at),

    FOREIGN KEY fk_al_company (company_id) REFERENCES companies(id) ON DELETE SET NULL,
    FOREIGN KEY fk_al_user    (user_id)    REFERENCES users(id)      ON DELETE SET NULL
);

-- ================================================================
-- TABLE: login_attempts  (brute-force protection)
-- ================================================================
CREATE TABLE IF NOT EXISTS login_attempts (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ip_address   VARCHAR(45)  NOT NULL,
    email        VARCHAR(150) NOT NULL,
    attempted_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_la_ip_time (ip_address, attempted_at)
);

-- ================================================================
-- TABLE: currency_cache  (API response cache)
-- ================================================================
CREATE TABLE IF NOT EXISTS currency_cache (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    base        VARCHAR(10)  NOT NULL,
    rates_json  LONGTEXT     NOT NULL,
    fetched_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_base (base)
);

-- ================================================================
-- SEED DATA
-- ================================================================

-- Default company
INSERT IGNORE INTO companies (id, name, country, currency) VALUES
(1, 'Demo Company', 'United States', 'USD');

-- Global expense categories
INSERT IGNORE INTO categories (id, company_id, name, description, max_amount) VALUES
(1, NULL, 'Travel',          'Business travel expenses',              5000.00),
(2, NULL, 'Meals',           'Business meals and entertainment',       500.00),
(3, NULL, 'Office Supplies', 'Office and stationery supplies',         200.00),
(4, NULL, 'Software',        'Software licenses and subscriptions',   1000.00),
(5, NULL, 'Training',        'Training and certification costs',      2000.00),
(6, NULL, 'Other',           'Miscellaneous expenses',                1000.00);

-- Admin user seeded via setup.php (password hashed at runtime)
-- Run: http://localhost/reimbursement/setup.php

-- ================================================================
-- MIGRATION HELPER (safe upgrade from v1/v2)
-- Run this block if upgrading an existing database.
-- ================================================================
-- ALTER TABLE users     ADD COLUMN IF NOT EXISTS company_id INT UNSIGNED NOT NULL DEFAULT 1;
-- ALTER TABLE expenses  ADD COLUMN IF NOT EXISTS company_id INT UNSIGNED NOT NULL DEFAULT 1;
-- ALTER TABLE expenses  ADD COLUMN IF NOT EXISTS currency VARCHAR(10) NOT NULL DEFAULT 'USD';
-- ALTER TABLE expenses  ADD COLUMN IF NOT EXISTS converted_amount DECIMAL(12,2) NULL;
-- ALTER TABLE expenses  ADD COLUMN IF NOT EXISTS is_duplicate TINYINT(1) NOT NULL DEFAULT 0;
-- ALTER TABLE users     ADD COLUMN IF NOT EXISTS department VARCHAR(100) NULL;
-- ALTER TABLE workflows ADD COLUMN IF NOT EXISTS company_id INT UNSIGNED NOT NULL DEFAULT 1;
-- ALTER TABLE categories ADD COLUMN IF NOT EXISTS company_id INT UNSIGNED NULL;
-- RENAME TABLE audit_log TO audit_logs;

<?php
/**
 * Application configuration.
 *
 * Values are read from environment variables first (for production),
 * then fall back to the defaults below (for local development).
 *
 * For local dev: edit the defaults here.
 * For production: set environment variables in your server config.
 * See .env.example for all available variables.
 */

// ── Database ──────────────────────────────────────────────────
defined('DB_HOST') || define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
defined('DB_USER') || define('DB_USER', getenv('DB_USER') ?: 'root');
defined('DB_PASS') || define('DB_PASS', getenv('DB_PASS') ?: '');
defined('DB_NAME') || define('DB_NAME', getenv('DB_NAME') ?: 'reimbursement_db');

// ── Application ───────────────────────────────────────────────
// APP_URL: the path from web root to this project folder.
// e.g. '/reimbursement' if hosted at http://localhost/reimbursement/
// e.g. '' if hosted at http://localhost/ or https://yourdomain.com/
defined('APP_NAME')      || define('APP_NAME',      'ReimburseApp');
defined('APP_URL')       || define('APP_URL',        getenv('APP_URL') ?: '/reimbursement');
defined('BASE_CURRENCY') || define('BASE_CURRENCY',  getenv('BASE_CURRENCY') ?: 'USD');

// ── File Uploads ──────────────────────────────────────────────
defined('MAX_UPLOAD_MB') || define('MAX_UPLOAD_MB', 5);
defined('UPLOAD_DIR')    || define('UPLOAD_DIR',    dirname(__DIR__) . '/uploads/');

// ── Security ──────────────────────────────────────────────────
defined('SESSION_TIMEOUT')            || define('SESSION_TIMEOUT',            1800);  // 30 min
defined('DEFAULT_APPROVAL_THRESHOLD') || define('DEFAULT_APPROVAL_THRESHOLD', 60.0);  // 60%

<?php
/**
 * bootstrap.php — single entry point loaded by every page.
 *
 * Loads in order:
 *  1. App config (constants)
 *  2. DB connection
 *  3. PSR-4 autoloader (App\* namespace)
 *  4. Auth helpers (session, CSRF, role guards)
 */

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/app/autoload.php';
require_once __DIR__ . '/includes/auth_check.php';

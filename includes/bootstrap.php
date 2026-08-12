<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';
require_once BASE_PATH . '/config/database.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/payroll_functions.php';
require_once BASE_PATH . '/includes/finance_functions.php';
require_once BASE_PATH . '/includes/audit.php';

ensure_access_control_tables();
enforce_application_access();

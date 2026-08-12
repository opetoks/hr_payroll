<?php

declare(strict_types=1);

date_default_timezone_set('Africa/Lagos');

define('BASE_PATH', dirname(__DIR__));
define('APP_NAME', 'Office ERP Payroll');
define('APP_BASE_URL', rtrim((string) (getenv('PAYROLL_APP_BASE_URL') ?: '/payroll'), '/'));
define('APP_ENV', (string) (getenv('APP_ENV') ?: 'development'));
define('PAYROLL_ADMIN_KEY', (string) (getenv('PAYROLL_ADMIN_KEY') ?: 'Meg6#$8b?'));

define('DB_HOST', (string) (getenv('PAYROLL_DB_HOST') ?: '127.0.0.1'));
define('DB_NAME', (string) (getenv('PAYROLL_DB_NAME') ?: 'payroll'));
define('DB_USER', (string) (getenv('PAYROLL_DB_USER') ?: 'root'));
define('DB_PASS', (string) (getenv('PAYROLL_DB_PASS') ?: ''));

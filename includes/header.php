<?php

declare(strict_types=1);

$pageTitle = $pageTitle ?? APP_NAME;
$activeSection = $activeSection ?? 'dashboard';
$flash = get_flash();
$dbOnline = db_available();
$companyShortName = app_setting('company_short_name', 'Office ERP');
$brandTitle = app_setting('app_brand_title', 'Payroll Core');
$headerTagline = app_setting('app_header_tagline', 'Payroll Operations');
$companyName = app_setting('company_name', APP_NAME);
$loggedInUser = current_user();
$financeReady = finance_tables_ready();
$dashboardUrl = user_can('SELF_DASHBOARD_VIEW') && !user_can('PAY_WORKSPACE_VIEW') && !is_system_admin_user()
    ? url('staff/index.php')
    : url(default_home_path());
$canViewEmployees = user_can('HR_EMPLOYEE_VIEW') || user_can('PAY_WORKSPACE_VIEW') || is_system_admin_user();
$canManageEmployees = user_can('HR_EMPLOYEE_CREATE') || is_system_admin_user();
$canViewPayrollWorkspace = user_can('PAY_WORKSPACE_VIEW') || is_system_admin_user();
$canManagePayrollSetup = user_can('PAY_SETUP_MANAGE') || is_system_admin_user();
$canProcessPayroll = user_can('PAY_PROCESS') || user_can('PAY_APPROVE') || user_can('PAY_POST') || user_can('MGT_PAYROLL_APPROVE') || is_system_admin_user();
$canViewFinance = user_can('FIN_ACCOUNT_MANAGE') || user_can('FIN_BANK_MANAGE') || user_can('FIN_RULE_MANAGE') || user_can('FIN_JOURNAL_VIEW') || is_system_admin_user();
$canViewJournals = user_can('FIN_JOURNAL_VIEW') || user_can('AUDIT_VIEW') || is_system_admin_user();
$canViewStaffSelfService = user_can('SELF_DASHBOARD_VIEW');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | <?= e($companyName) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
</head>
<body>
<div class="app-shell">
    <aside class="app-sidebar">
        <div>
            <a class="brand" href="<?= e($dashboardUrl) ?>">
                <span class="brand-kicker"><?= e($companyShortName) ?></span>
                <strong><?= e($brandTitle) ?></strong>
            </a>
            <nav class="nav">
                <a class="<?= $activeSection === 'dashboard' ? 'active' : '' ?>" href="<?= e($dashboardUrl) ?>">Dashboard</a>
                <?php if ($canViewEmployees): ?>
                    <a class="<?= $activeSection === 'employees' ? 'active' : '' ?>" href="<?= e(url('hr/employees/index.php')) ?>">Employees</a>
                <?php endif; ?>
                <?php if ($canViewPayrollWorkspace): ?>
                    <a class="<?= $activeSection === 'payroll' ? 'active' : '' ?>" href="<?= e(url('payroll/index.php')) ?>">Payroll</a>
                    <a class="<?= $activeSection === 'process' ? 'active' : '' ?>" href="<?= e(url('payroll/process/index.php')) ?>">Process Runs</a>
                <?php endif; ?>
                <?php if ($canManagePayrollSetup): ?>
                    <a class="<?= $activeSection === 'setup' ? 'active' : '' ?>" href="<?= e(url('payroll/setup/index.php')) ?>">Configuration</a>
                <?php endif; ?>
                <?php if ($canProcessPayroll): ?>
                    <a class="<?= $activeSection === 'periods' ? 'active' : '' ?>" href="<?= e(url('payroll/periods/index.php')) ?>">Payroll Periods</a>
                <?php endif; ?>
                <?php if ($canViewFinance): ?>
                    <a class="<?= $activeSection === 'finance' ? 'active' : '' ?>" href="<?= e(url('finance/index.php')) ?>">Finance</a>
                <?php endif; ?>
                <?php if ($canViewJournals): ?>
                    <a class="<?= $activeSection === 'journals' ? 'active' : '' ?>" href="<?= e(url('finance/journals/index.php')) ?>">Journals</a>
                <?php endif; ?>
                <?php if ($canViewStaffSelfService): ?>
                    <a class="<?= $activeSection === 'staff_dashboard' ? 'active' : '' ?>" href="<?= e(url('staff/index.php')) ?>">My Dashboard</a>
                    <a class="<?= $activeSection === 'staff_payslips' ? 'active' : '' ?>" href="<?= e(url('staff/payslips/index.php')) ?>">My Payslips</a>
                <?php endif; ?>
                <?php if (is_system_admin_user()): ?>
                    <a class="<?= $activeSection === 'company' ? 'active' : '' ?>" href="<?= e(url('admin/company.php')) ?>">Company Settings</a>
                <?php endif; ?>
                <?php if (is_admin_session()): ?>
                    <a class="<?= $activeSection === 'install' ? 'active' : '' ?>" href="<?= e(url('database/install.php')) ?>">Install</a>
                    <a href="<?= e(url('admin/logout.php')) ?>">Admin Logout</a>
                <?php else: ?>
                    <a class="<?= $activeSection === 'admin_access' ? 'active' : '' ?>" href="<?= e(url('admin/access.php')) ?>">Admin Access</a>
                <?php endif; ?>
                <?php if (is_system_admin_user()): ?>
                    <a class="<?= $activeSection === 'user_access' ? 'active' : '' ?>" href="<?= e(url('admin/users.php')) ?>">User Access</a>
                <?php endif; ?>
            </nav>
        </div>

        <div class="sidebar-panel">
            <span class="status-dot <?= $dbOnline ? 'online' : 'offline' ?>"></span>
            <div>
                <div class="sidebar-label">Database</div>
                <strong><?= $dbOnline ? 'Connected' : 'Waiting for schema setup' ?></strong>
            </div>
        </div>
    </aside>

    <main class="app-main">
        <header class="page-header">
            <div>
                <p class="eyebrow"><?= e($headerTagline) ?></p>
                <h1><?= e($pageTitle) ?></h1>
            </div>
            <div class="header-actions">
                <?php if ($loggedInUser): ?>
                    <span class="badge good"><?= e(current_user_name()) ?></span>
                <?php elseif (has_any_user_accounts()): ?>
                    <a class="button button-secondary" href="<?= e(url('auth/login.php')) ?>">Login</a>
                <?php endif; ?>
                <?php if (!$dbOnline && is_admin_session()): ?>
                    <a class="button button-secondary" href="<?= e(url('database/install.php')) ?>">Install Database</a>
                <?php endif; ?>
                <?php if ($financeReady): ?>
                    <a class="button button-secondary" href="<?= e(url('finance/index.php')) ?>">Finance Setup</a>
                <?php endif; ?>
                <?php if (is_system_admin_user()): ?>
                    <a class="button button-secondary" href="<?= e(url('admin/company.php')) ?>">Company Settings</a>
                <?php endif; ?>
                <?php if ($canProcessPayroll): ?>
                    <a class="button button-secondary" href="<?= e(url('payroll/process/index.php')) ?>">Run Payroll</a>
                <?php endif; ?>
                <?php if ($canManageEmployees): ?>
                    <a class="button" href="<?= e(url('hr/employees/add.php')) ?>">Add Employee</a>
                <?php endif; ?>
                <?php if ($loggedInUser): ?>
                    <a class="button button-secondary" href="<?= e(url('auth/logout.php')) ?>">Logout</a>
                <?php endif; ?>
            </div>
        </header>

        <?php if ($flash): ?>
            <div class="flash flash-<?= e($flash['type']) ?>" data-flash>
                <span><?= e($flash['message']) ?></span>
                <button type="button" class="flash-close" data-dismiss-flash>&times;</button>
            </div>
        <?php endif; ?>

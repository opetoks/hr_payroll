<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

require_permission('PAY_WORKSPACE_VIEW', 'Only payroll workspace users can access the main operations dashboard.');

$pageTitle = 'Payroll Dashboard';
$activeSection = 'dashboard';
$canManageEmployees = user_can('HR_EMPLOYEE_CREATE') || is_system_admin_user();
$canViewEmployees = user_can('HR_EMPLOYEE_VIEW') || user_can('PAY_WORKSPACE_VIEW') || is_system_admin_user();
$canOpenPeriods = user_can('PAY_PERIOD_OPEN') || is_system_admin_user();
$canCalculatePayroll = user_can('PAY_PROCESS') || is_system_admin_user();
$canManageFinance = user_can('FIN_ACCOUNT_MANAGE') || user_can('FIN_BANK_MANAGE') || user_can('FIN_RULE_MANAGE') || is_system_admin_user();

$metrics = array(
    'employees' => table_count('employees'),
    'open_periods' => (int) db_value("SELECT COUNT(*) AS value FROM payroll_periods WHERE status IN ('OPEN', 'PROCESSING', 'CALCULATED', 'UNDER_REVIEW')"),
    'runs' => table_count('payroll_runs'),
    'latest_net' => (float) (db_value('SELECT total_net AS value FROM payroll_runs ORDER BY id DESC LIMIT 1') ?? 0),
    'journals' => table_count('journal_batches'),
);

$exceptions = payroll_exception_summary();
$periods = array_slice(fetch_payroll_periods(), 0, 6);
$runs = array_slice(fetch_payroll_runs(), 0, 6);

require BASE_PATH . '/includes/header.php';
?>

<section class="metric-grid">
    <div class="metric-card">
        <span class="card-label">Employees</span>
        <strong><?= e((string) $metrics['employees']) ?></strong>
        <p>Staff master records in the payroll database.</p>
    </div>
    <div class="metric-card">
        <span class="card-label">Open Periods</span>
        <strong><?= e((string) $metrics['open_periods']) ?></strong>
        <p>Payroll periods available for processing.</p>
    </div>
    <div class="metric-card">
        <span class="card-label">Latest Net Run</span>
        <strong><?= format_money((float) $metrics['latest_net']) ?></strong>
        <p>Most recent calculated payroll net value.</p>
    </div>
    <div class="metric-card">
        <span class="card-label">Journal Batches</span>
        <strong><?= e((string) $metrics['journals']) ?></strong>
        <p>Payroll-backed accounting batches available for audit and finance review.</p>
    </div>
</section>

<section class="two-column" style="margin-top: 18px;">
    <div class="panel">
        <div class="table-toolbar">
            <div>
                <p class="eyebrow">Quick Actions</p>
                <h2 class="card-title">Operations</h2>
            </div>
        </div>
        <div class="inline-list">
            <?php if (is_admin_session()): ?>
                <a class="button" href="<?= e(url('database/install.php')) ?>">Install Database</a>
            <?php endif; ?>
            <?php if ($canManageEmployees): ?>
                <a class="button button-secondary" href="<?= e(url('hr/employees/add.php')) ?>">Add Employee</a>
            <?php endif; ?>
            <?php if ($canViewEmployees): ?>
                <a class="button button-secondary" href="<?= e(url('hr/employees/index.php')) ?>">Employee Register</a>
            <?php endif; ?>
            <?php if ($canOpenPeriods): ?>
                <a class="button button-secondary" href="<?= e(url('payroll/periods/index.php')) ?>">Open Period</a>
            <?php endif; ?>
            <?php if ($canCalculatePayroll): ?>
                <a class="button button-secondary" href="<?= e(url('payroll/process/index.php')) ?>">Calculate Payroll</a>
            <?php endif; ?>
            <?php if ($canManageFinance): ?>
                <a class="button button-secondary" href="<?= e(url('finance/index.php')) ?>">Finance Setup</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="panel">
        <div class="table-toolbar">
            <div>
                <p class="eyebrow">Exceptions</p>
                <h2 class="card-title">Payroll readiness</h2>
            </div>
        </div>
        <div class="badge-row">
            <span class="badge <?= $exceptions['employees_without_salary'] > 0 ? 'warn' : 'good' ?>">No Salary: <?= e((string) $exceptions['employees_without_salary']) ?></span>
            <span class="badge <?= $exceptions['pension_eligible_without_scheme'] > 0 ? 'warn' : 'good' ?>">No Pension: <?= e((string) $exceptions['pension_eligible_without_scheme']) ?></span>
            <span class="badge <?= $exceptions['taxable_without_tax_profile'] > 0 ? 'warn' : 'good' ?>">No Tax: <?= e((string) $exceptions['taxable_without_tax_profile']) ?></span>
            <span class="badge <?= $exceptions['hmo_eligible_without_hmo'] > 0 ? 'warn' : 'good' ?>">No HMO: <?= e((string) $exceptions['hmo_eligible_without_hmo']) ?></span>
        </div>
        <?php if (is_system_admin_user()): ?>
            <div class="inline-list" style="margin-top: 14px;">
                <a class="button button-secondary" href="<?= e(url('admin/company.php')) ?>">Customize Company</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="two-column" style="margin-top: 18px;">
    <div class="table-panel">
        <div class="table-toolbar">
            <div>
                <p class="eyebrow">Payroll Periods</p>
                <h3 class="card-title">Latest periods</h3>
            </div>
        </div>
        <?php if (!$periods): ?>
            <div class="empty-state">No payroll periods have been created yet.</div>
        <?php else: ?>
            <table>
                <thead>
                <tr>
                    <th>Code</th>
                    <th>Start</th>
                    <th>End</th>
                    <th>Status</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($periods as $period): ?>
                    <tr>
                        <td><?= e($period['period_code']) ?></td>
                        <td><?= e($period['period_start']) ?></td>
                        <td><?= e($period['period_end']) ?></td>
                        <td><span class="badge <?= status_badge_class((string) $period['status']) ?>"><?= e($period['status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <div class="table-panel">
        <div class="table-toolbar">
            <div>
                <p class="eyebrow">Payroll Runs</p>
                <h3 class="card-title">Latest runs</h3>
            </div>
        </div>
        <?php if (!$runs): ?>
            <div class="empty-state">No payroll runs have been calculated yet.</div>
        <?php else: ?>
            <table>
                <thead>
                <tr>
                    <th>Period</th>
                    <th>Status</th>
                    <th>Net</th>
                    <th>Open</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($runs as $run): ?>
                    <tr>
                        <td><?= e($run['period_code']) ?> / #<?= e((string) $run['run_number']) ?></td>
                        <td><span class="badge <?= status_badge_class((string) $run['status']) ?>"><?= e($run['status']) ?></span></td>
                        <td><?= format_money((float) $run['total_net']) ?></td>
                        <td><a class="button button-secondary" href="<?= e(url('payroll/process/view.php?run_id=' . $run['id'])) ?>">Open</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</section>

<?php require BASE_PATH . '/includes/footer.php'; ?>

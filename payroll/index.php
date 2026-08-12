<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

require_permission('PAY_WORKSPACE_VIEW', 'Only payroll workspace users can access payroll operations.');

$pageTitle = 'Payroll';
$activeSection = 'payroll';
$canManageSetup = user_can('PAY_SETUP_MANAGE') || is_system_admin_user();
$canViewEmployees = user_can('HR_EMPLOYEE_VIEW') || user_can('PAY_WORKSPACE_VIEW') || is_system_admin_user();
$canOpenPeriods = user_can('PAY_PERIOD_OPEN') || is_system_admin_user();
$canProcessRuns = user_can('PAY_PROCESS') || user_can('PAY_APPROVE') || user_can('PAY_POST') || user_can('MGT_PAYROLL_APPROVE') || is_system_admin_user();

$summary = array(
    'periods' => table_count('payroll_periods'),
    'runs' => table_count('payroll_runs'),
    'components' => table_count('payroll_components'),
    'employees' => table_count('employees'),
);

$latestRuns = array_slice(fetch_payroll_runs(), 0, 5);

require BASE_PATH . '/includes/header.php';
?>

<section class="metric-grid">
    <div class="metric-card">
        <span class="card-label">Employees</span>
        <strong><?= e((string) $summary['employees']) ?></strong>
        <p>Employees available for payroll.</p>
    </div>
    <div class="metric-card">
        <span class="card-label">Components</span>
        <strong><?= e((string) $summary['components']) ?></strong>
        <p>Earnings and deductions configured.</p>
    </div>
    <div class="metric-card">
        <span class="card-label">Runs</span>
        <strong><?= e((string) $summary['runs']) ?></strong>
        <p>Calculated payroll runs in the system.</p>
    </div>
</section>

<section class="three-column" style="margin-top: 18px;">
    <article class="card">
        <p class="eyebrow">1. Configure</p>
        <h2 class="card-title">Statutory and earning setup</h2>
        <?php if ($canManageSetup): ?>
            <div class="inline-list">
                <a class="button button-secondary" href="<?= e(url('payroll/setup/components.php')) ?>">Components</a>
                <a class="button button-secondary" href="<?= e(url('payroll/setup/pension.php')) ?>">Pension</a>
                <a class="button button-secondary" href="<?= e(url('payroll/setup/tax.php')) ?>">Tax</a>
                <a class="button button-secondary" href="<?= e(url('payroll/setup/hmo.php')) ?>">HMO</a>
            </div>
        <?php else: ?>
            <div class="empty-state">Your role can view payroll operations but not change statutory configuration.</div>
        <?php endif; ?>
    </article>

    <article class="card">
        <p class="eyebrow">2. Prepare</p>
        <h2 class="card-title">Employee and period readiness</h2>
        <div class="inline-list">
            <?php if ($canViewEmployees): ?>
                <a class="button button-secondary" href="<?= e(url('hr/employees/index.php')) ?>">Employees</a>
            <?php endif; ?>
            <?php if ($canOpenPeriods): ?>
                <a class="button button-secondary" href="<?= e(url('payroll/periods/index.php')) ?>">Periods</a>
            <?php endif; ?>
        </div>
    </article>

    <article class="card">
        <p class="eyebrow">3. Process</p>
        <h2 class="card-title">Calculate, review, approve</h2>
        <?php if ($canProcessRuns): ?>
            <div class="inline-list">
                <a class="button button-secondary" href="<?= e(url('payroll/process/index.php')) ?>">Open Process Runs</a>
            </div>
        <?php else: ?>
            <div class="empty-state">Your role does not have payroll processing access.</div>
        <?php endif; ?>
    </article>
</section>

<section class="table-panel" style="margin-top: 18px;">
    <div class="table-toolbar">
        <div>
            <p class="eyebrow">Recent Runs</p>
            <h3 class="card-title">Latest payroll processing activity</h3>
        </div>
    </div>

    <?php if (!$latestRuns): ?>
        <div class="empty-state">No payroll runs have been calculated yet.</div>
    <?php else: ?>
        <table>
            <thead>
            <tr>
                <th>Run</th>
                <th>Period</th>
                <th>Status</th>
                <th>Gross</th>
                <th>Net</th>
                <th>Action</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($latestRuns as $run): ?>
                <tr>
                    <td>#<?= e((string) $run['run_number']) ?></td>
                    <td><?= e($run['period_code']) ?></td>
                    <td><span class="badge <?= status_badge_class((string) $run['status']) ?>"><?= e($run['status']) ?></span></td>
                    <td><?= format_money((float) $run['total_gross']) ?></td>
                    <td><?= format_money((float) $run['total_net']) ?></td>
                    <td><a class="button button-secondary" href="<?= e(url('payroll/process/view.php?run_id=' . $run['id'])) ?>">Open</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<?php require BASE_PATH . '/includes/footer.php'; ?>

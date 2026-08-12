<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

require_permission('SELF_DASHBOARD_VIEW', 'Your account does not have staff self-service access.');

$pageTitle = 'My Dashboard';
$activeSection = 'staff_dashboard';
$employee = current_user_employee();
$payslips = $employee ? array_slice(fetch_employee_payroll_history((int) $employee['id']), 0, 6) : array();

require BASE_PATH . '/includes/header.php';
?>

<?php if (!$employee): ?>
    <div class="flash flash-error">
        <span>Your staff login is not linked to an employee record yet. Please contact HR or payroll administration.</span>
    </div>
<?php else: ?>
    <section class="metric-grid">
        <div class="metric-card">
            <span class="card-label">Employee Code</span>
            <strong><?= e($employee['employee_code']) ?></strong>
            <p>Your payroll record reference.</p>
        </div>
        <div class="metric-card">
            <span class="card-label">Staff Number</span>
            <strong><?= e($employee['staff_number']) ?></strong>
            <p>Your staff identity on the payroll platform.</p>
        </div>
        <div class="metric-card">
            <span class="card-label">Employment Type</span>
            <strong><?= e($employee['employment_type']) ?></strong>
            <p>Current status: <?= e($employee['employee_status']) ?>.</p>
        </div>
        <div class="metric-card">
            <span class="card-label">Pension Class</span>
            <strong><?= e($employee['pension_classification']) ?></strong>
            <p>Used for pension and statutory calculation rules.</p>
        </div>
    </section>

    <section class="two-column" style="margin-top: 18px;">
        <div class="panel">
            <p class="eyebrow">Self Service</p>
            <h2 class="card-title">What you can do here</h2>
            <div class="split-note">
                <strong>View and print payslips</strong>
                <span class="muted">Open any processed payroll period tied to your employee record and print it.</span>
            </div>
            <div class="split-note">
                <strong>Check statutory profile visibility</strong>
                <span class="muted">See how your pension class, payroll status, and recent runs appear in the system.</span>
            </div>
            <div class="split-note">
                <strong>Use HR/Payroll support path</strong>
                <span class="muted">If any figure looks wrong, raise it with HR, payroll, finance, or management approval chain.</span>
            </div>
            <div class="inline-list" style="margin-top: 14px;">
                <a class="button" href="<?= e(url('staff/payslips/index.php')) ?>">Open My Payslips</a>
            </div>
        </div>

        <div class="panel">
            <p class="eyebrow">Access Scope</p>
            <h3 class="card-title">What staff cannot see</h3>
            <div class="split-note">
                <strong>No payroll workspace</strong>
                <span class="muted">Staff self-service users cannot run payroll, change statutory setup, or manage employees.</span>
            </div>
            <div class="split-note">
                <strong>No journals or finance setup</strong>
                <span class="muted">Chart of accounts, banks, posting rules, journals, and audit controls remain with admin, finance, and audit users.</span>
            </div>
            <div class="split-note">
                <strong>Own records only</strong>
                <span class="muted">Payslips and payroll history are restricted to the employee record linked to this login.</span>
            </div>
        </div>
    </section>

    <section class="table-panel" style="margin-top: 18px;">
        <div class="table-toolbar">
            <div>
                <p class="eyebrow">Recent Payslips</p>
                <h3 class="card-title">Latest payroll periods</h3>
            </div>
        </div>

        <?php if (!$payslips): ?>
            <div class="empty-state">No processed payslips are available for your account yet.</div>
        <?php else: ?>
            <table>
                <thead>
                <tr>
                    <th>Period</th>
                    <th>Pay Date</th>
                    <th>Status</th>
                    <th>Gross</th>
                    <th>Net</th>
                    <th>Action</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($payslips as $payslip): ?>
                    <tr>
                        <td><?= e($payslip['period_code']) ?> / #<?= e((string) $payslip['run_number']) ?></td>
                        <td><?= e($payslip['pay_date']) ?></td>
                        <td><span class="badge <?= status_badge_class((string) $payslip['run_status']) ?>"><?= e($payslip['run_status']) ?></span></td>
                        <td><?= format_money((float) $payslip['gross_salary']) ?></td>
                        <td><?= format_money((float) $payslip['net_salary']) ?></td>
                        <td><a class="button button-secondary" href="<?= e(url('staff/payslips/view.php?item_id=' . $payslip['id'])) ?>">Open</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php require BASE_PATH . '/includes/footer.php'; ?>

<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';

require_permission('SELF_PAYSLIP_VIEW', 'Your account does not have staff payslip access.');

$pageTitle = 'My Payslips';
$activeSection = 'staff_payslips';
$employee = current_user_employee();
$payslips = $employee ? fetch_employee_payroll_history((int) $employee['id']) : array();

require BASE_PATH . '/includes/header.php';
?>

<?php if (!$employee): ?>
    <div class="flash flash-error">
        <span>Your staff login is not linked to an employee record yet. Please contact HR or payroll administration.</span>
    </div>
<?php else: ?>
    <section class="table-panel">
        <div class="table-toolbar">
            <div>
                <p class="eyebrow">Payslip Archive</p>
                <h2 class="card-title"><?= e(employee_full_name($employee)) ?></h2>
            </div>
        </div>

        <?php if (!$payslips): ?>
            <div class="empty-state">No payslips are available yet.</div>
        <?php else: ?>
            <table>
                <thead>
                <tr>
                    <th>Period</th>
                    <th>Pay Date</th>
                    <th>Gross</th>
                    <th>Deductions</th>
                    <th>Net</th>
                    <th>Print</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($payslips as $payslip): ?>
                    <tr>
                        <td><?= e($payslip['period_code']) ?> / #<?= e((string) $payslip['run_number']) ?></td>
                        <td><?= e($payslip['pay_date']) ?></td>
                        <td><?= format_money((float) $payslip['gross_salary']) ?></td>
                        <td><?= format_money((float) $payslip['total_deductions']) ?></td>
                        <td><?= format_money((float) $payslip['net_salary']) ?></td>
                        <td><a class="button button-secondary" href="<?= e(url('staff/payslips/view.php?item_id=' . $payslip['id'])) ?>">Print Payslip</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php require BASE_PATH . '/includes/footer.php'; ?>

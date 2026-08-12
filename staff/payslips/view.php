<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';

require_permission('SELF_PAYSLIP_VIEW', 'Your account does not have staff payslip access.');

$pageTitle = 'Payslip';
$activeSection = 'staff_payslips';
$employee = current_user_employee();
$itemId = integer_query_string('item_id');
$item = $itemId > 0 ? fetch_payroll_item($itemId) : false;
$details = $item ? fetch_payroll_item_details((int) $item['id']) : array();

if (!$employee || !$item || (int) $item['employee_id'] !== (int) $employee['id']) {
    set_flash('error', 'The selected payslip is not available for your account.');
    redirect('staff/payslips/index.php');
}

require BASE_PATH . '/includes/header.php';
?>

<section class="two-column">
    <div class="panel">
        <p class="eyebrow">Employee</p>
        <h2 class="card-title"><?= e(employee_full_name($item)) ?></h2>
        <table>
            <tbody>
            <tr>
                <th>Employee Code</th>
                <td><?= e($item['employee_code']) ?></td>
            </tr>
            <tr>
                <th>Staff Number</th>
                <td><?= e($item['staff_number']) ?></td>
            </tr>
            <tr>
                <th>Period</th>
                <td><?= e($item['period_code']) ?></td>
            </tr>
            <tr>
                <th>Pay Date</th>
                <td><?= e($item['pay_date']) ?></td>
            </tr>
            </tbody>
        </table>
    </div>

    <div class="panel">
        <p class="eyebrow">Payroll Summary</p>
        <h3 class="card-title">Payslip totals</h3>
        <table>
            <tbody>
            <tr>
                <th>Gross Salary</th>
                <td><?= format_money((float) $item['gross_salary']) ?></td>
            </tr>
            <tr>
                <th>Total Deductions</th>
                <td><?= format_money((float) $item['total_deductions']) ?></td>
            </tr>
            <tr>
                <th>Net Salary</th>
                <td><?= format_money((float) $item['net_salary']) ?></td>
            </tr>
            <tr>
                <th>Status</th>
                <td><span class="badge <?= status_badge_class((string) $item['run_status']) ?>"><?= e($item['run_status']) ?></span></td>
            </tr>
            </tbody>
        </table>
        <div class="inline-list" style="margin-top: 16px;">
            <button type="button" class="button" onclick="window.print()">Print this payslip</button>
            <a class="button button-secondary" href="<?= e(url('staff/payslips/index.php')) ?>">Back to payslips</a>
        </div>
    </div>
</section>

<section class="table-panel" style="margin-top: 18px;">
    <div class="table-toolbar">
        <div>
            <p class="eyebrow">Payslip Breakdown</p>
            <h3 class="card-title">Earnings and deductions</h3>
        </div>
    </div>

    <?php if (!$details): ?>
        <div class="empty-state">No detailed lines are available for this payslip.</div>
    <?php else: ?>
        <table>
            <thead>
            <tr>
                <th>Type</th>
                <th>Description</th>
                <th>Basis</th>
                <th>Amount</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($details as $detail): ?>
                <tr>
                    <td><span class="badge <?= $detail['component_type'] === 'EARNING' ? 'good' : 'warn' ?>"><?= e($detail['component_type']) ?></span></td>
                    <td><?= e($detail['description']) ?></td>
                    <td><?= e((string) ($detail['calculation_basis'] ?? '')) ?></td>
                    <td><?= format_money((float) $detail['amount']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<?php require BASE_PATH . '/includes/footer.php'; ?>

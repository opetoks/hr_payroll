<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';

require_permission('HR_EMPLOYEE_VIEW', 'Only HR, payroll, or system administration users can view employee records.');

$pageTitle = 'Employees';
$activeSection = 'employees';
$employees = array();
$queryError = null;
$canManagePayrollSetup = user_can('PAY_SETUP_MANAGE') || is_system_admin_user();

try {
    $employees = db_select(
        'SELECT
            e.id,
            e.employee_code,
            e.staff_number,
            e.surname,
            e.first_name,
            e.middle_name,
            e.employment_type,
            e.employee_status,
            e.pension_classification,
            e.taxable,
            e.hmo_eligible,
            e.created_at,
            EXISTS(
                SELECT 1
                FROM employee_pension ep
                WHERE ep.employee_id = e.id
            ) AS has_pension_profile,
            EXISTS(
                SELECT 1
                FROM employee_tax_profiles etp
                WHERE etp.employee_id = e.id
            ) AS has_tax_profile,
            EXISTS(
                SELECT 1
                FROM employee_hmo eh
                WHERE eh.employee_id = e.id
            ) AS has_hmo_profile,
            (
                SELECT amount
                FROM employee_salary_history esh
                WHERE esh.employee_id = e.id
                ORDER BY esh.effective_from DESC, esh.id DESC
                LIMIT 1
            ) AS latest_basic_salary
        FROM employees e
        ORDER BY e.id DESC
        LIMIT 50'
    );
} catch (Throwable $exception) {
    $queryError = $exception->getMessage();
}

require BASE_PATH . '/includes/header.php';
?>

<section class="table-panel">
    <div class="table-toolbar">
        <div>
            <p class="eyebrow">HR Foundation</p>
            <h2 class="card-title">Employee master records</h2>
        </div>
        <a class="button" href="<?= e(url('hr/employees/add.php')) ?>">New employee</a>
    </div>

    <?php if ($queryError): ?>
        <div class="empty-state">
            The employee table is not available yet. Apply [database/schema.sql](/C:/xampp/htdocs/payroll/database/schema.sql)
            and [database/seed_reference_data.sql](/C:/xampp/htdocs/payroll/database/seed_reference_data.sql), then reload this page.
        </div>
    <?php elseif (!$employees): ?>
        <div class="empty-state">
            No employees have been captured yet. Start with the first staff record and include the right pension classification.
        </div>
    <?php else: ?>
        <table>
            <thead>
            <tr>
                <th>Employee</th>
                <th>Employment</th>
                <th>Pension Class</th>
                <th>Setup</th>
                <th>Latest Basic</th>
                <th>Action</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($employees as $employee): ?>
                <tr>
                    <td>
                        <strong><?= e(trim($employee['surname'] . ' ' . $employee['first_name'] . ' ' . $employee['middle_name'])) ?></strong><br>
                        <span class="muted"><?= e($employee['employee_code']) ?> / <?= e($employee['staff_number']) ?></span>
                    </td>
                    <td>
                        <?= e($employee['employment_type']) ?><br>
                        <span class="muted"><?= e($employee['employee_status']) ?></span>
                    </td>
                    <td><?= e($employee['pension_classification']) ?></td>
                    <td>
                        <div class="badge-row">
                            <span class="badge <?= (int) $employee['has_pension_profile'] === 1 ? 'good' : 'warn' ?>">Pension</span>
                            <span class="badge <?= (int) $employee['has_tax_profile'] === 1 ? 'good' : 'warn' ?>">Tax</span>
                            <span class="badge <?= (int) $employee['has_hmo_profile'] === 1 ? 'good' : 'warn' ?>">HMO</span>
                        </div>
                    </td>
                    <td><?= format_money((float) ($employee['latest_basic_salary'] ?? 0)) ?></td>
                    <td>
                        <?php if ($canManagePayrollSetup): ?>
                            <a class="button button-secondary" href="<?= e(url('hr/employees/payroll_setup.php?employee_id=' . $employee['id'])) ?>">Payroll Setup</a>
                        <?php else: ?>
                            <span class="muted">View only</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<?php require BASE_PATH . '/includes/footer.php'; ?>

<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

require_system_admin_user();

$pageTitle = 'User Access';
$activeSection = 'user_access';
$errors = array();
$roleScopeMap = array(
    'SYS_ADMIN' => 'Full system control including installer, company setup, users, payroll, finance, and audit visibility.',
    'HR_OFFICER' => 'Employee records and HR maintenance.',
    'PAYROLL_OFFICER' => 'Payroll setup, period opening, and payroll calculation.',
    'PAYROLL_SUPERVISOR' => 'Payroll review and approval oversight.',
    'FINANCE_OFFICER' => 'Finance setup, payroll posting, and journals.',
    'MANAGEMENT_APPROVER' => 'High-level payroll approval view.',
    'INTERNAL_AUDITOR' => 'Read-only payroll and journal review for audit.',
    'STAFF_SELF_SERVICE' => 'Own dashboard and own payslips only.',
);

if (is_post()) {
    if (!verify_csrf()) {
        $errors[] = 'Your session token is invalid. Refresh the page and try again.';
    }

    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $username = trim((string) ($_POST['username'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $roleId = (int) ($_POST['role_id'] ?? 0);
    $employeeId = (int) ($_POST['employee_id'] ?? 0);

    if ($fullName === '' || $username === '' || $password === '' || $roleId <= 0) {
        $errors[] = 'Full name, username, password, and role are required.';
    }

    if (!$errors) {
        try {
            $userId = create_user_account($fullName, $username, $password, $email !== '' ? $email : null, $roleId);
            if ($employeeId > 0) {
                link_user_to_employee($userId, $employeeId);
            }
            set_flash('success', 'User account created successfully.');
            redirect('admin/users.php');
        } catch (Throwable $exception) {
            $errors[] = 'Unable to create the user account: ' . $exception->getMessage();
        }
    }
}

$roles = fetch_roles();
$employees = table_exists('employees')
    ? db_select(
        'SELECT id, employee_code, staff_number, surname, first_name, middle_name
         FROM employees
         ORDER BY surname ASC, first_name ASC'
    )
    : array();
$employeeLinksReady = table_exists('user_employee_links');
$users = table_exists('users')
    ? db_select(
        $employeeLinksReady
            ? 'SELECT
                u.*,
                (
                    SELECT GROUP_CONCAT(r2.role_name ORDER BY r2.role_name SEPARATOR ", ")
                    FROM user_roles ur2
                    INNER JOIN roles r2 ON r2.id = ur2.role_id
                    WHERE ur2.user_id = u.id
                ) AS role_names,
                e.employee_code,
                e.staff_number,
                e.surname,
                e.first_name,
                e.middle_name
             FROM users u
             LEFT JOIN user_employee_links uel ON uel.user_id = u.id
             LEFT JOIN employees e ON e.id = uel.employee_id
             ORDER BY u.full_name ASC'
            : 'SELECT
                u.*,
                (
                    SELECT GROUP_CONCAT(r2.role_name ORDER BY r2.role_name SEPARATOR ", ")
                    FROM user_roles ur2
                    INNER JOIN roles r2 ON r2.id = ur2.role_id
                    WHERE ur2.user_id = u.id
                ) AS role_names,
                NULL AS employee_code,
                NULL AS staff_number,
                NULL AS surname,
                NULL AS first_name,
                NULL AS middle_name
             FROM users u
             ORDER BY u.full_name ASC'
    )
    : array();

require BASE_PATH . '/includes/header.php';
?>

<section class="two-column">
    <div class="form-panel">
        <p class="eyebrow">Access Control</p>
        <h2 class="card-title">Create a user account</h2>

        <?php if ($errors): ?>
            <div class="flash flash-error">
                <span><?= e(implode(' ', $errors)) ?></span>
            </div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
            <div class="form-grid">
                <div class="field">
                    <label for="full_name">Full Name</label>
                    <input id="full_name" name="full_name" value="<?= e((string) old('full_name')) ?>" required>
                </div>
                <div class="field">
                    <label for="username">Username</label>
                    <input id="username" name="username" value="<?= e((string) old('username')) ?>" required>
                </div>
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" value="<?= e((string) old('email')) ?>">
                </div>
                <div class="field">
                    <label for="role_id">Role</label>
                    <select id="role_id" name="role_id" required>
                        <option value="">Select role</option>
                        <?php foreach ($roles as $role): ?>
                            <option value="<?= e((string) $role['id']) ?>" <?= (int) old('role_id') === (int) $role['id'] ? 'selected' : '' ?>>
                                <?= e($role['role_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <input id="password" type="password" name="password" required>
                </div>
                <div class="field">
                    <label for="employee_id">Linked Employee Record</label>
                    <select id="employee_id" name="employee_id">
                        <option value="">Optional: link to employee</option>
                        <?php foreach ($employees as $employee): ?>
                            <option value="<?= e((string) $employee['id']) ?>" <?= (int) old('employee_id') === (int) $employee['id'] ? 'selected' : '' ?>>
                                <?= e(trim($employee['surname'] . ' ' . $employee['first_name'] . ' ' . $employee['middle_name']) . ' | ' . $employee['employee_code'] . ' / ' . $employee['staff_number']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small>Use this for staff self-service accounts so they can access only their own payslips.</small>
                </div>
            </div>
            <button type="submit">Create user</button>
        </form>
    </div>

    <div class="panel">
        <p class="eyebrow">Access Design</p>
        <h3 class="card-title">Recommended use</h3>
        <div class="split-note">
            <strong>System Administrator</strong>
            <span class="muted">Controls company settings, users, chart of accounts, banks, and posting rules.</span>
        </div>
        <div class="split-note">
            <strong>Payroll Officer</strong>
            <span class="muted">Runs payroll processing and reviews payroll outputs.</span>
        </div>
        <div class="split-note">
            <strong>Finance Officer / Auditor</strong>
            <span class="muted">Reviews journals, liabilities, and payroll-backed bookkeeping records.</span>
        </div>
        <div class="split-note">
            <strong>Staff Self Service</strong>
            <span class="muted">Views only personal dashboard and personal payslips after employee linkage.</span>
        </div>
    </div>
</section>

<section class="table-panel" style="margin-top: 18px;">
    <div class="table-toolbar">
        <div>
            <p class="eyebrow">Role Model</p>
            <h3 class="card-title">Who sees what</h3>
        </div>
    </div>
    <table>
        <thead>
        <tr>
            <th>Role</th>
            <th>Scope</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($roles as $role): ?>
            <tr>
                <td><?= e($role['role_name']) ?></td>
                <td><?= e($roleScopeMap[$role['role_code']] ?? 'Defined by granted permissions.') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>

<section class="table-panel" style="margin-top: 18px;">
    <div class="table-toolbar">
        <div>
            <p class="eyebrow">Existing Users</p>
            <h3 class="card-title">Access register</h3>
        </div>
    </div>

    <?php if (!$users): ?>
        <div class="empty-state">No user accounts are available yet.</div>
    <?php else: ?>
        <table>
            <thead>
            <tr>
                <th>Name</th>
                <th>Username</th>
                <th>Email</th>
                <th>Role</th>
                <th>Employee Link</th>
                <th>Status</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $user): ?>
                <tr>
                    <td><?= e($user['full_name']) ?></td>
                    <td><?= e($user['username']) ?></td>
                    <td><?= e((string) ($user['email'] ?? '')) ?></td>
                    <td><?= e((string) ($user['role_names'] ?? 'Unassigned')) ?></td>
                    <td><?= !empty($user['employee_code']) ? e(trim(($user['surname'] ?? '') . ' ' . ($user['first_name'] ?? '') . ' ' . ($user['middle_name'] ?? '')) . ' | ' . $user['employee_code']) : 'Not linked' ?></td>
                    <td><span class="badge <?= (int) $user['is_active'] === 1 ? 'good' : 'neutral' ?>"><?= (int) $user['is_active'] === 1 ? 'Active' : 'Inactive' ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<?php require BASE_PATH . '/includes/footer.php'; ?>

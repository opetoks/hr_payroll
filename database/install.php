<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

require_admin_session();

$pageTitle = 'Install Database';
$activeSection = 'install';
$errors = array();
$adminCreatedMessage = '';

function run_sql_statements(PDO $pdo, string $sql): void
{
    $buffer = '';
    $lines = preg_split("/\r\n|\n|\r/", $sql) ?: array();

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '--')) {
            continue;
        }

        $buffer .= $line . "\n";

        if (str_ends_with($trimmed, ';')) {
            $statement = trim($buffer);
            $buffer = '';

            if ($statement !== '') {
                $pdo->exec($statement);
            }
        }
    }

    $remaining = trim($buffer);
    if ($remaining !== '') {
        $pdo->exec($remaining);
    }
}

if (is_post()) {
    if (!verify_csrf()) {
        $errors[] = 'Your session token is invalid. Refresh the page and try again.';
    }

    $adminFullName = trim((string) ($_POST['admin_full_name'] ?? 'System Administrator'));
    $adminUsername = trim((string) ($_POST['admin_username'] ?? ''));
    $adminEmail = trim((string) ($_POST['admin_email'] ?? ''));
    $adminPassword = (string) ($_POST['admin_password'] ?? '');
    $adminPasswordConfirm = (string) ($_POST['admin_password_confirm'] ?? '');

    if ($adminUsername === '') {
        $errors[] = 'Initial administrator username is required.';
    }

    if ($adminPassword === '') {
        $errors[] = 'Initial administrator password is required.';
    }

    if ($adminPassword !== $adminPasswordConfirm) {
        $errors[] = 'Initial administrator password confirmation does not match.';
    }

    if (!$errors) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                array(
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                )
            );

            run_sql_statements($pdo, (string) file_get_contents(BASE_PATH . '/database/schema.sql'));
            run_sql_statements($pdo, (string) file_get_contents(BASE_PATH . '/database/seed_reference_data.sql'));
            reset_app_settings_cache();
            ensure_system_settings_table();
            ensure_default_system_settings();

            if (!has_any_user_accounts()) {
                $roleId = (int) db_value(
                    'SELECT id AS value
                     FROM roles
                     WHERE role_code = :role_code
                     LIMIT 1',
                    array(':role_code' => 'SYS_ADMIN')
                );

                if ($roleId <= 0) {
                    throw new RuntimeException('System Administrator role is missing after install.');
                }

                create_user_account(
                    $adminFullName !== '' ? $adminFullName : 'System Administrator',
                    $adminUsername,
                    $adminPassword,
                    $adminEmail !== '' ? $adminEmail : null,
                    $roleId
                );
                $adminCreatedMessage = 'Initial administrator login created for username "' . $adminUsername . '".';
            }

            set_flash('success', 'Database schema and reference data were installed successfully. ' . $adminCreatedMessage);
            redirect('database/install.php');
        } catch (Throwable $exception) {
            $errors[] = 'Database installation failed: ' . $exception->getMessage();
        }
    }
}

require BASE_PATH . '/includes/header.php';
?>

<section class="two-column">
    <div class="form-panel">
        <p class="eyebrow">Database Setup</p>
        <h2 class="card-title">Install schema and reference data</h2>

        <?php if ($errors): ?>
            <div class="flash flash-error">
                <span><?= e(implode(' ', $errors)) ?></span>
            </div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
            <div class="split-note">
                <strong>Admin-only installer</strong>
                <span class="muted">Creates the `payroll` database, the core payroll tables, finance books, posting rules, and your first administrator login.</span>
            </div>
            <div class="form-grid" style="margin-top: 16px;">
                <div class="field">
                    <label for="admin_full_name">Initial Admin Full Name</label>
                    <input id="admin_full_name" name="admin_full_name" value="<?= e((string) old('admin_full_name', 'System Administrator')) ?>" required>
                </div>
                <div class="field">
                    <label for="admin_username">Initial Admin Username</label>
                    <input id="admin_username" name="admin_username" value="<?= e((string) old('admin_username', 'admin')) ?>" required>
                </div>
                <div class="field">
                    <label for="admin_email">Initial Admin Email</label>
                    <input id="admin_email" type="email" name="admin_email" value="<?= e((string) old('admin_email')) ?>">
                </div>
                <div class="field">
                    <label for="admin_password">Initial Admin Password</label>
                    <input id="admin_password" type="password" name="admin_password" required>
                </div>
                <div class="field">
                    <label for="admin_password_confirm">Confirm Password</label>
                    <input id="admin_password_confirm" type="password" name="admin_password_confirm" required>
                </div>
            </div>
            <button type="submit">Install database</button>
        </form>
    </div>

    <div class="panel">
        <p class="eyebrow">Connection</p>
        <h3 class="card-title">Current environment</h3>
        <table>
            <tbody>
            <tr>
                <th>Host</th>
                <td><?= e(DB_HOST) ?></td>
            </tr>
            <tr>
                <th>Database</th>
                <td><?= e(DB_NAME) ?></td>
            </tr>
            <tr>
                <th>User</th>
                <td><?= e(DB_USER) ?></td>
            </tr>
            <tr>
                <th>Status</th>
                <td><span class="badge <?= status_badge_class(db_available() ? 'CONNECTED' : 'PENDING') ?>"><?= db_available() ? 'Connected' : 'Not connected yet' ?></span></td>
            </tr>
            </tbody>
        </table>
    </div>
</section>

<?php require BASE_PATH . '/includes/footer.php'; ?>

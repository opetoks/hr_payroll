<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$pageTitle = 'Admin Access';
$activeSection = 'admin_access';
$errors = array();
$returnTo = (string) query_string('return', 'admin/company.php');

if (is_post()) {
    if (!verify_csrf()) {
        $errors[] = 'Your session token is invalid. Refresh the page and try again.';
    }

    if (!admin_key_is_configured()) {
        $errors[] = 'Set the PAYROLL_ADMIN_KEY environment variable first before using admin mode.';
    }

    $submittedKey = trim((string) ($_POST['admin_key'] ?? ''));
    $returnTo = trim((string) ($_POST['return_to'] ?? 'admin/company.php'));

    if (!$errors && !hash_equals(PAYROLL_ADMIN_KEY, $submittedKey)) {
        $errors[] = 'Admin key is invalid.';
    }

    if (!$errors) {
        grant_admin_session();
        set_flash('success', 'Admin mode enabled.');
        redirect($returnTo !== '' ? $returnTo : 'admin/company.php');
    }
}

require BASE_PATH . '/includes/header.php';
?>

<section class="two-column">
    <div class="form-panel">
        <p class="eyebrow">Protected Area</p>
        <h2 class="card-title">Unlock admin mode</h2>

        <?php if ($errors): ?>
            <div class="flash flash-error">
                <span><?= e(implode(' ', $errors)) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!admin_key_is_configured()): ?>
            <div class="split-note">
                <strong>Admin key not configured.</strong>
                <span class="muted">Set `PAYROLL_ADMIN_KEY` in the environment, then return here to unlock installation and company settings.</span>
            </div>
        <?php elseif (is_admin_session()): ?>
            <div class="split-note">
                <strong>Admin mode is already active.</strong>
                <span class="muted">You can go to company settings or the installer now.</span>
            </div>
            <div class="inline-list">
                <a class="button" href="<?= e(url('admin/company.php')) ?>">Company Settings</a>
                <a class="button button-secondary" href="<?= e(url('database/install.php')) ?>">Installer</a>
            </div>
        <?php else: ?>
            <form method="post">
                <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
                <div class="field">
                    <label for="admin_key">Admin Key</label>
                    <input id="admin_key" type="password" name="admin_key" required>
                </div>
                <button type="submit">Enable admin mode</button>
            </form>
        <?php endif; ?>
    </div>

    <div class="panel">
        <p class="eyebrow">Admin Scope</p>
        <h3 class="card-title">What becomes protected</h3>
        <div class="split-note">
            <strong>Installation</strong>
            <span class="muted">Only admin mode can open and run the database installation flow.</span>
        </div>
        <div class="split-note">
            <strong>Company Customization</strong>
            <span class="muted">Only admin mode can change company identity, app labels, contact details, and currency settings.</span>
        </div>
    </div>
</section>

<?php require BASE_PATH . '/includes/footer.php'; ?>

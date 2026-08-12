<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (current_user() !== null) {
    redirect(default_home_path());
}

$pageTitle = 'Welcome';
$errors = array();
$returnTo = trim((string) query_string('return', ''));
$companyName = app_setting('company_name', APP_NAME);
$companyShortName = app_setting('company_short_name', 'Office ERP');
$brandTitle = app_setting('app_brand_title', 'Payroll Core');
$headerTagline = app_setting('app_header_tagline', 'Payroll Operations');
$companyLogoUrl = company_logo_url();
$hasUsers = has_any_user_accounts();
$setupReady = db_available() && $hasUsers;
$flash = get_flash();
$words = preg_split('/\s+/', trim($companyShortName)) ?: array('O', 'E');
$monogram = '';
foreach (array_slice($words, 0, 2) as $word) {
    $monogram .= strtoupper(substr($word, 0, 1));
}
$monogram = $monogram !== '' ? $monogram : 'OE';

if (is_post()) {
    if (!verify_csrf()) {
        $errors[] = 'Your session token is invalid. Refresh the page and try again.';
    }

    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $returnTo = trim((string) ($_POST['return_to'] ?? ''));

    if ($username === '' || $password === '') {
        $errors[] = 'Username and password are required.';
    }

    if (!$hasUsers) {
        $errors[] = 'No user account exists yet. The administrator should start with admin access and complete installation first.';
    }

    if (!$errors) {
        $user = authenticate_user_credentials($username, $password);

        if (!$user) {
            $errors[] = 'The username or password is not correct.';
        } else {
            login_user($user);
            set_flash('success', 'Welcome back, ' . current_user_name() . '.');

            if ($returnTo !== '' && !str_starts_with($returnTo, 'auth/')) {
                redirect($returnTo);
            }

            redirect(default_home_path());
        }
    }
}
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
<div class="public-shell">
    <main class="public-main">
        <?php if ($flash): ?>
            <div class="flash flash-<?= e($flash['type']) ?>" data-flash>
                <span><?= e($flash['message']) ?></span>
                <button type="button" class="flash-close" data-dismiss-flash>&times;</button>
            </div>
        <?php endif; ?>

        <section class="public-hero">
            <div class="public-brand-panel">
                <div class="public-brand-mark">
                    <?php if ($companyLogoUrl !== null): ?>
                        <img src="<?= e($companyLogoUrl) ?>" alt="<?= e($companyName) ?> logo">
                    <?php else: ?>
                        <span><?= e($monogram) ?></span>
                    <?php endif; ?>
                </div>
                <p class="eyebrow public-eyebrow"><?= e($companyShortName) ?></p>
                <h1 class="public-title"><?= e($brandTitle) ?></h1>
                <p class="public-copy">
                    <?= e($headerTagline) ?> for payroll, staff records, finance posting, audit review, and management approval.
                </p>
                <div class="split-note public-note">
                    <strong>Best flow for this ERP</strong>
                    <span class="muted">First-time use starts with protected admin access and installation. Daily use starts here with role-based login for HR, payroll, finance, audit, management, and staff self-service.</span>
                </div>
                <div class="inline-list public-actions">
                    <a class="button button-secondary" href="<?= e(url('admin/access.php')) ?>">Admin Access</a>
                    <?php if ($setupReady): ?>
                        <span class="badge good">Ready for sign-in</span>
                    <?php else: ?>
                        <span class="badge warn">First-time setup required</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="public-login-panel">
                <p class="eyebrow public-eyebrow">Secure Entry</p>
                <h2 class="public-login-title">Sign in to continue</h2>
                <p class="public-login-copy">Use the login details assigned by the administrator, HR, or payroll control team.</p>

                <?php if ($errors): ?>
                    <div class="flash flash-error">
                        <span><?= e(implode(' ', $errors)) ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($hasUsers): ?>
                    <form method="post">
                        <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
                        <div class="field">
                            <label for="username">Username</label>
                            <input id="username" name="username" value="<?= e((string) old('username')) ?>" required>
                        </div>
                        <div class="field">
                            <label for="password">Password</label>
                            <input id="password" type="password" name="password" required>
                        </div>
                        <button type="submit">Login to workspace</button>
                    </form>
                <?php else: ?>
                    <div class="empty-state" style="text-align: left;">
                        No user login has been created yet. The administrator should unlock admin mode, run installation, create the first admin login, customize the company, and then add HR, payroll, finance, audit, management, and staff accounts.
                    </div>
                    <div class="inline-list public-actions">
                        <a class="button" href="<?= e(url('admin/access.php')) ?>">Start Admin Setup</a>
                        <?php if (is_admin_session()): ?>
                            <a class="button button-secondary" href="<?= e(url('database/install.php')) ?>">Continue Installation</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <div class="form-section public-flow">
                    <p class="eyebrow public-eyebrow">Recommended Flow</p>
                    <div class="split-note">
                        <strong>1. Admin initiates</strong>
                        <span class="muted">Open admin access, unlock admin mode with the environment key, and run the installer.</span>
                    </div>
                    <div class="split-note">
                        <strong>2. Create the first operational accounts</strong>
                        <span class="muted">Set company identity, create admin, HR, payroll, finance, management, auditor, and staff user accounts.</span>
                    </div>
                    <div class="split-note">
                        <strong>3. Daily entry point</strong>
                        <span class="muted">Everybody comes through this login screen. After sign-in, each role lands only in the part of the system meant for them.</span>
                    </div>
                </div>
            </div>
        </section>
    </main>
</div>
<script src="<?= e(asset('assets/js/app.js')) ?>"></script>
</body>
</html>

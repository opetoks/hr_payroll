<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

require_system_admin_user();

$pageTitle = 'Company Settings';
$activeSection = 'company';
$errors = array();
$databaseReady = db_available();

if (!$databaseReady) {
    $errors[] = 'Install the database first before saving company settings.';
}

if (is_post() && $databaseReady) {
    if (!verify_csrf()) {
        $errors[] = 'Your session token is invalid. Refresh the page and try again.';
    }

    if (!$errors) {
        try {
            $settingsToSave = array(
                'company_name' => trim((string) ($_POST['company_name'] ?? '')),
                'company_short_name' => trim((string) ($_POST['company_short_name'] ?? '')),
                'app_brand_title' => trim((string) ($_POST['app_brand_title'] ?? '')),
                'app_header_tagline' => trim((string) ($_POST['app_header_tagline'] ?? '')),
                'company_email' => trim((string) ($_POST['company_email'] ?? '')),
                'company_phone' => trim((string) ($_POST['company_phone'] ?? '')),
                'company_address' => trim((string) ($_POST['company_address'] ?? '')),
                'currency_symbol' => trim((string) ($_POST['currency_symbol'] ?? '')),
                'currency_code' => trim((string) ($_POST['currency_code'] ?? '')),
            );

            $uploadedLogoPath = store_company_logo_upload($_FILES['company_logo'] ?? array());
            if ($uploadedLogoPath !== null) {
                $settingsToSave['company_logo_path'] = $uploadedLogoPath;
            }

            foreach ($settingsToSave as $settingKey => $settingValue) {
                set_app_setting($settingKey, $settingValue);
            }

            set_flash('success', $uploadedLogoPath !== null ? 'Company settings and logo updated.' : 'Company settings updated.');
            redirect('admin/company.php');
        } catch (Throwable $exception) {
            $errors[] = $exception->getMessage();
        }
    }
}

$settings = app_settings();

require BASE_PATH . '/includes/header.php';
?>

<section class="two-column">
    <div class="form-panel">
        <p class="eyebrow">Company Identity</p>
        <h2 class="card-title">Customize this ERP for your company</h2>

        <?php if ($errors): ?>
            <div class="flash flash-error">
                <span><?= e(implode(' ', $errors)) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!$databaseReady): ?>
            <div class="split-note">
                <strong>Database install required first.</strong>
                <span class="muted">Run the installer, then return here to save company identity and currency settings.</span>
            </div>
            <div class="inline-list">
                <a class="button" href="<?= e(url('database/install.php')) ?>">Open Installer</a>
            </div>
        <?php else: ?>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                <div class="form-grid">
                    <div class="field">
                        <label for="company_name">Company Name</label>
                        <input id="company_name" name="company_name" value="<?= e((string) $settings['company_name']) ?>" required>
                    </div>
                    <div class="field">
                        <label for="company_short_name">Company Short Name</label>
                        <input id="company_short_name" name="company_short_name" value="<?= e((string) $settings['company_short_name']) ?>" required>
                    </div>
                    <div class="field">
                        <label for="app_brand_title">Sidebar App Title</label>
                        <input id="app_brand_title" name="app_brand_title" value="<?= e((string) $settings['app_brand_title']) ?>" required>
                    </div>
                    <div class="field">
                        <label for="app_header_tagline">Header Tagline</label>
                        <input id="app_header_tagline" name="app_header_tagline" value="<?= e((string) $settings['app_header_tagline']) ?>" required>
                    </div>
                    <div class="field">
                        <label for="company_email">Company Email</label>
                        <input id="company_email" name="company_email" value="<?= e((string) $settings['company_email']) ?>">
                    </div>
                    <div class="field">
                        <label for="company_phone">Company Phone</label>
                        <input id="company_phone" name="company_phone" value="<?= e((string) $settings['company_phone']) ?>">
                    </div>
                    <div class="field">
                        <label for="currency_symbol">Currency Symbol/Prefix</label>
                        <input id="currency_symbol" name="currency_symbol" value="<?= e((string) $settings['currency_symbol']) ?>">
                    </div>
                    <div class="field">
                        <label for="currency_code">Currency Code</label>
                        <input id="currency_code" name="currency_code" value="<?= e((string) $settings['currency_code']) ?>">
                    </div>
                    <div class="field">
                        <label for="company_logo">Company Logo</label>
                        <input id="company_logo" type="file" name="company_logo" accept=".png,.jpg,.jpeg,.gif,.webp,.svg,image/*">
                        <small>Upload a square or wide transparent logo for the landing page and internal branding.</small>
                    </div>
                </div>
                <div class="field">
                    <label for="company_address">Company Address</label>
                    <textarea id="company_address" name="company_address" rows="4"><?= e((string) $settings['company_address']) ?></textarea>
                </div>
                <button type="submit">Save company settings</button>
            </form>
        <?php endif; ?>
    </div>

    <div class="panel">
        <p class="eyebrow">Live Preview</p>
        <h3 class="card-title"><?= e((string) $settings['company_name']) ?></h3>
        <?php if (company_logo_url() !== null): ?>
            <div class="company-logo-preview">
                <img src="<?= e((string) company_logo_url()) ?>" alt="<?= e((string) $settings['company_name']) ?> logo">
            </div>
        <?php endif; ?>
        <div class="split-note">
            <strong><?= e((string) $settings['company_short_name']) ?></strong>
            <span class="muted"><?= e((string) $settings['app_brand_title']) ?></span>
        </div>
        <div class="split-note">
            <strong>Header</strong>
            <span class="muted"><?= e((string) $settings['app_header_tagline']) ?></span>
        </div>
        <div class="split-note">
            <strong>Currency</strong>
            <span class="muted"><?= e((string) $settings['currency_symbol']) ?> / <?= e((string) $settings['currency_code']) ?></span>
        </div>
        <div class="split-note">
            <strong>Contact</strong>
            <span class="muted"><?= e((string) $settings['company_email']) ?> <?= $settings['company_phone'] !== '' ? '| ' . e((string) $settings['company_phone']) : '' ?></span>
        </div>
    </div>
</section>

<?php require BASE_PATH . '/includes/footer.php'; ?>

<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';

require_permission('PAY_SETUP_MANAGE', 'Only payroll setup users can access payroll configuration.');

$pageTitle = 'Payroll Configuration';
$activeSection = 'setup';

$summary = fetch_setup_summary();
$latestComponents = array_slice(fetch_payroll_components(), 0, 8);

require BASE_PATH . '/includes/header.php';
?>

<section class="metric-grid">
    <div class="metric-card">
        <span class="card-label">Components</span>
        <strong><?= e((string) $summary['components']) ?></strong>
        <p>Configured payroll earnings and deductions.</p>
    </div>
    <div class="metric-card">
        <span class="card-label">Pension Schemes</span>
        <strong><?= e((string) $summary['pension_schemes']) ?></strong>
        <p>Versioned pension rules in the system.</p>
    </div>
    <div class="metric-card">
        <span class="card-label">Tax / HMO</span>
        <strong><?= e((string) ($summary['tax_schemes'] + $summary['hmo_plans'])) ?></strong>
        <p>Tax schemes and HMO plans available for employees.</p>
    </div>
</section>

<section class="two-column" style="margin-top: 18px;">
    <div class="panel">
        <p class="eyebrow">Registers</p>
        <h2 class="card-title">Configuration pages</h2>
        <div class="inline-list">
            <a class="button button-secondary" href="<?= e(url('payroll/setup/components.php')) ?>">Components</a>
            <a class="button button-secondary" href="<?= e(url('payroll/setup/pension.php')) ?>">Pension</a>
            <a class="button button-secondary" href="<?= e(url('payroll/setup/tax.php')) ?>">Tax</a>
            <a class="button button-secondary" href="<?= e(url('payroll/setup/hmo.php')) ?>">HMO</a>
        </div>
    </div>

    <div class="panel">
        <p class="eyebrow">Database</p>
        <h2 class="card-title">Installation and refresh</h2>
        <?php if (is_admin_session()): ?>
            <div class="inline-list">
                <a class="button button-secondary" href="<?= e(url('admin/company.php')) ?>">Company Settings</a>
                <a class="button button-secondary" href="<?= e(url('database/install.php')) ?>">Install Database</a>
                <a class="button button-secondary" href="<?= e(url('database/schema.sql')) ?>">Schema SQL</a>
                <a class="button button-secondary" href="<?= e(url('database/seed_reference_data.sql')) ?>">Seed SQL</a>
            </div>
        <?php else: ?>
            <p>Installation and company customization are available only in admin mode.</p>
        <?php endif; ?>
    </div>
</section>

<section class="table-panel" style="margin-top: 18px;">
    <div class="table-toolbar">
        <div>
            <p class="eyebrow">Recent Components</p>
            <h3 class="card-title">Latest configured items</h3>
        </div>
    </div>
    <?php if (!$latestComponents): ?>
        <div class="empty-state">No payroll components have been configured yet.</div>
    <?php else: ?>
        <table>
            <thead>
            <tr>
                <th>Code</th>
                <th>Name</th>
                <th>Type</th>
                <th>Method</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($latestComponents as $component): ?>
                <tr>
                    <td><?= e($component['component_code']) ?></td>
                    <td><?= e($component['component_name']) ?></td>
                    <td><?= e($component['component_type']) ?></td>
                    <td><?= e($component['calculation_method']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<?php require BASE_PATH . '/includes/footer.php'; ?>

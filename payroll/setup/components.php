<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';

require_permission('PAY_SETUP_MANAGE', 'Only payroll setup users can manage payroll components.');

$pageTitle = 'Payroll Components';
$activeSection = 'setup';
$errors = array();

if (is_post()) {
    if (!verify_csrf()) {
        $errors[] = 'Your session token is invalid. Refresh the page and try again.';
    }

    $componentName = trim((string) ($_POST['component_name'] ?? ''));
    $componentCode = strtoupper(trim((string) ($_POST['component_code'] ?? '')));
    $componentType = trim((string) ($_POST['component_type'] ?? 'EARNING'));
    $calculationMethod = trim((string) ($_POST['calculation_method'] ?? 'FIXED_AMOUNT'));
    $effectiveFrom = trim((string) ($_POST['effective_from'] ?? ''));

    if ($componentName === '' || $componentCode === '') {
        $errors[] = 'Component name and component code are required.';
    }

    if (!$errors) {
        try {
            db_execute(
                'INSERT INTO payroll_components (
                    component_name,
                    component_code,
                    component_type,
                    calculation_method,
                    taxable,
                    pensionable,
                    hmo_applicable,
                    employee_component,
                    employer_component,
                    active_status,
                    effective_from,
                    created_at
                ) VALUES (
                    :component_name,
                    :component_code,
                    :component_type,
                    :calculation_method,
                    :taxable,
                    :pensionable,
                    :hmo_applicable,
                    :employee_component,
                    :employer_component,
                    :active_status,
                    :effective_from,
                    NOW()
                )',
                array(
                    ':component_name' => $componentName,
                    ':component_code' => $componentCode,
                    ':component_type' => $componentType,
                    ':calculation_method' => $calculationMethod,
                    ':taxable' => checkbox_value('taxable'),
                    ':pensionable' => checkbox_value('pensionable'),
                    ':hmo_applicable' => checkbox_value('hmo_applicable'),
                    ':employee_component' => checkbox_value('employee_component'),
                    ':employer_component' => checkbox_value('employer_component'),
                    ':active_status' => checkbox_value('active_status'),
                    ':effective_from' => $effectiveFrom ?: null,
                )
            );

            set_flash('success', 'Payroll component created.');
            redirect('payroll/setup/components.php');
        } catch (Throwable $exception) {
            $errors[] = 'Unable to save component: ' . $exception->getMessage();
        }
    }
}

$components = fetch_payroll_components();

require BASE_PATH . '/includes/header.php';
?>

<section class="two-column">
    <div class="form-panel">
        <p class="eyebrow">Setup</p>
        <h2 class="card-title">Add payroll component</h2>

        <?php if ($errors): ?>
            <div class="flash flash-error">
                <span><?= e(implode(' ', $errors)) ?></span>
            </div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
            <div class="form-grid">
                <div class="field">
                    <label for="component_name">Name</label>
                    <input id="component_name" name="component_name" value="<?= e((string) old('component_name')) ?>" required>
                </div>
                <div class="field">
                    <label for="component_code">Code</label>
                    <input id="component_code" name="component_code" value="<?= e((string) old('component_code')) ?>" required>
                </div>
                <div class="field">
                    <label for="component_type">Type</label>
                    <select id="component_type" name="component_type">
                        <option value="EARNING">Earning</option>
                        <option value="DEDUCTION">Deduction</option>
                    </select>
                </div>
                <div class="field">
                    <label for="calculation_method">Calculation</label>
                    <select id="calculation_method" name="calculation_method">
                        <option value="FIXED_AMOUNT">Fixed Amount</option>
                        <option value="PERCENTAGE">Percentage</option>
                        <option value="FORMULA">Formula</option>
                        <option value="TABLE">Table</option>
                        <option value="MANUAL">Manual</option>
                    </select>
                </div>
                <div class="field">
                    <label for="effective_from">Effective From</label>
                    <input id="effective_from" type="date" name="effective_from" value="<?= e((string) old('effective_from', date('Y-m-d'))) ?>">
                </div>
            </div>

            <div class="checkbox-grid">
                <label class="checkbox-card"><input type="checkbox" name="taxable" <?= old('taxable') ? 'checked' : '' ?>> Taxable</label>
                <label class="checkbox-card"><input type="checkbox" name="pensionable" <?= old('pensionable') ? 'checked' : '' ?>> Pensionable</label>
                <label class="checkbox-card"><input type="checkbox" name="hmo_applicable" <?= old('hmo_applicable') ? 'checked' : '' ?>> HMO applicable</label>
                <label class="checkbox-card"><input type="checkbox" name="employee_component" checked> Employee component</label>
                <label class="checkbox-card"><input type="checkbox" name="employer_component" <?= old('employer_component') ? 'checked' : '' ?>> Employer component</label>
                <label class="checkbox-card"><input type="checkbox" name="active_status" checked> Active</label>
            </div>

            <button type="submit">Save component</button>
        </form>
    </div>

    <div class="panel">
        <p class="eyebrow">Quick Links</p>
        <div class="inline-list">
            <a class="button button-secondary" href="<?= e(url('payroll/setup/index.php')) ?>">Setup Home</a>
            <a class="button button-secondary" href="<?= e(url('payroll/setup/pension.php')) ?>">Pension</a>
            <a class="button button-secondary" href="<?= e(url('payroll/setup/tax.php')) ?>">Tax</a>
            <a class="button button-secondary" href="<?= e(url('payroll/setup/hmo.php')) ?>">HMO</a>
        </div>
    </div>
</section>

<section class="table-panel" style="margin-top: 18px;">
    <div class="table-toolbar">
        <div>
            <p class="eyebrow">Component Register</p>
            <h3 class="card-title">Configured earnings and deductions</h3>
        </div>
    </div>

    <table>
        <thead>
        <tr>
            <th>Code</th>
            <th>Name</th>
            <th>Type</th>
            <th>Method</th>
            <th>Flags</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($components as $component): ?>
            <tr>
                <td><?= e($component['component_code']) ?></td>
                <td><?= e($component['component_name']) ?></td>
                <td><?= e($component['component_type']) ?></td>
                <td><?= e($component['calculation_method']) ?></td>
                <td>
                    <div class="badge-row">
                        <span class="badge <?= (int) $component['taxable'] === 1 ? 'good' : 'neutral' ?>">Tax</span>
                        <span class="badge <?= (int) $component['pensionable'] === 1 ? 'good' : 'neutral' ?>">Pension</span>
                        <span class="badge <?= (int) $component['hmo_applicable'] === 1 ? 'good' : 'neutral' ?>">HMO</span>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>

<?php require BASE_PATH . '/includes/footer.php'; ?>

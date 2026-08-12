<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';

require_permission('PAY_SETUP_MANAGE', 'Only payroll setup users can manage HMO setup.');

$pageTitle = 'HMO Setup';
$activeSection = 'setup';
$errors = array();

if (is_post()) {
    if (!verify_csrf()) {
        $errors[] = 'Your session token is invalid. Refresh the page and try again.';
    }

    $formType = trim((string) ($_POST['form_type'] ?? ''));

    if ($formType === 'provider') {
        try {
            db_execute(
                'INSERT INTO hmo_providers (provider_name, provider_code, active_status, created_at)
                 VALUES (:provider_name, :provider_code, :active_status, NOW())',
                array(
                    ':provider_name' => trim((string) ($_POST['provider_name'] ?? '')),
                    ':provider_code' => strtoupper(trim((string) ($_POST['provider_code'] ?? ''))),
                    ':active_status' => checkbox_value('provider_active_status'),
                )
            );

            set_flash('success', 'HMO provider created.');
            redirect('payroll/setup/hmo.php');
        } catch (Throwable $exception) {
            $errors[] = 'Unable to save provider: ' . $exception->getMessage();
        }
    }

    if ($formType === 'plan') {
        try {
            db_execute(
                'INSERT INTO hmo_plans (
                    provider_id,
                    plan_name,
                    plan_code,
                    employee_contribution,
                    employer_contribution,
                    active_status,
                    created_at
                ) VALUES (
                    :provider_id,
                    :plan_name,
                    :plan_code,
                    :employee_contribution,
                    :employer_contribution,
                    :active_status,
                    NOW()
                )',
                array(
                    ':provider_id' => (int) ($_POST['provider_id'] ?? 0),
                    ':plan_name' => trim((string) ($_POST['plan_name'] ?? '')),
                    ':plan_code' => strtoupper(trim((string) ($_POST['plan_code'] ?? ''))),
                    ':employee_contribution' => normalize_money_value($_POST['employee_contribution'] ?? 0),
                    ':employer_contribution' => normalize_money_value($_POST['employer_contribution'] ?? 0),
                    ':active_status' => checkbox_value('plan_active_status'),
                )
            );

            set_flash('success', 'HMO plan created.');
            redirect('payroll/setup/hmo.php');
        } catch (Throwable $exception) {
            $errors[] = 'Unable to save plan: ' . $exception->getMessage();
        }
    }
}

$providers = fetch_hmo_providers();
$plans = fetch_hmo_plans();

require BASE_PATH . '/includes/header.php';
?>

<section class="two-column">
    <div class="form-panel">
        <p class="eyebrow">Providers</p>
        <h2 class="card-title">Add HMO provider</h2>

        <?php if ($errors): ?>
            <div class="flash flash-error">
                <span><?= e(implode(' ', $errors)) ?></span>
            </div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="form_type" value="provider">
            <div class="form-grid">
                <div class="field">
                    <label for="provider_name">Provider Name</label>
                    <input id="provider_name" name="provider_name" required>
                </div>
                <div class="field">
                    <label for="provider_code">Provider Code</label>
                    <input id="provider_code" name="provider_code" required>
                </div>
            </div>
            <label class="checkbox-card"><input type="checkbox" name="provider_active_status" checked> Active</label>
            <button type="submit">Save provider</button>
        </form>
    </div>

    <div class="form-panel">
        <p class="eyebrow">Plans</p>
        <h2 class="card-title">Add HMO plan</h2>
        <form method="post">
            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="form_type" value="plan">
            <div class="form-grid">
                <div class="field">
                    <label for="provider_id">Provider</label>
                    <select id="provider_id" name="provider_id" required>
                        <option value="">Select provider</option>
                        <?php foreach ($providers as $provider): ?>
                            <option value="<?= e((string) $provider['id']) ?>"><?= e($provider['provider_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="plan_name">Plan Name</label>
                    <input id="plan_name" name="plan_name" required>
                </div>
                <div class="field">
                    <label for="plan_code">Plan Code</label>
                    <input id="plan_code" name="plan_code" required>
                </div>
                <div class="field">
                    <label for="employee_contribution">Employee Contribution</label>
                    <input id="employee_contribution" name="employee_contribution" value="0.00">
                </div>
                <div class="field">
                    <label for="employer_contribution">Employer Contribution</label>
                    <input id="employer_contribution" name="employer_contribution" value="0.00">
                </div>
            </div>
            <label class="checkbox-card"><input type="checkbox" name="plan_active_status" checked> Active</label>
            <button type="submit">Save plan</button>
        </form>
    </div>
</section>

<section class="two-column" style="margin-top: 18px;">
    <div class="table-panel">
        <div class="table-toolbar">
            <div>
                <p class="eyebrow">Providers</p>
                <h3 class="card-title">Configured providers</h3>
            </div>
        </div>
        <table>
            <thead>
            <tr>
                <th>Code</th>
                <th>Name</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($providers as $provider): ?>
                <tr>
                    <td><?= e($provider['provider_code']) ?></td>
                    <td><?= e($provider['provider_name']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="table-panel">
        <div class="table-toolbar">
            <div>
                <p class="eyebrow">Plans</p>
                <h3 class="card-title">Configured plans</h3>
            </div>
        </div>
        <table>
            <thead>
            <tr>
                <th>Provider</th>
                <th>Plan</th>
                <th>Employee</th>
                <th>Employer</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($plans as $plan): ?>
                <tr>
                    <td><?= e($plan['provider_name']) ?></td>
                    <td><?= e($plan['plan_name']) ?></td>
                    <td><?= format_money((float) $plan['employee_contribution']) ?></td>
                    <td><?= format_money((float) $plan['employer_contribution']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require BASE_PATH . '/includes/footer.php'; ?>

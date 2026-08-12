<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';

require_permission('PAY_SETUP_MANAGE', 'Only payroll setup users can manage pension schemes and PFAs.');

$pageTitle = 'Pension Setup';
$activeSection = 'setup';
$errors = array();

if (is_post()) {
    if (!verify_csrf()) {
        $errors[] = 'Your session token is invalid. Refresh the page and try again.';
    }

    $formType = trim((string) ($_POST['form_type'] ?? ''));

    if ($formType === 'scheme') {
        try {
            db_execute(
                'INSERT INTO pension_schemes (
                    scheme_name,
                    scheme_code,
                    employee_rate,
                    employer_rate,
                    pensionable_basis,
                    effective_from,
                    effective_to,
                    active_status,
                    created_at
                ) VALUES (
                    :scheme_name,
                    :scheme_code,
                    :employee_rate,
                    :employer_rate,
                    :pensionable_basis,
                    :effective_from,
                    :effective_to,
                    :active_status,
                    NOW()
                )',
                array(
                    ':scheme_name' => trim((string) ($_POST['scheme_name'] ?? '')),
                    ':scheme_code' => strtoupper(trim((string) ($_POST['scheme_code'] ?? ''))),
                    ':employee_rate' => normalize_money_value($_POST['employee_rate'] ?? 0),
                    ':employer_rate' => normalize_money_value($_POST['employer_rate'] ?? 0),
                    ':pensionable_basis' => trim((string) ($_POST['pensionable_basis'] ?? 'PENSIONABLE_EARNINGS')),
                    ':effective_from' => trim((string) ($_POST['effective_from'] ?? date('Y-m-d'))),
                    ':effective_to' => trim((string) ($_POST['effective_to'] ?? '')) ?: null,
                    ':active_status' => checkbox_value('active_status'),
                )
            );

            set_flash('success', 'Pension scheme created.');
            redirect('payroll/setup/pension.php');
        } catch (Throwable $exception) {
            $errors[] = 'Unable to save pension scheme: ' . $exception->getMessage();
        }
    }

    if ($formType === 'pfa') {
        try {
            db_execute(
                'INSERT INTO pension_pfas (pfa_name, pfa_code, created_at)
                 VALUES (:pfa_name, :pfa_code, NOW())',
                array(
                    ':pfa_name' => trim((string) ($_POST['pfa_name'] ?? '')),
                    ':pfa_code' => strtoupper(trim((string) ($_POST['pfa_code'] ?? ''))),
                )
            );

            set_flash('success', 'PFA created.');
            redirect('payroll/setup/pension.php');
        } catch (Throwable $exception) {
            $errors[] = 'Unable to save PFA: ' . $exception->getMessage();
        }
    }
}

$schemes = fetch_pension_schemes();
$pfas = fetch_pfas();

require BASE_PATH . '/includes/header.php';
?>

<section class="two-column">
    <div class="form-panel">
        <p class="eyebrow">Pension Schemes</p>
        <h2 class="card-title">Add pension scheme</h2>

        <?php if ($errors): ?>
            <div class="flash flash-error">
                <span><?= e(implode(' ', $errors)) ?></span>
            </div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="form_type" value="scheme">
            <div class="form-grid">
                <div class="field">
                    <label for="scheme_name">Scheme Name</label>
                    <input id="scheme_name" name="scheme_name" required>
                </div>
                <div class="field">
                    <label for="scheme_code">Scheme Code</label>
                    <input id="scheme_code" name="scheme_code" required>
                </div>
                <div class="field">
                    <label for="employee_rate">Employee Rate (%)</label>
                    <input id="employee_rate" name="employee_rate" value="8.00">
                </div>
                <div class="field">
                    <label for="employer_rate">Employer Rate (%)</label>
                    <input id="employer_rate" name="employer_rate" value="10.00">
                </div>
                <div class="field">
                    <label for="pensionable_basis">Basis</label>
                    <input id="pensionable_basis" name="pensionable_basis" value="PENSIONABLE_EARNINGS">
                </div>
                <div class="field">
                    <label for="effective_from">Effective From</label>
                    <input id="effective_from" type="date" name="effective_from" value="<?= e(date('Y-m-d')) ?>">
                </div>
            </div>
            <label class="checkbox-card"><input type="checkbox" name="active_status" checked> Active</label>
            <button type="submit">Save scheme</button>
        </form>
    </div>

    <div class="form-panel">
        <p class="eyebrow">PFAs</p>
        <h2 class="card-title">Add pension fund administrator</h2>
        <div class="split-note">
            <strong>Employee setup source</strong>
            <span class="muted">Every PFA created here appears automatically in the PFA dropdown on the employee payroll setup page.</span>
        </div>
        <form method="post">
            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="form_type" value="pfa">
            <div class="form-grid">
                <div class="field">
                    <label for="pfa_name">PFA Name</label>
                    <input id="pfa_name" name="pfa_name" required>
                </div>
                <div class="field">
                    <label for="pfa_code">PFA Code</label>
                    <input id="pfa_code" name="pfa_code" required>
                </div>
            </div>
            <button type="submit">Save PFA</button>
        </form>
    </div>
</section>

<section class="two-column" style="margin-top: 18px;">
    <div class="table-panel">
        <div class="table-toolbar">
            <div>
                <p class="eyebrow">Schemes</p>
                <h3 class="card-title">Current pension schemes</h3>
            </div>
        </div>
        <table>
            <thead>
            <tr>
                <th>Code</th>
                <th>Name</th>
                <th>Employee %</th>
                <th>Employer %</th>
                <th>Effective</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($schemes as $scheme): ?>
                <tr>
                    <td><?= e($scheme['scheme_code']) ?></td>
                    <td><?= e($scheme['scheme_name']) ?></td>
                    <td><?= e((string) $scheme['employee_rate']) ?></td>
                    <td><?= e((string) $scheme['employer_rate']) ?></td>
                    <td><?= e($scheme['effective_from']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="table-panel">
        <div class="table-toolbar">
            <div>
                <p class="eyebrow">PFAs</p>
                <h3 class="card-title">Available PFAs</h3>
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
            <?php foreach ($pfas as $pfa): ?>
                <tr>
                    <td><?= e($pfa['pfa_code']) ?></td>
                    <td><?= e($pfa['pfa_name']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require BASE_PATH . '/includes/footer.php'; ?>

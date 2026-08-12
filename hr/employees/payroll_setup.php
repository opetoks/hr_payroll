<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';

require_permission('PAY_SETUP_MANAGE', 'Only payroll or system administration users can manage employee statutory setup.');

$pageTitle = 'Employee Payroll Setup';
$activeSection = 'employees';
$errors = array();
$employeeId = integer_query_string('employee_id');
$employee = $employeeId > 0 ? db_select_one('SELECT * FROM employees WHERE id = :id', array(':id' => $employeeId)) : false;

if (!$employee) {
    $errors[] = 'Employee was not found.';
}

$schemes = fetch_pension_schemes();
$pfas = fetch_pfas();
$taxSchemes = fetch_tax_schemes();
$hmoPlans = fetch_hmo_plans();

if (is_post() && $employee) {
    if (!verify_csrf()) {
        $errors[] = 'Your session token is invalid. Refresh the page and try again.';
    }

    if (!$errors) {
        $effectiveFrom = trim((string) ($_POST['effective_from'] ?? $employee['employment_date']));
        $db = database_connection();

        if (!$db) {
            $errors[] = 'Database connection is not available.';
        } else {
            try {
                $db->beginTransaction();

                $pensionSchemeId = (int) ($_POST['pension_scheme_id'] ?? 0);
                if ($pensionSchemeId > 0) {
                    $db->query(
                        'INSERT INTO employee_pension (
                            employee_id,
                            pension_scheme_id,
                            pfa_id,
                            rsa_pin,
                            effective_from,
                            created_at
                        ) VALUES (
                            :employee_id,
                            :pension_scheme_id,
                            :pfa_id,
                            :rsa_pin,
                            :effective_from,
                            NOW()
                        )'
                    );
                    $db->bind(':employee_id', $employeeId);
                    $db->bind(':pension_scheme_id', $pensionSchemeId);
                    $db->bind(':pfa_id', (int) ($_POST['pfa_id'] ?? 0) ?: null);
                    $db->bind(':rsa_pin', trim((string) ($_POST['rsa_pin'] ?? '')) ?: null);
                    $db->bind(':effective_from', $effectiveFrom);
                    $db->execute();
                }

                $taxSchemeId = (int) ($_POST['tax_scheme_id'] ?? 0);
                if ($taxSchemeId > 0) {
                    $db->query(
                        'INSERT INTO employee_tax_profiles (
                            employee_id,
                            tax_scheme_id,
                            tax_identifier,
                            tax_state,
                            relief_amount,
                            effective_from,
                            created_at
                        ) VALUES (
                            :employee_id,
                            :tax_scheme_id,
                            :tax_identifier,
                            :tax_state,
                            :relief_amount,
                            :effective_from,
                            NOW()
                        )'
                    );
                    $db->bind(':employee_id', $employeeId);
                    $db->bind(':tax_scheme_id', $taxSchemeId);
                    $db->bind(':tax_identifier', trim((string) ($_POST['tax_identifier'] ?? '')) ?: null);
                    $db->bind(':tax_state', trim((string) ($_POST['tax_state'] ?? '')) ?: null);
                    $db->bind(':relief_amount', normalize_money_value($_POST['relief_amount'] ?? 0));
                    $db->bind(':effective_from', $effectiveFrom);
                    $db->execute();
                }

                $planId = (int) ($_POST['plan_id'] ?? 0);
                if ($planId > 0) {
                    $selectedPlan = null;
                    foreach ($hmoPlans as $plan) {
                        if ((int) $plan['id'] === $planId) {
                            $selectedPlan = $plan;
                            break;
                        }
                    }

                    if ($selectedPlan) {
                        $db->query(
                            'INSERT INTO employee_hmo (
                                employee_id,
                                provider_id,
                                plan_id,
                                membership_number,
                                effective_from,
                                created_at
                            ) VALUES (
                                :employee_id,
                                :provider_id,
                                :plan_id,
                                :membership_number,
                                :effective_from,
                                NOW()
                            )'
                        );
                        $db->bind(':employee_id', $employeeId);
                        $db->bind(':provider_id', (int) $selectedPlan['provider_id']);
                        $db->bind(':plan_id', $planId);
                        $db->bind(':membership_number', trim((string) ($_POST['membership_number'] ?? '')) ?: null);
                        $db->bind(':effective_from', $effectiveFrom);
                        $db->execute();
                    }
                }

                audit_log('PAY', 'EMPLOYEE_PAYROLL_SETUP', (string) $employee['employee_code'], array(), array('effective_from' => $effectiveFrom));

                $db->commit();
                set_flash('success', 'Employee payroll setup saved.');
                redirect('hr/employees/payroll_setup.php?employee_id=' . $employeeId);
            } catch (Throwable $exception) {
                $db->rollBack();
                $errors[] = 'Unable to save payroll setup: ' . $exception->getMessage();
            }
        }
    }
}

$currentPension = $employee ? fetch_employee_pension_profile($employeeId, date('Y-m-d')) : false;
$currentTax = $employee ? fetch_employee_tax_profile($employeeId, date('Y-m-d')) : false;
$currentHmo = $employee ? fetch_employee_hmo_profile($employeeId, date('Y-m-d')) : false;

require BASE_PATH . '/includes/header.php';
?>

<?php if ($errors): ?>
    <div class="flash flash-error">
        <span><?= e(implode(' ', $errors)) ?></span>
    </div>
<?php endif; ?>

<?php if ($employee): ?>
    <section class="two-column">
        <div class="form-panel">
            <p class="eyebrow">Statutory Profiles</p>
            <h2 class="card-title"><?= e(employee_full_name($employee)) ?></h2>

            <form method="post">
                <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                <div class="form-grid">
                    <div class="field">
                        <label for="effective_from">Effective From</label>
                        <input id="effective_from" type="date" name="effective_from" value="<?= e((string) old('effective_from', $employee['employment_date'])) ?>">
                    </div>
                </div>

                <div class="form-section">
                    <p class="eyebrow">Pension</p>
                    <div class="form-grid">
                        <div class="field">
                            <label for="pension_scheme_id">Scheme</label>
                            <select id="pension_scheme_id" name="pension_scheme_id">
                                <option value="">Select scheme</option>
                                <?php foreach ($schemes as $scheme): ?>
                                    <option value="<?= e((string) $scheme['id']) ?>"><?= e($scheme['scheme_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field">
                            <label for="pfa_id">PFA</label>
                            <select id="pfa_id" name="pfa_id">
                                <option value="">Select PFA</option>
                                <?php foreach ($pfas as $pfa): ?>
                                    <option value="<?= e((string) $pfa['id']) ?>"><?= e($pfa['pfa_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field">
                            <label for="rsa_pin">RSA Pin</label>
                            <input id="rsa_pin" name="rsa_pin" value="<?= e((string) old('rsa_pin')) ?>">
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <p class="eyebrow">Tax</p>
                    <div class="form-grid">
                        <div class="field">
                            <label for="tax_scheme_id">Tax Scheme</label>
                            <select id="tax_scheme_id" name="tax_scheme_id">
                                <option value="">Select tax scheme</option>
                                <?php foreach ($taxSchemes as $scheme): ?>
                                    <option value="<?= e((string) $scheme['id']) ?>"><?= e($scheme['scheme_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field">
                            <label for="tax_identifier">Tax Identifier</label>
                            <input id="tax_identifier" name="tax_identifier" value="<?= e((string) old('tax_identifier')) ?>">
                        </div>
                        <div class="field">
                            <label for="tax_state">Tax State</label>
                            <input id="tax_state" name="tax_state" value="<?= e((string) old('tax_state')) ?>">
                        </div>
                        <div class="field">
                            <label for="relief_amount">Relief Amount</label>
                            <input id="relief_amount" name="relief_amount" value="<?= e((string) old('relief_amount', '0.00')) ?>">
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <p class="eyebrow">HMO</p>
                    <div class="form-grid">
                        <div class="field">
                            <label for="plan_id">HMO Plan</label>
                            <select id="plan_id" name="plan_id">
                                <option value="">Select HMO plan</option>
                                <?php foreach ($hmoPlans as $plan): ?>
                                    <option value="<?= e((string) $plan['id']) ?>"><?= e($plan['provider_name'] . ' - ' . $plan['plan_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field">
                            <label for="membership_number">Membership Number</label>
                            <input id="membership_number" name="membership_number" value="<?= e((string) old('membership_number')) ?>">
                        </div>
                    </div>
                </div>

                <button type="submit">Save payroll setup</button>
            </form>
        </div>

        <div class="panel">
            <p class="eyebrow">Current Setup</p>
            <table>
                <tbody>
                <tr>
                    <th>Pension</th>
                    <td><?= e((string) ($currentPension['scheme_name'] ?? 'Not set')) ?></td>
                </tr>
                <tr>
                    <th>PFA</th>
                    <td><?= e((string) ($currentPension['pfa_name'] ?? 'Not set')) ?></td>
                </tr>
                <tr>
                    <th>Tax</th>
                    <td><?= e((string) ($currentTax['scheme_name'] ?? 'Not set')) ?></td>
                </tr>
                <tr>
                    <th>HMO</th>
                    <td><?= e((string) ($currentHmo['plan_name'] ?? 'Not set')) ?></td>
                </tr>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<?php require BASE_PATH . '/includes/footer.php'; ?>

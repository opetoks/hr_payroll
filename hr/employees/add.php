<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';

require_permission('HR_EMPLOYEE_CREATE', 'Only HR or system administration users can create employee records.');

$pageTitle = 'Add Employee';
$activeSection = 'employees';
$errors = array();

if (is_post()) {
    if (!verify_csrf()) {
        $errors[] = 'Your session token is invalid. Refresh the page and try again.';
    }

    $staffNumber = trim((string) ($_POST['staff_number'] ?? ''));
    $employeeCode = trim((string) ($_POST['employee_code'] ?? ''));
    $surname = trim((string) ($_POST['surname'] ?? ''));
    $firstName = trim((string) ($_POST['first_name'] ?? ''));
    $middleName = trim((string) ($_POST['middle_name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $employmentType = trim((string) ($_POST['employment_type'] ?? ''));
    $employeeStatus = trim((string) ($_POST['employee_status'] ?? 'ACTIVE'));
    $pensionClassification = trim((string) ($_POST['pension_classification'] ?? ''));
    $employmentDate = trim((string) ($_POST['employment_date'] ?? ''));
    $basicSalary = normalize_money_value($_POST['basic_salary'] ?? 0);
    $localAmount = normalize_money_value($_POST['local_amount'] ?? 0);
    $headOfficeAmount = normalize_money_value($_POST['head_office_amount'] ?? 0);

    if ($staffNumber === '') {
        $errors[] = 'Staff number is required.';
    }

    if ($surname === '' || $firstName === '') {
        $errors[] = 'Surname and first name are required.';
    }

    if ($employmentType === '') {
        $errors[] = 'Employment type is required.';
    }

    if ($pensionClassification === '') {
        $errors[] = 'Pension classification is required.';
    }

    if ($employmentDate === '') {
        $errors[] = 'Employment date is required.';
    }

    if ($employeeCode === '') {
        $employeeCode = 'EMP-' . date('Ymd-His');
    }

    if (!$errors) {
        $db = database_connection();

        if (!$db) {
            $errors[] = 'Database connection is not available. Configure MySQL and apply the schema first.';
        } else {
            try {
                $db->beginTransaction();

                $db->query(
                    'INSERT INTO employees (
                        employee_code,
                        staff_number,
                        surname,
                        first_name,
                        middle_name,
                        email,
                        phone,
                        employment_type,
                        employee_status,
                        pension_classification,
                        pension_eligible,
                        taxable,
                        hmo_eligible,
                        loan_eligible,
                        advance_eligible,
                        allowance_eligible,
                        bonus_eligible,
                        employment_date,
                        created_at,
                        updated_at
                    ) VALUES (
                        :employee_code,
                        :staff_number,
                        :surname,
                        :first_name,
                        :middle_name,
                        :email,
                        :phone,
                        :employment_type,
                        :employee_status,
                        :pension_classification,
                        :pension_eligible,
                        :taxable,
                        :hmo_eligible,
                        :loan_eligible,
                        :advance_eligible,
                        :allowance_eligible,
                        :bonus_eligible,
                        :employment_date,
                        NOW(),
                        NOW()
                    )'
                );
                $db->bind(':employee_code', $employeeCode);
                $db->bind(':staff_number', $staffNumber);
                $db->bind(':surname', $surname);
                $db->bind(':first_name', $firstName);
                $db->bind(':middle_name', $middleName ?: null);
                $db->bind(':email', $email ?: null);
                $db->bind(':phone', $phone ?: null);
                $db->bind(':employment_type', $employmentType);
                $db->bind(':employee_status', $employeeStatus);
                $db->bind(':pension_classification', $pensionClassification);
                $db->bind(':pension_eligible', checkbox_value('pension_eligible'));
                $db->bind(':taxable', checkbox_value('taxable'));
                $db->bind(':hmo_eligible', checkbox_value('hmo_eligible'));
                $db->bind(':loan_eligible', checkbox_value('loan_eligible'));
                $db->bind(':advance_eligible', checkbox_value('advance_eligible'));
                $db->bind(':allowance_eligible', checkbox_value('allowance_eligible'));
                $db->bind(':bonus_eligible', checkbox_value('bonus_eligible'));
                $db->bind(':employment_date', $employmentDate);
                $db->execute();

                $employeeId = (int) $db->lastInsertId();

                if ($basicSalary > 0) {
                    $db->query(
                        'INSERT INTO employee_salary_history (
                            employee_id,
                            effective_from,
                            amount,
                            salary_structure_name,
                            created_at
                        ) VALUES (
                            :employee_id,
                            :effective_from,
                            :amount,
                            :salary_structure_name,
                            NOW()
                        )'
                    );
                    $db->bind(':employee_id', $employeeId);
                    $db->bind(':effective_from', $employmentDate);
                    $db->bind(':amount', $basicSalary);
                    $db->bind(':salary_structure_name', 'Initial Salary');
                    $db->execute();
                }

                if ($localAmount > 0) {
                    $db->query(
                        'INSERT INTO employee_salary_sources (
                            employee_id,
                            source_type,
                            source_name,
                            amount,
                            is_pensionable,
                            is_taxable,
                            effective_from,
                            created_at
                        ) VALUES (
                            :employee_id,
                            :source_type,
                            :source_name,
                            :amount,
                            :is_pensionable,
                            :is_taxable,
                            :effective_from,
                            NOW()
                        )'
                    );
                    $db->bind(':employee_id', $employeeId);
                    $db->bind(':source_type', 'LOCAL');
                    $db->bind(':source_name', 'Local Office');
                    $db->bind(':amount', $localAmount);
                    $db->bind(':is_pensionable', checkbox_value('pension_eligible'));
                    $db->bind(':is_taxable', checkbox_value('taxable'));
                    $db->bind(':effective_from', $employmentDate);
                    $db->execute();
                }

                if ($headOfficeAmount > 0) {
                    $db->query(
                        'INSERT INTO employee_salary_sources (
                            employee_id,
                            source_type,
                            source_name,
                            amount,
                            is_pensionable,
                            is_taxable,
                            effective_from,
                            created_at
                        ) VALUES (
                            :employee_id,
                            :source_type,
                            :source_name,
                            :amount,
                            :is_pensionable,
                            :is_taxable,
                            :effective_from,
                            NOW()
                        )'
                    );
                    $db->bind(':employee_id', $employeeId);
                    $db->bind(':source_type', 'HEAD_OFFICE');
                    $db->bind(':source_name', 'Head Office');
                    $db->bind(':amount', $headOfficeAmount);
                    $db->bind(':is_pensionable', checkbox_value('pension_eligible'));
                    $db->bind(':is_taxable', checkbox_value('taxable'));
                    $db->bind(':effective_from', $employmentDate);
                    $db->execute();
                }

                audit_log(
                    'PAY',
                    'EMPLOYEE_CREATED',
                    $employeeCode,
                    array(),
                    array(
                        'staff_number' => $staffNumber,
                        'employment_type' => $employmentType,
                        'pension_classification' => $pensionClassification,
                    )
                );

                $db->commit();
                set_flash('success', 'Employee created. Continue with payroll setup.');
                redirect('hr/employees/payroll_setup.php?employee_id=' . $employeeId);
            } catch (Throwable $exception) {
                $db->rollBack();
                $errors[] = 'Unable to save employee: ' . $exception->getMessage();
            }
        }
    }
}

require BASE_PATH . '/includes/header.php';
?>

<section class="two-column">
    <div class="form-panel">
        <p class="eyebrow">Employee Setup</p>
        <h2 class="card-title">Capture payroll-ready staff data</h2>

        <?php if ($errors): ?>
            <div class="flash flash-error">
                <span><?= e(implode(' ', $errors)) ?></span>
            </div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">

            <div class="form-grid">
                <div class="field">
                    <label for="staff_number">Staff Number</label>
                    <input id="staff_number" name="staff_number" value="<?= e((string) old('staff_number')) ?>" required>
                </div>
                <div class="field">
                    <label for="employee_code">Employee Code</label>
                    <input id="employee_code" name="employee_code" value="<?= e((string) old('employee_code')) ?>" placeholder="Auto-generated if blank">
                </div>
                <div class="field">
                    <label for="surname">Surname</label>
                    <input id="surname" name="surname" value="<?= e((string) old('surname')) ?>" required>
                </div>
                <div class="field">
                    <label for="first_name">First Name</label>
                    <input id="first_name" name="first_name" value="<?= e((string) old('first_name')) ?>" required>
                </div>
                <div class="field">
                    <label for="middle_name">Middle Name</label>
                    <input id="middle_name" name="middle_name" value="<?= e((string) old('middle_name')) ?>">
                </div>
                <div class="field">
                    <label for="employment_date">Employment Date</label>
                    <input id="employment_date" type="date" name="employment_date" value="<?= e((string) old('employment_date', date('Y-m-d'))) ?>" required>
                </div>
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" value="<?= e((string) old('email')) ?>">
                </div>
                <div class="field">
                    <label for="phone">Phone</label>
                    <input id="phone" name="phone" value="<?= e((string) old('phone')) ?>">
                </div>
                <div class="field">
                    <label for="employment_type">Employment Type</label>
                    <select id="employment_type" name="employment_type" required>
                        <option value="">Select type</option>
                        <?php foreach (employment_type_options() as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= old('employment_type') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="employee_status">Employee Status</label>
                    <select id="employee_status" name="employee_status">
                        <?php foreach (employee_status_options() as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= old('employee_status', 'ACTIVE') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="pension_classification">Pension Classification</label>
                    <select id="pension_classification" name="pension_classification" data-pension-classification required>
                        <option value="">Select pension class</option>
                        <?php foreach (pension_classification_options() as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= old('pension_classification') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="basic_salary">Initial Basic Salary</label>
                    <input id="basic_salary" name="basic_salary" value="<?= e((string) old('basic_salary', '0.00')) ?>">
                </div>
            </div>

            <div class="form-section">
                <p class="eyebrow">Eligibility Flags</p>
                <div class="checkbox-grid">
                    <label class="checkbox-card"><input type="checkbox" name="pension_eligible" <?= old('pension_eligible', 'on') ? 'checked' : '' ?>> Pension eligible</label>
                    <label class="checkbox-card"><input type="checkbox" name="taxable" <?= old('taxable', 'on') ? 'checked' : '' ?>> Taxable</label>
                    <label class="checkbox-card"><input type="checkbox" name="hmo_eligible" <?= old('hmo_eligible', 'on') ? 'checked' : '' ?>> HMO eligible</label>
                    <label class="checkbox-card"><input type="checkbox" name="loan_eligible" <?= old('loan_eligible', 'on') ? 'checked' : '' ?>> Loan eligible</label>
                    <label class="checkbox-card"><input type="checkbox" name="advance_eligible" <?= old('advance_eligible', 'on') ? 'checked' : '' ?>> Advance eligible</label>
                    <label class="checkbox-card"><input type="checkbox" name="allowance_eligible" <?= old('allowance_eligible', 'on') ? 'checked' : '' ?>> Allowance eligible</label>
                    <label class="checkbox-card"><input type="checkbox" name="bonus_eligible" <?= old('bonus_eligible', 'on') ? 'checked' : '' ?>> Bonus eligible</label>
                </div>
            </div>

            <div class="form-section hidden" data-half-pensional-panel>
                <p class="eyebrow">Transferred / Seconded Salary Sources</p>
                <div class="form-grid">
                    <div class="field">
                        <label for="head_office_amount">Head Office Remuneration</label>
                        <input id="head_office_amount" name="head_office_amount" value="<?= e((string) old('head_office_amount', '0.00')) ?>">
                        <small>Use for the part still earned from head office.</small>
                    </div>
                    <div class="field">
                        <label for="local_amount">Local Office Remuneration</label>
                        <input id="local_amount" name="local_amount" value="<?= e((string) old('local_amount', '0.00')) ?>">
                        <small>Use for the part now earned from this branch/ministry.</small>
                    </div>
                </div>
            </div>

            <button type="submit">Save employee</button>
        </form>
    </div>

    <div class="panel">
        <p class="eyebrow">Next Step</p>
        <h3 class="card-title">After save</h3>
        <div class="split-note">
            <strong>1. Save employee</strong>
            <span class="muted">Employee master record and salary source records are created.</span>
        </div>
        <div class="split-note">
            <strong>2. Complete payroll setup</strong>
            <span class="muted">Assign pension, tax, and HMO records for the employee.</span>
        </div>
        <div class="split-note">
            <strong>3. Include in payroll period</strong>
            <span class="muted">The employee becomes available during payroll calculation.</span>
        </div>
    </div>
</section>

<?php require BASE_PATH . '/includes/footer.php'; ?>

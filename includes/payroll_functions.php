<?php

declare(strict_types=1);

function employment_type_options(): array
{
    return array(
        'PERMANENT' => 'Permanent',
        'CONTRACT' => 'Contract',
        'TEMPORARY' => 'Temporary',
        'SECONDMENT' => 'Seconded',
        'TRANSFER' => 'Transferred',
        'PART_TIME' => 'Part-Time',
        'CASUAL' => 'Casual',
        'INTERN' => 'Intern',
    );
}

function pension_classification_options(): array
{
    return array(
        'FULL_PENSIONABLE' => 'Full Pensionable',
        'HALF_PENSIONABLE' => 'Half Pensionable',
        'NON_PENSIONABLE' => 'Non-Pensionable',
        'EXEMPT' => 'Exempt',
        'CUSTOM' => 'Custom',
    );
}

function employee_status_options(): array
{
    return array(
        'ACTIVE' => 'Active',
        'ON_LEAVE' => 'On Leave',
        'SUSPENDED' => 'Suspended',
        'TERMINATED' => 'Terminated',
        'RETIRED' => 'Retired',
    );
}

function payroll_period_status_options(): array
{
    return array(
        'OPEN' => 'Open',
        'PROCESSING' => 'Processing',
        'CALCULATED' => 'Calculated',
        'UNDER_REVIEW' => 'Under Review',
        'APPROVED' => 'Approved',
        'POSTED' => 'Posted',
        'PAID' => 'Paid',
        'CLOSED' => 'Closed',
        'CANCELLED' => 'Cancelled',
    );
}

function payroll_run_status_options(): array
{
    return array(
        'DRAFT' => 'Draft',
        'PROCESSING' => 'Processing',
        'CALCULATED' => 'Calculated',
        'UNDER_REVIEW' => 'Under Review',
        'APPROVED' => 'Approved',
        'POSTED' => 'Posted',
        'PAID' => 'Paid',
        'CLOSED' => 'Closed',
    );
}

function normalize_money_value(mixed $value): float
{
    if ($value === null || $value === '') {
        return 0.0;
    }

    return (float) str_replace(',', '', (string) $value);
}

function calculate_pensionable_income(array $salarySources, array $earnings, string $classification): float
{
    if (in_array($classification, array('NON_PENSIONABLE', 'EXEMPT'), true)) {
        return 0.0;
    }

    $sourceTotal = 0.0;
    foreach ($salarySources as $source) {
        if (!empty($source['is_pensionable'])) {
            $sourceTotal += (float) ($source['amount'] ?? 0);
        }
    }

    if ($sourceTotal > 0) {
        return $sourceTotal;
    }

    $earningsTotal = 0.0;
    foreach ($earnings as $earning) {
        if (!empty($earning['is_pensionable'])) {
            $earningsTotal += (float) ($earning['amount'] ?? 0);
        }
    }

    return $earningsTotal;
}

function calculate_pension(float $pensionableIncome, float $employeeRate, float $employerRate): array
{
    return array(
        'employee' => round(($pensionableIncome * $employeeRate) / 100, 2),
        'employer' => round(($pensionableIncome * $employerRate) / 100, 2),
    );
}

function calculate_taxable_income(float $grossSalary, float $pensionEmployee = 0.0, float $reliefs = 0.0): float
{
    return max(0, round($grossSalary - $pensionEmployee - $reliefs, 2));
}

function calculate_tax_from_bands(float $taxableIncome, array $bands): float
{
    $tax = 0.0;
    $balance = $taxableIncome;

    foreach ($bands as $band) {
        $min = (float) ($band['band_min'] ?? 0);
        $max = $band['band_max'] !== null ? (float) $band['band_max'] : null;
        $rate = (float) ($band['rate_percent'] ?? 0);

        if ($taxableIncome <= $min) {
            continue;
        }

        $taxableSlice = $max === null
            ? $balance
            : min($balance, $max - $min);

        if ($taxableSlice <= 0) {
            continue;
        }

        $tax += ($taxableSlice * $rate) / 100;
        $balance -= $taxableSlice;

        if ($balance <= 0) {
            break;
        }
    }

    return round($tax, 2);
}

function calculate_hmo(float $basisAmount, string $method, float $value): float
{
    if ($method === 'PERCENTAGE') {
        return round(($basisAmount * $value) / 100, 2);
    }

    return round($value, 2);
}

function calculate_employee_payroll(array $context): array
{
    $grossSalary = (float) ($context['gross_salary'] ?? 0);
    $classification = (string) ($context['pension_classification'] ?? 'NON_PENSIONABLE');
    $salarySources = $context['salary_sources'] ?? array();
    $earnings = $context['earnings'] ?? array();
    $employeeRate = (float) ($context['pension_employee_rate'] ?? 0);
    $employerRate = (float) ($context['pension_employer_rate'] ?? 0);
    $hmoMethod = (string) ($context['hmo_method'] ?? 'FIXED');
    $hmoValue = (float) ($context['hmo_value'] ?? 0);
    $otherDeductions = (float) ($context['other_deductions'] ?? 0);
    $reliefs = (float) ($context['reliefs'] ?? 0);
    $taxBands = $context['tax_bands'] ?? array();

    $pensionableIncome = calculate_pensionable_income($salarySources, $earnings, $classification);
    $pension = calculate_pension($pensionableIncome, $employeeRate, $employerRate);
    $taxableIncome = calculate_taxable_income($grossSalary, $pension['employee'], $reliefs);
    $tax = calculate_tax_from_bands($taxableIncome, $taxBands);
    $hmo = calculate_hmo($grossSalary, $hmoMethod, $hmoValue);
    $totalDeductions = round($pension['employee'] + $tax + $hmo + $otherDeductions, 2);

    return array(
        'gross_salary' => round($grossSalary, 2),
        'pensionable_income' => $pensionableIncome,
        'pension_employee' => $pension['employee'],
        'pension_employer' => $pension['employer'],
        'taxable_income' => $taxableIncome,
        'tax' => $tax,
        'hmo' => $hmo,
        'total_deductions' => $totalDeductions,
        'net_salary' => round($grossSalary - $totalDeductions, 2),
        'employer_cost' => round($grossSalary + $pension['employer'], 2),
    );
}

function employee_full_name(array $employee): string
{
    return trim(
        (string) ($employee['surname'] ?? '') . ' ' .
        (string) ($employee['first_name'] ?? '') . ' ' .
        (string) ($employee['middle_name'] ?? '')
    );
}

function fetch_payroll_components(): array
{
    return db_select('SELECT * FROM payroll_components ORDER BY component_type, component_name');
}

function fetch_payroll_component_map(): array
{
    $components = fetch_payroll_components();
    $map = array();

    foreach ($components as $component) {
        $map[$component['component_code']] = $component;
    }

    return $map;
}

function fetch_pension_schemes(): array
{
    return db_select('SELECT * FROM pension_schemes ORDER BY effective_from DESC, scheme_name ASC');
}

function fetch_pfas(): array
{
    return db_select('SELECT * FROM pension_pfas ORDER BY pfa_name ASC');
}

function fetch_tax_schemes(): array
{
    return db_select('SELECT * FROM tax_schemes ORDER BY effective_from DESC, scheme_name ASC');
}

function fetch_hmo_providers(): array
{
    return db_select('SELECT * FROM hmo_providers ORDER BY provider_name ASC');
}

function fetch_hmo_plans(): array
{
    return db_select(
        'SELECT hp.*, hpv.provider_name
         FROM hmo_plans hp
         INNER JOIN hmo_providers hpv ON hpv.id = hp.provider_id
         ORDER BY hpv.provider_name ASC, hp.plan_name ASC'
    );
}

function fetch_payroll_periods(): array
{
    return db_select('SELECT * FROM payroll_periods ORDER BY period_start DESC, id DESC');
}

function fetch_open_payroll_periods(): array
{
    return db_select(
        "SELECT *
         FROM payroll_periods
         WHERE status IN ('OPEN', 'PROCESSING', 'CALCULATED', 'UNDER_REVIEW')
         ORDER BY period_start DESC, id DESC"
    );
}

function fetch_payroll_period(int $periodId): array|false
{
    return db_select_one('SELECT * FROM payroll_periods WHERE id = :id', array(':id' => $periodId));
}

function fetch_payroll_runs(?int $periodId = null): array
{
    $sql = 'SELECT
                pr.*,
                pp.period_code,
                pp.pay_date
            FROM payroll_runs pr
            INNER JOIN payroll_periods pp ON pp.id = pr.payroll_period_id';
    $params = array();

    if ($periodId !== null) {
        $sql .= ' WHERE pr.payroll_period_id = :period_id';
        $params[':period_id'] = $periodId;
    }

    $sql .= ' ORDER BY pr.id DESC';

    return db_select($sql, $params);
}

function fetch_payroll_run(int $runId): array|false
{
    return db_select_one(
        'SELECT
            pr.*,
            pp.period_code,
            pp.period_start,
            pp.period_end,
            pp.pay_date,
            pp.status AS period_status
         FROM payroll_runs pr
         INNER JOIN payroll_periods pp ON pp.id = pr.payroll_period_id
         WHERE pr.id = :id',
        array(':id' => $runId)
    );
}

function fetch_payroll_run_items(int $runId): array
{
    return db_select(
        'SELECT
            pi.*,
            e.employee_code,
            e.staff_number,
            e.surname,
            e.first_name,
            e.middle_name,
            e.pension_classification
         FROM payroll_items pi
         INNER JOIN employees e ON e.id = pi.employee_id
         WHERE pi.payroll_run_id = :run_id
         ORDER BY e.surname ASC, e.first_name ASC',
        array(':run_id' => $runId)
    );
}

function fetch_payroll_item_details(int $payrollItemId): array
{
    return db_select(
        'SELECT *
         FROM payroll_item_details
         WHERE payroll_item_id = :payroll_item_id
         ORDER BY id ASC',
        array(':payroll_item_id' => $payrollItemId)
    );
}

function fetch_payroll_item(int $payrollItemId): array|false
{
    return db_select_one(
        'SELECT
            pi.*,
            pr.run_number,
            pr.status AS run_status,
            pp.period_code,
            pp.period_start,
            pp.period_end,
            pp.pay_date,
            e.employee_code,
            e.staff_number,
            e.surname,
            e.first_name,
            e.middle_name,
            e.pension_classification
         FROM payroll_items pi
         INNER JOIN payroll_runs pr ON pr.id = pi.payroll_run_id
         INNER JOIN payroll_periods pp ON pp.id = pr.payroll_period_id
         INNER JOIN employees e ON e.id = pi.employee_id
         WHERE pi.id = :id
         LIMIT 1',
        array(':id' => $payrollItemId)
    );
}

function fetch_employee_payroll_history(int $employeeId): array
{
    return db_select(
        'SELECT
            pi.*,
            pr.run_number,
            pr.status AS run_status,
            pp.period_code,
            pp.period_start,
            pp.period_end,
            pp.pay_date
         FROM payroll_items pi
         INNER JOIN payroll_runs pr ON pr.id = pi.payroll_run_id
         INNER JOIN payroll_periods pp ON pp.id = pr.payroll_period_id
         WHERE pi.employee_id = :employee_id
         ORDER BY pp.period_end DESC, pi.id DESC',
        array(':employee_id' => $employeeId)
    );
}

function fetch_active_employees_for_period(string $periodEnd): array
{
    return db_select(
        "SELECT *
         FROM employees
         WHERE employee_status IN ('ACTIVE', 'ON_LEAVE', 'SUSPENDED')
           AND employment_date <= :period_end
         ORDER BY surname ASC, first_name ASC",
        array(':period_end' => $periodEnd)
    );
}

function fetch_latest_basic_salary_record(int $employeeId, string $date): array|false
{
    return db_select_one(
        'SELECT *
         FROM employee_salary_history
         WHERE employee_id = :employee_id
           AND effective_from <= :effective_date
           AND (effective_to IS NULL OR effective_to >= :effective_date)
         ORDER BY effective_from DESC, id DESC
         LIMIT 1',
        array(
            ':employee_id' => $employeeId,
            ':effective_date' => $date,
        )
    );
}

function fetch_employee_salary_sources(int $employeeId, string $date): array
{
    return db_select(
        'SELECT *
         FROM employee_salary_sources
         WHERE employee_id = :employee_id
           AND effective_from <= :effective_date
           AND (effective_to IS NULL OR effective_to >= :effective_date)
         ORDER BY id ASC',
        array(
            ':employee_id' => $employeeId,
            ':effective_date' => $date,
        )
    );
}

function fetch_active_pension_scheme(string $date): array|false
{
    return db_select_one(
        'SELECT *
         FROM pension_schemes
         WHERE active_status = 1
           AND effective_from <= :effective_date
           AND (effective_to IS NULL OR effective_to >= :effective_date)
         ORDER BY effective_from DESC, id DESC
         LIMIT 1',
        array(':effective_date' => $date)
    );
}

function fetch_employee_pension_profile(int $employeeId, string $date): array|false
{
    return db_select_one(
        'SELECT
            ep.*,
            ps.scheme_name,
            ps.employee_rate,
            ps.employer_rate,
            pfa.pfa_name
         FROM employee_pension ep
         INNER JOIN pension_schemes ps ON ps.id = ep.pension_scheme_id
         LEFT JOIN pension_pfas pfa ON pfa.id = ep.pfa_id
         WHERE ep.employee_id = :employee_id
           AND ep.effective_from <= :effective_date
           AND (ep.effective_to IS NULL OR ep.effective_to >= :effective_date)
         ORDER BY ep.effective_from DESC, ep.id DESC
         LIMIT 1',
        array(
            ':employee_id' => $employeeId,
            ':effective_date' => $date,
        )
    );
}

function fetch_active_tax_scheme(string $date): array|false
{
    return db_select_one(
        'SELECT *
         FROM tax_schemes
         WHERE active_status = 1
           AND effective_from <= :effective_date
           AND (effective_to IS NULL OR effective_to >= :effective_date)
         ORDER BY effective_from DESC, id DESC
         LIMIT 1',
        array(':effective_date' => $date)
    );
}

function fetch_employee_tax_profile(int $employeeId, string $date): array|false
{
    return db_select_one(
        'SELECT
            etp.*,
            ts.scheme_name
         FROM employee_tax_profiles etp
         INNER JOIN tax_schemes ts ON ts.id = etp.tax_scheme_id
         WHERE etp.employee_id = :employee_id
           AND etp.effective_from <= :effective_date
           AND (etp.effective_to IS NULL OR etp.effective_to >= :effective_date)
         ORDER BY etp.effective_from DESC, etp.id DESC
         LIMIT 1',
        array(
            ':employee_id' => $employeeId,
            ':effective_date' => $date,
        )
    );
}

function fetch_tax_bands_for_scheme(int $schemeId): array
{
    return db_select(
        'SELECT *
         FROM tax_bands
         WHERE tax_scheme_id = :tax_scheme_id
         ORDER BY sequence_no ASC, id ASC',
        array(':tax_scheme_id' => $schemeId)
    );
}

function fetch_default_hmo_plan(): array|false
{
    return db_select_one(
        'SELECT hp.*, hpv.provider_name
         FROM hmo_plans hp
         INNER JOIN hmo_providers hpv ON hpv.id = hp.provider_id
         WHERE hp.active_status = 1
         ORDER BY hp.id ASC
         LIMIT 1'
    );
}

function fetch_employee_hmo_profile(int $employeeId, string $date): array|false
{
    return db_select_one(
        'SELECT
            eh.*,
            hp.plan_name,
            hp.employee_contribution,
            hp.employer_contribution,
            hpv.provider_name
         FROM employee_hmo eh
         INNER JOIN hmo_plans hp ON hp.id = eh.plan_id
         INNER JOIN hmo_providers hpv ON hpv.id = eh.provider_id
         WHERE eh.employee_id = :employee_id
           AND eh.effective_from <= :effective_date
           AND (eh.effective_to IS NULL OR eh.effective_to >= :effective_date)
         ORDER BY eh.effective_from DESC, eh.id DESC
         LIMIT 1',
        array(
            ':employee_id' => $employeeId,
            ':effective_date' => $date,
        )
    );
}

function fetch_employee_payroll_context(array $employee, string $periodEnd): array
{
    $basicSalaryRecord = fetch_latest_basic_salary_record((int) $employee['id'], $periodEnd);
    $basicSalary = (float) ($basicSalaryRecord['amount'] ?? 0);
    $salarySources = fetch_employee_salary_sources((int) $employee['id'], $periodEnd);
    $earnings = array();

    if ($salarySources) {
        foreach ($salarySources as $salarySource) {
            $earnings[] = array(
                'amount' => (float) $salarySource['amount'],
                'is_pensionable' => (int) $salarySource['is_pensionable'] === 1,
            );
        }
    } elseif ($basicSalary > 0) {
        $earnings[] = array(
            'amount' => $basicSalary,
            'is_pensionable' => (int) $employee['pension_eligible'] === 1,
        );
    }

    $grossSalary = $basicSalary;
    if ($salarySources) {
        $grossSalary = 0.0;
        foreach ($salarySources as $salarySource) {
            $grossSalary += (float) $salarySource['amount'];
        }
    }

    $pensionProfile = fetch_employee_pension_profile((int) $employee['id'], $periodEnd);
    if (!$pensionProfile) {
        $pensionProfile = fetch_active_pension_scheme($periodEnd);
    }

    $taxProfile = fetch_employee_tax_profile((int) $employee['id'], $periodEnd);
    if (!$taxProfile) {
        $taxProfile = fetch_active_tax_scheme($periodEnd);
    }

    $hmoProfile = fetch_employee_hmo_profile((int) $employee['id'], $periodEnd);
    if (!$hmoProfile) {
        $hmoProfile = fetch_default_hmo_plan();
    }

    $taxBands = array();
    $reliefs = 0.0;
    if ((int) $employee['taxable'] === 1) {
        if (!empty($taxProfile['tax_scheme_id'])) {
            $taxBands = fetch_tax_bands_for_scheme((int) $taxProfile['tax_scheme_id']);
            $reliefs = (float) ($taxProfile['relief_amount'] ?? 0);
        } elseif (!empty($taxProfile['id'])) {
            $taxBands = fetch_tax_bands_for_scheme((int) $taxProfile['id']);
        }
    }

    $employeePensionRate = 0.0;
    $employerPensionRate = 0.0;
    if ((int) $employee['pension_eligible'] === 1 && !in_array($employee['pension_classification'], array('NON_PENSIONABLE', 'EXEMPT'), true)) {
        $employeePensionRate = (float) ($pensionProfile['employee_rate'] ?? 0);
        $employerPensionRate = (float) ($pensionProfile['employer_rate'] ?? 0);
    }

    $hmoValue = 0.0;
    if ((int) $employee['hmo_eligible'] === 1) {
        $hmoValue = (float) ($hmoProfile['employee_contribution'] ?? 0);
    }

    $calculation = calculate_employee_payroll(array(
        'gross_salary' => $grossSalary,
        'pension_classification' => (string) $employee['pension_classification'],
        'salary_sources' => $salarySources,
        'earnings' => $earnings,
        'pension_employee_rate' => $employeePensionRate,
        'pension_employer_rate' => $employerPensionRate,
        'hmo_method' => 'FIXED',
        'hmo_value' => $hmoValue,
        'other_deductions' => 0.0,
        'reliefs' => $reliefs,
        'tax_bands' => $taxBands,
    ));

    return array(
        'employee' => $employee,
        'basic_salary' => $basicSalary,
        'salary_sources' => $salarySources,
        'gross_salary' => $grossSalary,
        'pension_profile' => $pensionProfile,
        'tax_profile' => $taxProfile,
        'hmo_profile' => $hmoProfile,
        'calculation' => $calculation,
    );
}

function next_payroll_run_number(int $periodId): int
{
    return (int) db_value(
        'SELECT COALESCE(MAX(run_number), 0) + 1 AS value
         FROM payroll_runs
         WHERE payroll_period_id = :period_id',
        array(':period_id' => $periodId)
    );
}

function update_payroll_period_status(int $periodId, string $status): bool
{
    return db_execute(
        'UPDATE payroll_periods
         SET status = :status, updated_at = NOW()
         WHERE id = :id',
        array(
            ':status' => $status,
            ':id' => $periodId,
        )
    );
}

function insert_payroll_item_detail(Database $db, int $payrollItemId, ?int $componentId, string $componentType, string $description, float $amount, float $rate = 0.0, string $basis = ''): void
{
    $db->query(
        'INSERT INTO payroll_item_details (
            payroll_item_id,
            component_id,
            component_type,
            description,
            quantity,
            rate,
            amount,
            calculation_basis,
            created_at
        ) VALUES (
            :payroll_item_id,
            :component_id,
            :component_type,
            :description,
            :quantity,
            :rate,
            :amount,
            :calculation_basis,
            NOW()
        )'
    );
    $db->bind(':payroll_item_id', $payrollItemId);
    $db->bind(':component_id', $componentId);
    $db->bind(':component_type', $componentType);
    $db->bind(':description', $description);
    $db->bind(':quantity', 1);
    $db->bind(':rate', $rate);
    $db->bind(':amount', $amount);
    $db->bind(':calculation_basis', $basis ?: null);
    $db->execute();
}

function calculate_and_store_payroll_run(int $periodId): array
{
    if (!user_can('PAY_PROCESS')) {
        throw new RuntimeException('You do not have permission to calculate payroll runs.');
    }

    $period = fetch_payroll_period($periodId);
    if (!$period) {
        throw new RuntimeException('Selected payroll period was not found.');
    }

    if (in_array($period['status'], array('CLOSED', 'CANCELLED'), true)) {
        throw new RuntimeException('This payroll period cannot be processed because it is already closed or cancelled.');
    }

    $employees = fetch_active_employees_for_period((string) $period['period_end']);
    if (!$employees) {
        throw new RuntimeException('No eligible employees were found for the selected payroll period.');
    }

    $db = database_connection();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    $componentMap = fetch_payroll_component_map();
    $processedEmployees = 0;
    $totalGross = 0.0;
    $totalDeductions = 0.0;
    $totalNet = 0.0;
    $totalEmployerCost = 0.0;

    $db->beginTransaction();

    try {
        update_payroll_period_status((int) $period['id'], 'PROCESSING');

        $db->query(
            'INSERT INTO payroll_runs (
                payroll_period_id,
                run_number,
                run_date,
                status,
                total_gross,
                total_deductions,
                total_net,
                total_employer_cost,
                created_by,
                created_at
            ) VALUES (
                :payroll_period_id,
                :run_number,
                NOW(),
                :status,
                0,
                0,
                0,
                0,
                :created_by,
                NOW()
            )'
        );
        $db->bind(':payroll_period_id', (int) $period['id']);
        $db->bind(':run_number', next_payroll_run_number((int) $period['id']));
        $db->bind(':status', 'PROCESSING');
        $db->bind(':created_by', current_user_id());
        $db->execute();

        $runId = (int) $db->lastInsertId();

        foreach ($employees as $employee) {
            $context = fetch_employee_payroll_context($employee, (string) $period['period_end']);
            $basicSalary = (float) $context['basic_salary'];
            $calculation = $context['calculation'];
            $grossSalary = (float) $calculation['gross_salary'];

            if ($grossSalary <= 0 && $basicSalary <= 0) {
                continue;
            }

            $db->query(
                'INSERT INTO payroll_items (
                    payroll_run_id,
                    employee_id,
                    basic_salary,
                    gross_salary,
                    total_earnings,
                    total_deductions,
                    pension_employee,
                    pension_employer,
                    tax_amount,
                    hmo_amount,
                    loan_amount,
                    other_deductions,
                    net_salary,
                    employer_cost,
                    status,
                    created_at
                ) VALUES (
                    :payroll_run_id,
                    :employee_id,
                    :basic_salary,
                    :gross_salary,
                    :total_earnings,
                    :total_deductions,
                    :pension_employee,
                    :pension_employer,
                    :tax_amount,
                    :hmo_amount,
                    :loan_amount,
                    :other_deductions,
                    :net_salary,
                    :employer_cost,
                    :status,
                    NOW()
                )'
            );
            $db->bind(':payroll_run_id', $runId);
            $db->bind(':employee_id', (int) $employee['id']);
            $db->bind(':basic_salary', $basicSalary);
            $db->bind(':gross_salary', $grossSalary);
            $db->bind(':total_earnings', $grossSalary);
            $db->bind(':total_deductions', (float) $calculation['total_deductions']);
            $db->bind(':pension_employee', (float) $calculation['pension_employee']);
            $db->bind(':pension_employer', (float) $calculation['pension_employer']);
            $db->bind(':tax_amount', (float) $calculation['tax']);
            $db->bind(':hmo_amount', (float) $calculation['hmo']);
            $db->bind(':loan_amount', 0);
            $db->bind(':other_deductions', 0);
            $db->bind(':net_salary', (float) $calculation['net_salary']);
            $db->bind(':employer_cost', (float) $calculation['employer_cost']);
            $db->bind(':status', 'CALCULATED');
            $db->execute();

            $payrollItemId = (int) $db->lastInsertId();

            if ($context['salary_sources']) {
                foreach ($context['salary_sources'] as $salarySource) {
                    insert_payroll_item_detail(
                        $db,
                        $payrollItemId,
                        null,
                        'EARNING',
                        (string) $salarySource['source_name'],
                        (float) $salarySource['amount'],
                        0.0,
                        'Salary source'
                    );
                }
            } else {
                insert_payroll_item_detail(
                    $db,
                    $payrollItemId,
                    $componentMap['BASIC']['id'] ?? null,
                    'EARNING',
                    'Basic Salary',
                    $basicSalary,
                    0.0,
                    'Latest salary history record'
                );
            }

            if ((float) $calculation['pension_employee'] > 0) {
                insert_payroll_item_detail(
                    $db,
                    $payrollItemId,
                    $componentMap['PENSION_EMP']['id'] ?? null,
                    'DEDUCTION',
                    'Pension Employee',
                    (float) $calculation['pension_employee'],
                    (float) ($context['pension_profile']['employee_rate'] ?? 0),
                    'Pensionable income ' . number_format((float) $calculation['pensionable_income'], 2)
                );
            }

            if ((float) $calculation['tax'] > 0) {
                insert_payroll_item_detail(
                    $db,
                    $payrollItemId,
                    $componentMap['PAYE']['id'] ?? null,
                    'DEDUCTION',
                    'PAYE Tax',
                    (float) $calculation['tax'],
                    0.0,
                    'Taxable income ' . number_format((float) $calculation['taxable_income'], 2)
                );
            }

            if ((float) $calculation['hmo'] > 0) {
                insert_payroll_item_detail(
                    $db,
                    $payrollItemId,
                    $componentMap['HMO_EMP']['id'] ?? null,
                    'DEDUCTION',
                    'HMO Employee',
                    (float) $calculation['hmo'],
                    0.0,
                    (string) ($context['hmo_profile']['plan_name'] ?? 'HMO Plan')
                );
            }

            $processedEmployees++;
            $totalGross += (float) $calculation['gross_salary'];
            $totalDeductions += (float) $calculation['total_deductions'];
            $totalNet += (float) $calculation['net_salary'];
            $totalEmployerCost += (float) $calculation['employer_cost'];
        }

        if ($processedEmployees === 0) {
            throw new RuntimeException('Employees were found, but none had salary data ready for payroll.');
        }

        $db->query(
            'UPDATE payroll_runs
             SET status = :status,
                 total_gross = :total_gross,
                 total_deductions = :total_deductions,
                 total_net = :total_net,
                 total_employer_cost = :total_employer_cost
             WHERE id = :id'
        );
        $db->bind(':status', 'CALCULATED');
        $db->bind(':total_gross', round($totalGross, 2));
        $db->bind(':total_deductions', round($totalDeductions, 2));
        $db->bind(':total_net', round($totalNet, 2));
        $db->bind(':total_employer_cost', round($totalEmployerCost, 2));
        $db->bind(':id', $runId);
        $db->execute();

        update_payroll_period_status((int) $period['id'], 'CALCULATED');

        audit_log(
            'PAY',
            'PAYROLL_RUN_CALCULATED',
            'RUN-' . $runId,
            array(),
            array(
                'period_code' => $period['period_code'],
                'employees_processed' => $processedEmployees,
                'total_net' => round($totalNet, 2),
            )
        );

        $db->commit();

        return array(
            'run_id' => $runId,
            'employees_processed' => $processedEmployees,
        );
    } catch (Throwable $exception) {
        $db->rollBack();
        update_payroll_period_status((int) $period['id'], 'OPEN');
        throw $exception;
    }
}

function transition_payroll_run_status(int $runId, string $action): string
{
    $run = fetch_payroll_run($runId);
    if (!$run) {
        throw new RuntimeException('Payroll run was not found.');
    }

    $currentStatus = (string) $run['status'];
    $periodId = (int) $run['payroll_period_id'];
    $db = database_connection();

    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    $allowedTransitions = array(
        'submit_review' => array('from' => array('CALCULATED'), 'to' => 'UNDER_REVIEW', 'period' => 'UNDER_REVIEW'),
        'approve' => array('from' => array('UNDER_REVIEW', 'CALCULATED'), 'to' => 'APPROVED', 'period' => 'APPROVED'),
        'post' => array('from' => array('APPROVED'), 'to' => 'POSTED', 'period' => 'POSTED'),
        'pay' => array('from' => array('POSTED'), 'to' => 'PAID', 'period' => 'PAID'),
        'close' => array('from' => array('PAID', 'POSTED', 'APPROVED'), 'to' => 'CLOSED', 'period' => 'CLOSED'),
    );
    $permissionMap = array(
        'submit_review' => 'PAY_PROCESS',
        'approve' => 'PAY_APPROVE',
        'post' => 'PAY_POST',
        'pay' => 'PAY_POST',
        'close' => 'PAY_POST',
    );

    if (!isset($allowedTransitions[$action])) {
        throw new RuntimeException('Unsupported payroll action.');
    }

    if ($action === 'approve') {
        if (!user_can('PAY_APPROVE') && !user_can('MGT_PAYROLL_APPROVE')) {
            throw new RuntimeException('You do not have permission to approve payroll runs.');
        }
    } elseif (isset($permissionMap[$action]) && !user_can($permissionMap[$action])) {
        throw new RuntimeException('You do not have permission to perform this payroll action.');
    }

    $transition = $allowedTransitions[$action];
    if (!in_array($currentStatus, $transition['from'], true)) {
        throw new RuntimeException('This payroll run cannot move to the requested stage from its current status.');
    }

    $db->beginTransaction();

    try {
        if ($action === 'post') {
            post_payroll_run_to_journal($runId);
        }

        $extraFields = array();
        if ($action === 'approve') {
            $extraFields[] = 'approved_by = :approved_by';
            $extraFields[] = 'approved_at = NOW()';
        }

        if ($action === 'post') {
            $extraFields[] = 'posted_at = NOW()';
        }

        if ($action === 'close') {
            $extraFields[] = 'closed_at = NOW()';
        }

        $sql = 'UPDATE payroll_runs SET status = :status';
        if ($extraFields) {
            $sql .= ', ' . implode(', ', $extraFields);
        }
        $sql .= ' WHERE id = :id';

        $db->query($sql);
        $db->bind(':status', $transition['to']);
        if ($action === 'approve') {
            $db->bind(':approved_by', current_user_id());
        }
        $db->bind(':id', $runId);
        $db->execute();

        update_payroll_period_status($periodId, $transition['period']);

        audit_log(
            'PAY',
            'PAYROLL_RUN_' . strtoupper($action),
            'RUN-' . $runId,
            array('status' => $currentStatus),
            array('status' => $transition['to'])
        );

        $db->commit();

        return $transition['to'];
    } catch (Throwable $exception) {
        $db->rollBack();
        throw $exception;
    }
}

function fetch_setup_summary(): array
{
    return array(
        'components' => table_count('payroll_components'),
        'pension_schemes' => table_count('pension_schemes'),
        'tax_schemes' => table_count('tax_schemes'),
        'hmo_providers' => table_count('hmo_providers'),
        'hmo_plans' => table_count('hmo_plans'),
        'chart_of_accounts' => table_count('chart_of_accounts'),
        'banks' => table_count('company_banks'),
        'posting_rules' => table_count('payroll_posting_rules'),
    );
}

function payroll_exception_summary(): array
{
    return array(
        'employees_without_salary' => (int) db_value(
            'SELECT COUNT(*) AS value
             FROM employees e
             WHERE e.employee_status IN (\'ACTIVE\', \'ON_LEAVE\', \'SUSPENDED\')
               AND NOT EXISTS (
                   SELECT 1
                   FROM employee_salary_history esh
                   WHERE esh.employee_id = e.id
               )'
        ),
        'pension_eligible_without_scheme' => (int) db_value(
            'SELECT COUNT(*) AS value
             FROM employees e
             WHERE e.pension_eligible = 1
               AND e.pension_classification NOT IN (\'NON_PENSIONABLE\', \'EXEMPT\')
               AND NOT EXISTS (
                   SELECT 1
                   FROM employee_pension ep
                   WHERE ep.employee_id = e.id
               )'
        ),
        'taxable_without_tax_profile' => (int) db_value(
            'SELECT COUNT(*) AS value
             FROM employees e
             WHERE e.taxable = 1
               AND NOT EXISTS (
                   SELECT 1
                   FROM employee_tax_profiles etp
                   WHERE etp.employee_id = e.id
               )'
        ),
        'hmo_eligible_without_hmo' => (int) db_value(
            'SELECT COUNT(*) AS value
             FROM employees e
             WHERE e.hmo_eligible = 1
               AND NOT EXISTS (
                   SELECT 1
                   FROM employee_hmo eh
                   WHERE eh.employee_id = e.id
               )'
        ),
    );
}

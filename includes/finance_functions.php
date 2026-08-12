<?php

declare(strict_types=1);

function finance_tables_ready(): bool
{
    return table_exists('chart_of_accounts')
        && table_exists('company_banks')
        && table_exists('payroll_posting_rules')
        && table_exists('journal_batches')
        && table_exists('journal_entries');
}

function account_type_options(): array
{
    return array(
        'ASSET' => 'Asset',
        'LIABILITY' => 'Liability',
        'EQUITY' => 'Equity',
        'INCOME' => 'Income',
        'EXPENSE' => 'Expense',
    );
}

function entry_side_options(): array
{
    return array(
        'DEBIT' => 'Debit',
        'CREDIT' => 'Credit',
    );
}

function payroll_posting_source_options(): array
{
    return array(
        'GROSS_SALARY' => 'Gross Salary',
        'PENSION_EMPLOYER' => 'Employer Pension',
        'NET_PAY' => 'Net Pay',
        'PENSION_EMPLOYEE' => 'Employee Pension',
        'PAYE' => 'PAYE Tax',
        'HMO' => 'HMO Deduction',
    );
}

function fetch_chart_of_accounts(bool $activeOnly = false): array
{
    if (!table_exists('chart_of_accounts')) {
        return array();
    }

    $sql = 'SELECT *
            FROM chart_of_accounts';
    $params = array();

    if ($activeOnly) {
        $sql .= ' WHERE active_status = :active_status';
        $params[':active_status'] = 1;
    }

    $sql .= ' ORDER BY account_code ASC';

    return db_select($sql, $params);
}

function fetch_bank_chart_accounts(): array
{
    if (!table_exists('chart_of_accounts')) {
        return array();
    }

    return db_select(
        'SELECT *
         FROM chart_of_accounts
         WHERE active_status = 1
           AND is_bank_account = 1
         ORDER BY account_code ASC'
    );
}

function fetch_company_banks(): array
{
    if (!table_exists('company_banks')) {
        return array();
    }

    return db_select(
        'SELECT
            cb.*,
            coa.account_code,
            coa.account_name AS gl_account_name
         FROM company_banks cb
         INNER JOIN chart_of_accounts coa ON coa.id = cb.chart_account_id
         ORDER BY cb.bank_name ASC, cb.account_name ASC'
    );
}

function fetch_payroll_posting_rules(): array
{
    if (!table_exists('payroll_posting_rules')) {
        return array();
    }

    return db_select(
        'SELECT
            ppr.*,
            coa.account_code,
            coa.account_name
         FROM payroll_posting_rules ppr
         INNER JOIN chart_of_accounts coa ON coa.id = ppr.chart_account_id
         ORDER BY ppr.sort_order ASC, ppr.id ASC'
    );
}

function fetch_journal_batches(int $limit = 20): array
{
    if (!table_exists('journal_batches')) {
        return array();
    }

    return db_select(
        'SELECT
            jb.*,
            u.full_name AS created_by_name
         FROM journal_batches jb
         LEFT JOIN users u ON u.id = jb.created_by
         ORDER BY jb.id DESC
         LIMIT ' . (int) $limit
    );
}

function fetch_journal_batch(int $batchId): array|false
{
    if (!table_exists('journal_batches')) {
        return false;
    }

    return db_select_one(
        'SELECT
            jb.*,
            u.full_name AS created_by_name
         FROM journal_batches jb
         LEFT JOIN users u ON u.id = jb.created_by
         WHERE jb.id = :id
         LIMIT 1',
        array(':id' => $batchId)
    );
}

function fetch_journal_entries(int $batchId): array
{
    if (!table_exists('journal_entries')) {
        return array();
    }

    return db_select(
        'SELECT
            je.*,
            coa.account_code,
            coa.account_name
         FROM journal_entries je
         INNER JOIN chart_of_accounts coa ON coa.id = je.chart_account_id
         WHERE je.journal_batch_id = :journal_batch_id
         ORDER BY je.line_no ASC, je.id ASC',
        array(':journal_batch_id' => $batchId)
    );
}

function fetch_journal_batch_for_payroll_run(int $runId): array|false
{
    if (!table_exists('journal_batches')) {
        return false;
    }

    return db_select_one(
        'SELECT *
         FROM journal_batches
         WHERE source_module = :source_module
           AND source_reference = :source_reference
         LIMIT 1',
        array(
            ':source_module' => 'PAY',
            ':source_reference' => 'RUN-' . $runId,
        )
    );
}

function payroll_run_posting_totals(int $runId): array
{
    $totals = db_select_one(
        'SELECT
            COALESCE(SUM(gross_salary), 0) AS gross_salary,
            COALESCE(SUM(pension_employee), 0) AS pension_employee,
            COALESCE(SUM(pension_employer), 0) AS pension_employer,
            COALESCE(SUM(tax_amount), 0) AS paye,
            COALESCE(SUM(hmo_amount), 0) AS hmo,
            COALESCE(SUM(net_salary), 0) AS net_pay
         FROM payroll_items
         WHERE payroll_run_id = :payroll_run_id',
        array(':payroll_run_id' => $runId)
    );

    return array(
        'GROSS_SALARY' => (float) ($totals['gross_salary'] ?? 0),
        'PENSION_EMPLOYEE' => (float) ($totals['pension_employee'] ?? 0),
        'PENSION_EMPLOYER' => (float) ($totals['pension_employer'] ?? 0),
        'PAYE' => (float) ($totals['paye'] ?? 0),
        'HMO' => (float) ($totals['hmo'] ?? 0),
        'NET_PAY' => (float) ($totals['net_pay'] ?? 0),
    );
}

function post_payroll_run_to_journal(int $runId): array
{
    if (!finance_tables_ready()) {
        throw new RuntimeException('Finance tables are not ready. Re-run the installer to create the bookkeeping tables.');
    }

    $run = fetch_payroll_run($runId);
    if (!$run) {
        throw new RuntimeException('Payroll run was not found.');
    }

    $existingBatch = fetch_journal_batch_for_payroll_run($runId);
    if ($existingBatch) {
        return array(
            'batch_id' => (int) $existingBatch['id'],
            'batch_code' => (string) $existingBatch['batch_code'],
            'created' => false,
        );
    }

    $rules = fetch_payroll_posting_rules();
    if (!$rules) {
        throw new RuntimeException('No payroll posting rules are configured. Set up payroll posting rules first.');
    }

    $amountMap = payroll_run_posting_totals($runId);
    $lines = array();
    $totalDebit = 0.0;
    $totalCredit = 0.0;

    foreach ($rules as $rule) {
        if ((int) ($rule['active_status'] ?? 0) !== 1) {
            continue;
        }

        $amount = (float) ($amountMap[(string) $rule['source_code']] ?? 0);
        if ($amount <= 0) {
            continue;
        }

        $line = array(
            'chart_account_id' => (int) $rule['chart_account_id'],
            'entry_type' => (string) $rule['entry_side'],
            'amount' => round($amount, 2),
            'narration' => (string) $rule['rule_name'] . ' for ' . (string) $run['period_code'] . ' payroll run #' . (string) $run['run_number'],
        );
        $lines[] = $line;

        if ($line['entry_type'] === 'DEBIT') {
            $totalDebit += $line['amount'];
        } else {
            $totalCredit += $line['amount'];
        }
    }

    if (!$lines) {
        throw new RuntimeException('Payroll posting rules did not produce any journal lines for this run.');
    }

    if (round($totalDebit, 2) !== round($totalCredit, 2)) {
        throw new RuntimeException('Payroll posting is out of balance. Review the posting rules before posting this run.');
    }

    $db = database_connection();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    $batchCode = 'PAY-' . preg_replace('/[^A-Z0-9]/', '', strtoupper((string) $run['period_code'])) . '-R' . (string) $run['run_number'];

    $db->query(
        'INSERT INTO journal_batches (
            batch_code,
            source_module,
            source_reference,
            description,
            journal_date,
            total_debit,
            total_credit,
            status,
            created_by,
            created_at
        ) VALUES (
            :batch_code,
            :source_module,
            :source_reference,
            :description,
            :journal_date,
            :total_debit,
            :total_credit,
            :status,
            :created_by,
            NOW()
        )'
    );
    $db->bind(':batch_code', $batchCode);
    $db->bind(':source_module', 'PAY');
    $db->bind(':source_reference', 'RUN-' . $runId);
    $db->bind(':description', 'Payroll posting for ' . (string) $run['period_code'] . ' run #' . (string) $run['run_number']);
    $db->bind(':journal_date', (string) $run['pay_date']);
    $db->bind(':total_debit', round($totalDebit, 2));
    $db->bind(':total_credit', round($totalCredit, 2));
    $db->bind(':status', 'POSTED');
    $db->bind(':created_by', current_user_id());
    $db->execute();

    $batchId = (int) $db->lastInsertId();
    $lineNo = 1;

    foreach ($lines as $line) {
        $db->query(
            'INSERT INTO journal_entries (
                journal_batch_id,
                line_no,
                chart_account_id,
                entry_type,
                amount,
                narration,
                payroll_run_id,
                created_at
            ) VALUES (
                :journal_batch_id,
                :line_no,
                :chart_account_id,
                :entry_type,
                :amount,
                :narration,
                :payroll_run_id,
                NOW()
            )'
        );
        $db->bind(':journal_batch_id', $batchId);
        $db->bind(':line_no', $lineNo);
        $db->bind(':chart_account_id', $line['chart_account_id']);
        $db->bind(':entry_type', $line['entry_type']);
        $db->bind(':amount', $line['amount']);
        $db->bind(':narration', $line['narration']);
        $db->bind(':payroll_run_id', $runId);
        $db->execute();
        $lineNo++;
    }

    audit_log(
        'FIN',
        'PAYROLL_POSTED_TO_GL',
        'RUN-' . $runId,
        array(),
        array(
            'batch_code' => $batchCode,
            'journal_batch_id' => $batchId,
            'total_debit' => round($totalDebit, 2),
            'total_credit' => round($totalCredit, 2),
        )
    );

    return array(
        'batch_id' => $batchId,
        'batch_code' => $batchCode,
        'created' => true,
    );
}

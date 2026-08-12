<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';

require_permission('PAY_PERIOD_OPEN', 'Only authorized payroll users can manage payroll periods.');

$pageTitle = 'Payroll Periods';
$activeSection = 'periods';
$errors = array();

if (is_post()) {
    if (!verify_csrf()) {
        $errors[] = 'Your session token is invalid. Refresh the page and try again.';
    }

    $periodCode = trim((string) ($_POST['period_code'] ?? ''));
    $periodStart = trim((string) ($_POST['period_start'] ?? ''));
    $periodEnd = trim((string) ($_POST['period_end'] ?? ''));
    $payDate = trim((string) ($_POST['pay_date'] ?? ''));

    if ($periodCode === '' || $periodStart === '' || $periodEnd === '' || $payDate === '') {
        $errors[] = 'Period code, period start, period end, and pay date are required.';
    }

    if (!$errors) {
        $db = database_connection();

        if (!$db) {
            $errors[] = 'Database connection is not available. Configure MySQL and apply the schema first.';
        } else {
            try {
                $db->query(
                    'INSERT INTO payroll_periods (
                        period_code,
                        period_start,
                        period_end,
                        pay_date,
                        status,
                        created_at,
                        updated_at
                    ) VALUES (
                        :period_code,
                        :period_start,
                        :period_end,
                        :pay_date,
                        :status,
                        NOW(),
                        NOW()
                    )'
                );
                $db->bind(':period_code', $periodCode);
                $db->bind(':period_start', $periodStart);
                $db->bind(':period_end', $periodEnd);
                $db->bind(':pay_date', $payDate);
                $db->bind(':status', 'OPEN');
                $db->execute();

                audit_log('PAY', 'PAYROLL_PERIOD_CREATED', $periodCode, array(), array(
                    'period_start' => $periodStart,
                    'period_end' => $periodEnd,
                    'pay_date' => $payDate,
                ));

                set_flash('success', 'Payroll period created.');
                redirect('payroll/periods/index.php');
            } catch (Throwable $exception) {
                $errors[] = 'Unable to create payroll period: ' . $exception->getMessage();
            }
        }
    }
}

$periods = array();
$queryError = null;

try {
    $periods = db_select('SELECT period_code, period_start, period_end, pay_date, status, created_at FROM payroll_periods ORDER BY period_start DESC');
} catch (Throwable $exception) {
    $queryError = $exception->getMessage();
}

require BASE_PATH . '/includes/header.php';
?>

<section class="two-column">
    <div class="form-panel">
        <p class="eyebrow">Processing Control</p>
        <h2 class="card-title">Open a payroll period</h2>

        <?php if ($errors): ?>
            <div class="flash flash-error">
                <span><?= e(implode(' ', $errors)) ?></span>
            </div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">

            <div class="form-grid">
                <div class="field">
                    <label for="period_code">Period Code</label>
                    <input id="period_code" name="period_code" value="<?= e((string) old('period_code', date('Y-m'))) ?>" required>
                </div>
                <div class="field">
                    <label for="pay_date">Pay Date</label>
                    <input id="pay_date" type="date" name="pay_date" value="<?= e((string) old('pay_date', date('Y-m-t'))) ?>" required>
                </div>
                <div class="field">
                    <label for="period_start">Period Start</label>
                    <input id="period_start" type="date" name="period_start" value="<?= e((string) old('period_start', date('Y-m-01'))) ?>" required>
                </div>
                <div class="field">
                    <label for="period_end">Period End</label>
                    <input id="period_end" type="date" name="period_end" value="<?= e((string) old('period_end', date('Y-m-t'))) ?>" required>
                </div>
            </div>

            <button type="submit">Create period</button>
        </form>
    </div>

    <div class="panel">
        <p class="eyebrow">Next Action</p>
        <h3 class="card-title">Period workflow</h3>
        <div class="inline-list">
            <a class="button button-secondary" href="<?= e(url('payroll/process/index.php')) ?>">Go to payroll processing</a>
        </div>
    </div>
</section>

<section class="table-panel" style="margin-top: 18px;">
    <div class="table-toolbar">
        <div>
            <p class="eyebrow">Existing Periods</p>
            <h3 class="card-title">Payroll calendar</h3>
        </div>
    </div>

    <?php if ($queryError): ?>
        <div class="empty-state">
            The payroll period table is not available yet. Apply [database/schema.sql](/C:/xampp/htdocs/payroll/database/schema.sql) first.
        </div>
    <?php elseif (!$periods): ?>
        <div class="empty-state">
            No payroll periods have been opened yet.
        </div>
    <?php else: ?>
        <table>
            <thead>
            <tr>
                <th>Period</th>
                <th>Start</th>
                <th>End</th>
                <th>Pay Date</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($periods as $period): ?>
                <tr>
                    <td><strong><?= e($period['period_code']) ?></strong></td>
                    <td><?= e($period['period_start']) ?></td>
                    <td><?= e($period['period_end']) ?></td>
                    <td><?= e($period['pay_date']) ?></td>
                    <td><span class="badge <?= status_badge_class((string) $period['status']) ?>"><?= e($period['status']) ?></span></td>
                    <td><a class="button button-secondary" href="<?= e(url('payroll/process/index.php')) ?>">Process</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<?php require BASE_PATH . '/includes/footer.php'; ?>

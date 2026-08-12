<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';

require_permission('PAY_WORKSPACE_VIEW', 'Only payroll workspace users can access payroll processing.');

$pageTitle = 'Payroll Processing';
$activeSection = 'process';
$errors = array();
$canCalculatePayroll = user_can('PAY_PROCESS');

if (is_post()) {
    if (!verify_csrf()) {
        $errors[] = 'Your session token is invalid. Refresh the page and try again.';
    }

    $periodId = (int) ($_POST['payroll_period_id'] ?? 0);

    if ($periodId <= 0) {
        $errors[] = 'Select a payroll period before running payroll.';
    }

    if (!$errors) {
        try {
            $result = calculate_and_store_payroll_run($periodId);
            set_flash('success', 'Payroll calculated for ' . $result['employees_processed'] . ' employee(s).');
            redirect('payroll/process/view.php?run_id=' . $result['run_id']);
        } catch (Throwable $exception) {
            $errors[] = $exception->getMessage();
        }
    }
}

$openPeriods = fetch_open_payroll_periods();
$runs = fetch_payroll_runs();

require BASE_PATH . '/includes/header.php';
?>

<section class="two-column">
    <div class="form-panel">
        <p class="eyebrow">Run Payroll</p>
        <h2 class="card-title">Calculate a payroll run</h2>

        <?php if ($errors): ?>
            <div class="flash flash-error">
                <span><?= e(implode(' ', $errors)) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!db_available()): ?>
            <div class="empty-state">
                Database tables are not available yet. The administrator should run the installation flow first.
            </div>
        <?php elseif (!$canCalculatePayroll): ?>
            <div class="empty-state">
                Your role can review payroll history, but it cannot calculate a new payroll run.
            </div>
        <?php else: ?>
            <form method="post">
                <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                <div class="field">
                    <label for="payroll_period_id">Payroll Period</label>
                    <select id="payroll_period_id" name="payroll_period_id" required>
                        <option value="">Select period</option>
                        <?php foreach ($openPeriods as $period): ?>
                            <option value="<?= e((string) $period['id']) ?>" <?= (int) old('payroll_period_id') === (int) $period['id'] ? 'selected' : '' ?>>
                                <?= e($period['period_code']) ?> | <?= e($period['status']) ?> | <?= e($period['period_start']) ?> to <?= e($period['period_end']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit">Calculate payroll</button>
            </form>
        <?php endif; ?>
    </div>

    <div class="panel">
        <p class="eyebrow">Processing Stages</p>
        <h3 class="card-title">Run control</h3>
        <div class="badge-row">
            <?php foreach (payroll_run_status_options() as $status => $label): ?>
                <span class="badge <?= status_badge_class($status) ?>"><?= e($label) ?></span>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="table-panel" style="margin-top: 18px;">
    <div class="table-toolbar">
        <div>
            <p class="eyebrow">Recent Runs</p>
            <h3 class="card-title">Payroll history</h3>
        </div>
    </div>

    <?php if (!$runs): ?>
        <div class="empty-state">No payroll runs have been calculated yet.</div>
    <?php else: ?>
        <table>
            <thead>
            <tr>
                <th>Run</th>
                <th>Period</th>
                <th>Status</th>
                <th>Gross</th>
                <th>Deductions</th>
                <th>Net</th>
                <th>Action</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($runs as $run): ?>
                <tr>
                    <td>#<?= e((string) $run['run_number']) ?></td>
                    <td><?= e($run['period_code']) ?></td>
                    <td><span class="badge <?= status_badge_class((string) $run['status']) ?>"><?= e($run['status']) ?></span></td>
                    <td><?= format_money((float) $run['total_gross']) ?></td>
                    <td><?= format_money((float) $run['total_deductions']) ?></td>
                    <td><?= format_money((float) $run['total_net']) ?></td>
                    <td><a class="button button-secondary" href="<?= e(url('payroll/process/view.php?run_id=' . $run['id'])) ?>">Open</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<?php require BASE_PATH . '/includes/footer.php'; ?>

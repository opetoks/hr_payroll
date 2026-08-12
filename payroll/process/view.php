<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';

require_permission('PAY_WORKSPACE_VIEW', 'Only payroll workspace users can review payroll runs.');

$pageTitle = 'Payroll Run Review';
$activeSection = 'process';
$errors = array();
$runId = integer_query_string('run_id');
$canSubmitReview = user_can('PAY_PROCESS');
$canApproveRun = user_can('PAY_APPROVE') || user_can('MGT_PAYROLL_APPROVE');
$canPostRun = user_can('PAY_POST');

if ($runId <= 0) {
    $errors[] = 'Payroll run was not specified.';
}

if (is_post() && !$errors) {
    if (!verify_csrf()) {
        $errors[] = 'Your session token is invalid. Refresh the page and try again.';
    }

    $action = trim((string) ($_POST['workflow_action'] ?? ''));

    if (!$errors && $action !== '') {
        try {
            $newStatus = transition_payroll_run_status($runId, $action);
            set_flash('success', 'Payroll run moved to ' . $newStatus . '.');
            redirect('payroll/process/view.php?run_id=' . $runId);
        } catch (Throwable $exception) {
            $errors[] = $exception->getMessage();
        }
    }
}

$run = $runId > 0 ? fetch_payroll_run($runId) : false;
$items = $run ? fetch_payroll_run_items($runId) : array();
$journalBatch = $run ? fetch_journal_batch_for_payroll_run($runId) : false;

require BASE_PATH . '/includes/header.php';
?>

<?php if ($errors): ?>
    <div class="flash flash-error">
        <span><?= e(implode(' ', $errors)) ?></span>
    </div>
<?php endif; ?>

<?php if (!$run): ?>
    <div class="empty-state">The selected payroll run could not be found.</div>
<?php else: ?>
    <section class="metric-grid">
        <div class="metric-card">
            <span class="card-label">Run Status</span>
            <strong><?= e((string) $run['status']) ?></strong>
            <p><?= e($run['period_code']) ?> payroll run.</p>
        </div>
        <div class="metric-card">
            <span class="card-label">Net Pay</span>
            <strong><?= format_money((float) $run['total_net']) ?></strong>
            <p>Total net salary for this run.</p>
        </div>
        <div class="metric-card">
            <span class="card-label">Employer Cost</span>
            <strong><?= format_money((float) $run['total_employer_cost']) ?></strong>
            <p>Total organization cost including employer pension.</p>
        </div>
        <div class="metric-card">
            <span class="card-label">Journal Batch</span>
            <strong><?= $journalBatch ? e($journalBatch['batch_code']) : 'Pending' ?></strong>
            <p><?= $journalBatch ? 'Payroll has been posted into finance journals.' : 'Journal batch will be created when this run is posted.' ?></p>
        </div>
    </section>

    <section class="two-column" style="margin-top: 18px;">
        <div class="panel">
            <p class="eyebrow">Run Control</p>
            <h2 class="card-title">Workflow actions</h2>
            <form method="post">
                <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                <div class="inline-list">
                    <?php if ($run['status'] === 'CALCULATED'): ?>
                        <?php if ($canSubmitReview): ?>
                            <button type="submit" name="workflow_action" value="submit_review">Send for review</button>
                        <?php endif; ?>
                        <?php if ($canApproveRun): ?>
                            <button type="submit" name="workflow_action" value="approve">Approve</button>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php if ($run['status'] === 'UNDER_REVIEW' && $canApproveRun): ?>
                        <button type="submit" name="workflow_action" value="approve">Approve</button>
                    <?php endif; ?>
                    <?php if ($run['status'] === 'APPROVED' && $canPostRun): ?>
                        <button type="submit" name="workflow_action" value="post">Post</button>
                    <?php endif; ?>
                    <?php if ($run['status'] === 'POSTED' && $canPostRun): ?>
                        <button type="submit" name="workflow_action" value="pay">Mark paid</button>
                    <?php endif; ?>
                    <?php if ($canPostRun && in_array($run['status'], array('PAID', 'POSTED', 'APPROVED'), true)): ?>
                        <button type="submit" name="workflow_action" value="close">Close run</button>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="panel">
            <p class="eyebrow">Period</p>
            <h2 class="card-title"><?= e($run['period_code']) ?></h2>
            <table>
                <tbody>
                <tr>
                    <th>Start</th>
                    <td><?= e($run['period_start']) ?></td>
                </tr>
                <tr>
                    <th>End</th>
                    <td><?= e($run['period_end']) ?></td>
                </tr>
                <tr>
                    <th>Pay Date</th>
                    <td><?= e($run['pay_date']) ?></td>
                </tr>
                <tr>
                    <th>Period Status</th>
                    <td><span class="badge <?= status_badge_class((string) $run['period_status']) ?>"><?= e($run['period_status']) ?></span></td>
                </tr>
                </tbody>
            </table>
            <?php if ($journalBatch && (user_can('FIN_JOURNAL_VIEW') || user_can('AUDIT_VIEW') || is_system_admin_user())): ?>
                <div class="inline-list" style="margin-top: 16px;">
                    <a class="button button-secondary" href="<?= e(url('finance/journals/index.php?batch_id=' . $journalBatch['id'])) ?>">Open journal batch</a>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="table-panel" style="margin-top: 18px;">
        <div class="table-toolbar">
            <div>
                <p class="eyebrow">Calculated Items</p>
                <h3 class="card-title">Employee payroll lines</h3>
            </div>
        </div>

        <?php if (!$items): ?>
            <div class="empty-state">This run has no payroll items.</div>
        <?php else: ?>
            <table>
                <thead>
                <tr>
                    <th>Employee</th>
                    <th>Classification</th>
                    <th>Gross</th>
                    <th>Pension</th>
                    <th>Tax</th>
                    <th>HMO</th>
                    <th>Net</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td>
                            <strong><?= e(employee_full_name($item)) ?></strong><br>
                            <span class="muted"><?= e($item['employee_code']) ?> / <?= e($item['staff_number']) ?></span>
                        </td>
                        <td><?= e($item['pension_classification']) ?></td>
                        <td><?= format_money((float) $item['gross_salary']) ?></td>
                        <td><?= format_money((float) $item['pension_employee']) ?></td>
                        <td><?= format_money((float) $item['tax_amount']) ?></td>
                        <td><?= format_money((float) $item['hmo_amount']) ?></td>
                        <td><?= format_money((float) $item['net_salary']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php require BASE_PATH . '/includes/footer.php'; ?>

<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';

require_system_admin_user();

$pageTitle = 'Payroll Posting Rules';
$activeSection = 'finance';
$errors = array();

if (is_post()) {
    if (!verify_csrf()) {
        $errors[] = 'Your session token is invalid. Refresh the page and try again.';
    }

    $ruleIds = $_POST['rule_id'] ?? array();
    $chartAccountIds = $_POST['chart_account_id'] ?? array();
    $entrySides = $_POST['entry_side'] ?? array();
    $activeFlags = $_POST['active_status'] ?? array();

    if (!$errors) {
        try {
            foreach ($ruleIds as $index => $ruleId) {
                db_execute(
                    'UPDATE payroll_posting_rules
                     SET chart_account_id = :chart_account_id,
                         entry_side = :entry_side,
                         active_status = :active_status,
                         updated_at = NOW()
                     WHERE id = :id',
                    array(
                        ':chart_account_id' => (int) ($chartAccountIds[$index] ?? 0),
                        ':entry_side' => (string) ($entrySides[$index] ?? 'DEBIT'),
                        ':active_status' => isset($activeFlags[$index]) ? 1 : 0,
                        ':id' => (int) $ruleId,
                    )
                );
            }

            set_flash('success', 'Payroll posting rules updated.');
            redirect('finance/posting_rules/index.php');
        } catch (Throwable $exception) {
            $errors[] = 'Unable to update posting rules: ' . $exception->getMessage();
        }
    }
}

$rules = fetch_payroll_posting_rules();
$accounts = fetch_chart_of_accounts(true);

require BASE_PATH . '/includes/header.php';
?>

<section class="form-panel">
    <p class="eyebrow">Posting Configuration</p>
    <h2 class="card-title">Map payroll amounts to debit and credit accounts</h2>

    <?php if ($errors): ?>
        <div class="flash flash-error">
            <span><?= e(implode(' ', $errors)) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!$rules): ?>
        <div class="empty-state">No posting rules were found. Re-run the installer to load the starter payroll posting rules.</div>
    <?php else: ?>
        <form method="post">
            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
            <table>
                <thead>
                <tr>
                    <th>Rule</th>
                    <th>Source Amount</th>
                    <th>Entry Side</th>
                    <th>Account</th>
                    <th>Active</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($rules as $index => $rule): ?>
                    <tr>
                        <td>
                            <strong><?= e($rule['rule_name']) ?></strong><br>
                            <span class="muted"><?= e($rule['rule_code']) ?></span>
                            <input type="hidden" name="rule_id[<?= e((string) $index) ?>]" value="<?= e((string) $rule['id']) ?>">
                        </td>
                        <td><?= e(payroll_posting_source_options()[$rule['source_code']] ?? $rule['source_code']) ?></td>
                        <td>
                            <select name="entry_side[<?= e((string) $index) ?>]">
                                <?php foreach (entry_side_options() as $value => $label): ?>
                                    <option value="<?= e($value) ?>" <?= $rule['entry_side'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td>
                            <select name="chart_account_id[<?= e((string) $index) ?>]">
                                <?php foreach ($accounts as $account): ?>
                                    <option value="<?= e((string) $account['id']) ?>" <?= (int) $rule['chart_account_id'] === (int) $account['id'] ? 'selected' : '' ?>>
                                        <?= e($account['account_code'] . ' - ' . $account['account_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td><label class="checkbox-card"><input type="checkbox" name="active_status[<?= e((string) $index) ?>]" <?= (int) $rule['active_status'] === 1 ? 'checked' : '' ?>> Active</label></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <div class="inline-list" style="margin-top: 16px;">
                <button type="submit">Save posting rules</button>
            </div>
        </form>
    <?php endif; ?>
</section>

<?php require BASE_PATH . '/includes/footer.php'; ?>

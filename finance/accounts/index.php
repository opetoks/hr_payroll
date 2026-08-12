<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';

require_system_admin_user();

$pageTitle = 'Chart of Accounts';
$activeSection = 'finance';
$errors = array();

if (is_post()) {
    if (!verify_csrf()) {
        $errors[] = 'Your session token is invalid. Refresh the page and try again.';
    }

    $accountCode = trim((string) ($_POST['account_code'] ?? ''));
    $accountName = trim((string) ($_POST['account_name'] ?? ''));
    $accountType = trim((string) ($_POST['account_type'] ?? ''));
    $accountGroup = trim((string) ($_POST['account_group'] ?? ''));
    $normalBalance = trim((string) ($_POST['normal_balance'] ?? ''));
    $notes = trim((string) ($_POST['notes'] ?? ''));
    $isBankAccount = checkbox_value('is_bank_account');

    if ($accountCode === '' || $accountName === '' || $accountType === '' || $normalBalance === '') {
        $errors[] = 'Account code, account name, account type, and normal balance are required.';
    }

    if (!$errors) {
        try {
            db_execute(
                'INSERT INTO chart_of_accounts (
                    account_code,
                    account_name,
                    account_type,
                    account_group,
                    normal_balance,
                    notes,
                    is_bank_account,
                    active_status,
                    created_at,
                    updated_at
                ) VALUES (
                    :account_code,
                    :account_name,
                    :account_type,
                    :account_group,
                    :normal_balance,
                    :notes,
                    :is_bank_account,
                    :active_status,
                    NOW(),
                    NOW()
                )',
                array(
                    ':account_code' => $accountCode,
                    ':account_name' => $accountName,
                    ':account_type' => $accountType,
                    ':account_group' => $accountGroup !== '' ? $accountGroup : null,
                    ':normal_balance' => $normalBalance,
                    ':notes' => $notes !== '' ? $notes : null,
                    ':is_bank_account' => $isBankAccount,
                    ':active_status' => 1,
                )
            );

            set_flash('success', 'Chart account created successfully.');
            redirect('finance/accounts/index.php');
        } catch (Throwable $exception) {
            $errors[] = 'Unable to create chart account: ' . $exception->getMessage();
        }
    }
}

$accounts = fetch_chart_of_accounts();

require BASE_PATH . '/includes/header.php';
?>

<section class="two-column">
    <div class="form-panel">
        <p class="eyebrow">Finance Setup</p>
        <h2 class="card-title">Create a chart account</h2>

        <?php if ($errors): ?>
            <div class="flash flash-error">
                <span><?= e(implode(' ', $errors)) ?></span>
            </div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
            <div class="form-grid">
                <div class="field">
                    <label for="account_code">Account Code</label>
                    <input id="account_code" name="account_code" value="<?= e((string) old('account_code')) ?>" required>
                </div>
                <div class="field">
                    <label for="account_name">Account Name</label>
                    <input id="account_name" name="account_name" value="<?= e((string) old('account_name')) ?>" required>
                </div>
                <div class="field">
                    <label for="account_type">Account Type</label>
                    <select id="account_type" name="account_type" required>
                        <option value="">Select type</option>
                        <?php foreach (account_type_options() as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= old('account_type') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="normal_balance">Normal Balance</label>
                    <select id="normal_balance" name="normal_balance" required>
                        <option value="">Select side</option>
                        <?php foreach (entry_side_options() as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= old('normal_balance') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="account_group">Account Group</label>
                    <input id="account_group" name="account_group" value="<?= e((string) old('account_group')) ?>" placeholder="Personnel Cost, Current Assets, Statutory Liabilities">
                </div>
            </div>
            <div class="field">
                <label for="notes">Notes</label>
                <textarea id="notes" name="notes" rows="4"><?= e((string) old('notes')) ?></textarea>
            </div>
            <div class="checkbox-grid">
                <label class="checkbox-card"><input type="checkbox" name="is_bank_account" <?= old('is_bank_account') ? 'checked' : '' ?>> Use as bank GL account</label>
            </div>
            <button type="submit">Create account</button>
        </form>
    </div>

    <div class="panel">
        <p class="eyebrow">Next Setup</p>
        <h3 class="card-title">Recommended order</h3>
        <div class="split-note">
            <strong>1. Create accounts</strong>
            <span class="muted">Prepare expense, liability, and bank control accounts for payroll posting.</span>
        </div>
        <div class="split-note">
            <strong>2. Register banks</strong>
            <span class="muted">Link each company bank to its ledger account.</span>
        </div>
        <div class="split-note">
            <strong>3. Map posting rules</strong>
            <span class="muted">Select which accounts payroll should debit and credit during posting.</span>
        </div>
    </div>
</section>

<section class="table-panel" style="margin-top: 18px;">
    <div class="table-toolbar">
        <div>
            <p class="eyebrow">Ledger Accounts</p>
            <h3 class="card-title">Configured chart of accounts</h3>
        </div>
    </div>

    <?php if (!$accounts): ?>
        <div class="empty-state">No chart accounts have been created yet.</div>
    <?php else: ?>
        <table>
            <thead>
            <tr>
                <th>Code</th>
                <th>Name</th>
                <th>Type</th>
                <th>Normal Balance</th>
                <th>Group</th>
                <th>Bank GL</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($accounts as $account): ?>
                <tr>
                    <td><?= e($account['account_code']) ?></td>
                    <td><?= e($account['account_name']) ?></td>
                    <td><?= e($account['account_type']) ?></td>
                    <td><?= e($account['normal_balance']) ?></td>
                    <td><?= e((string) ($account['account_group'] ?? '')) ?></td>
                    <td><span class="badge <?= (int) $account['is_bank_account'] === 1 ? 'good' : 'neutral' ?>"><?= (int) $account['is_bank_account'] === 1 ? 'Yes' : 'No' ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<?php require BASE_PATH . '/includes/footer.php'; ?>

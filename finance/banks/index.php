<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';

require_system_admin_user();

$pageTitle = 'Company Banks';
$activeSection = 'finance';
$errors = array();

if (is_post()) {
    if (!verify_csrf()) {
        $errors[] = 'Your session token is invalid. Refresh the page and try again.';
    }

    $bankName = trim((string) ($_POST['bank_name'] ?? ''));
    $accountName = trim((string) ($_POST['account_name'] ?? ''));
    $accountNumber = trim((string) ($_POST['account_number'] ?? ''));
    $branchName = trim((string) ($_POST['branch_name'] ?? ''));
    $sortCode = trim((string) ($_POST['sort_code'] ?? ''));
    $chartAccountId = (int) ($_POST['chart_account_id'] ?? 0);

    if ($bankName === '' || $accountName === '' || $accountNumber === '' || $chartAccountId <= 0) {
        $errors[] = 'Bank name, account name, account number, and linked GL account are required.';
    }

    if (!$errors) {
        try {
            db_execute(
                'INSERT INTO company_banks (
                    bank_name,
                    account_name,
                    account_number,
                    branch_name,
                    sort_code,
                    chart_account_id,
                    active_status,
                    created_at,
                    updated_at
                ) VALUES (
                    :bank_name,
                    :account_name,
                    :account_number,
                    :branch_name,
                    :sort_code,
                    :chart_account_id,
                    :active_status,
                    NOW(),
                    NOW()
                )',
                array(
                    ':bank_name' => $bankName,
                    ':account_name' => $accountName,
                    ':account_number' => $accountNumber,
                    ':branch_name' => $branchName !== '' ? $branchName : null,
                    ':sort_code' => $sortCode !== '' ? $sortCode : null,
                    ':chart_account_id' => $chartAccountId,
                    ':active_status' => 1,
                )
            );

            set_flash('success', 'Company bank created successfully.');
            redirect('finance/banks/index.php');
        } catch (Throwable $exception) {
            $errors[] = 'Unable to create company bank: ' . $exception->getMessage();
        }
    }
}

$bankAccounts = fetch_bank_chart_accounts();
$banks = fetch_company_banks();

require BASE_PATH . '/includes/header.php';
?>

<section class="two-column">
    <div class="form-panel">
        <p class="eyebrow">Bank Register</p>
        <h2 class="card-title">Add a company bank account</h2>

        <?php if ($errors): ?>
            <div class="flash flash-error">
                <span><?= e(implode(' ', $errors)) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!$bankAccounts): ?>
            <div class="empty-state">Create a chart account and mark it as a bank GL account before adding a company bank.</div>
        <?php else: ?>
            <form method="post">
                <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                <div class="form-grid">
                    <div class="field">
                        <label for="bank_name">Bank Name</label>
                        <input id="bank_name" name="bank_name" value="<?= e((string) old('bank_name')) ?>" required>
                    </div>
                    <div class="field">
                        <label for="account_name">Account Name</label>
                        <input id="account_name" name="account_name" value="<?= e((string) old('account_name')) ?>" required>
                    </div>
                    <div class="field">
                        <label for="account_number">Account Number</label>
                        <input id="account_number" name="account_number" value="<?= e((string) old('account_number')) ?>" required>
                    </div>
                    <div class="field">
                        <label for="chart_account_id">Linked GL Account</label>
                        <select id="chart_account_id" name="chart_account_id" required>
                            <option value="">Select GL account</option>
                            <?php foreach ($bankAccounts as $account): ?>
                                <option value="<?= e((string) $account['id']) ?>" <?= (int) old('chart_account_id') === (int) $account['id'] ? 'selected' : '' ?>>
                                    <?= e($account['account_code'] . ' - ' . $account['account_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="branch_name">Branch Name</label>
                        <input id="branch_name" name="branch_name" value="<?= e((string) old('branch_name')) ?>">
                    </div>
                    <div class="field">
                        <label for="sort_code">Sort Code / Routing</label>
                        <input id="sort_code" name="sort_code" value="<?= e((string) old('sort_code')) ?>">
                    </div>
                </div>
                <button type="submit">Add bank account</button>
            </form>
        <?php endif; ?>
    </div>

    <div class="panel">
        <p class="eyebrow">Why this matters</p>
        <h3 class="card-title">Posting and payment control</h3>
        <div class="split-note">
            <strong>Bank credit leg</strong>
            <span class="muted">Payroll posting uses the configured bank-side account for net pay settlement.</span>
        </div>
        <div class="split-note">
            <strong>Audit visibility</strong>
            <span class="muted">Auditors can trace which company bank account backs payroll disbursement.</span>
        </div>
    </div>
</section>

<section class="table-panel" style="margin-top: 18px;">
    <div class="table-toolbar">
        <div>
            <p class="eyebrow">Bank Register</p>
            <h3 class="card-title">Configured company banks</h3>
        </div>
    </div>

    <?php if (!$banks): ?>
        <div class="empty-state">No company banks have been created yet.</div>
    <?php else: ?>
        <table>
            <thead>
            <tr>
                <th>Bank</th>
                <th>Account Name</th>
                <th>Account Number</th>
                <th>GL Link</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($banks as $bank): ?>
                <tr>
                    <td><?= e($bank['bank_name']) ?></td>
                    <td><?= e($bank['account_name']) ?></td>
                    <td><?= e($bank['account_number']) ?></td>
                    <td><?= e($bank['account_code'] . ' - ' . $bank['gl_account_name']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<?php require BASE_PATH . '/includes/footer.php'; ?>

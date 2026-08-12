<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

require_system_admin_user();

$pageTitle = 'Finance Setup';
$activeSection = 'finance';
$recentBatches = fetch_journal_batches(8);

require BASE_PATH . '/includes/header.php';
?>

<section class="metric-grid">
    <div class="metric-card">
        <span class="card-label">Chart Accounts</span>
        <strong><?= e((string) table_count('chart_of_accounts')) ?></strong>
        <p>Ledger accounts available for payroll and other financial postings.</p>
    </div>
    <div class="metric-card">
        <span class="card-label">Company Banks</span>
        <strong><?= e((string) table_count('company_banks')) ?></strong>
        <p>Bank accounts configured for payment and control account linkage.</p>
    </div>
    <div class="metric-card">
        <span class="card-label">Posting Rules</span>
        <strong><?= e((string) table_count('payroll_posting_rules')) ?></strong>
        <p>Debit and credit rules that convert payroll into journals.</p>
    </div>
</section>

<section class="two-column" style="margin-top: 18px;">
    <div class="panel">
        <p class="eyebrow">Finance Master Setup</p>
        <h2 class="card-title">Bookkeeping controls</h2>
        <div class="inline-list">
            <a class="button" href="<?= e(url('finance/accounts/index.php')) ?>">Chart of Accounts</a>
            <a class="button button-secondary" href="<?= e(url('finance/banks/index.php')) ?>">Company Banks</a>
            <a class="button button-secondary" href="<?= e(url('finance/posting_rules/index.php')) ?>">Posting Rules</a>
        </div>
    </div>

    <div class="panel">
        <p class="eyebrow">Posting Flow</p>
        <h3 class="card-title">How payroll reaches the books</h3>
        <div class="split-note">
            <strong>1. Calculate payroll</strong>
            <span class="muted">Gross, deductions, net pay, and employer cost are stored in payroll items.</span>
        </div>
        <div class="split-note">
            <strong>2. Approve and post</strong>
            <span class="muted">Posting rules map payroll amounts into debit and credit ledger lines.</span>
        </div>
        <div class="split-note">
            <strong>3. Review journals</strong>
            <span class="muted">Finance and audit teams can inspect payroll-backed journal batches and entries.</span>
        </div>
    </div>
</section>

<section class="table-panel" style="margin-top: 18px;">
    <div class="table-toolbar">
        <div>
            <p class="eyebrow">Recent Journals</p>
            <h3 class="card-title">Latest posted batches</h3>
        </div>
    </div>

    <?php if (!$recentBatches): ?>
        <div class="empty-state">No journal batches have been posted yet.</div>
    <?php else: ?>
        <table>
            <thead>
            <tr>
                <th>Batch</th>
                <th>Date</th>
                <th>Description</th>
                <th>Debit</th>
                <th>Credit</th>
                <th>Open</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($recentBatches as $batch): ?>
                <tr>
                    <td><?= e($batch['batch_code']) ?></td>
                    <td><?= e($batch['journal_date']) ?></td>
                    <td><?= e($batch['description']) ?></td>
                    <td><?= format_money((float) $batch['total_debit']) ?></td>
                    <td><?= format_money((float) $batch['total_credit']) ?></td>
                    <td><a class="button button-secondary" href="<?= e(url('finance/journals/index.php?batch_id=' . $batch['id'])) ?>">View</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<?php require BASE_PATH . '/includes/footer.php'; ?>

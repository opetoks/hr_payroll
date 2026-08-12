<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';

if (!user_can('FIN_JOURNAL_VIEW') && !user_can('AUDIT_VIEW') && !is_system_admin_user()) {
    set_flash('error', 'Only finance, audit, or system administration users can access journals.');
    redirect(default_home_path());
}

$pageTitle = 'Journal Batches';
$activeSection = 'journals';
$selectedBatchId = integer_query_string('batch_id');
$batches = fetch_journal_batches(25);
$selectedBatch = $selectedBatchId > 0 ? fetch_journal_batch($selectedBatchId) : false;
$entries = $selectedBatch ? fetch_journal_entries((int) $selectedBatch['id']) : array();

require BASE_PATH . '/includes/header.php';
?>

<section class="two-column">
    <div class="table-panel">
        <div class="table-toolbar">
            <div>
                <p class="eyebrow">Posted Journals</p>
                <h2 class="card-title">Journal batches</h2>
            </div>
        </div>

        <?php if (!$batches): ?>
            <div class="empty-state">No journal batches have been posted yet.</div>
        <?php else: ?>
            <table>
                <thead>
                <tr>
                    <th>Batch</th>
                    <th>Date</th>
                    <th>Source</th>
                    <th>Debit</th>
                    <th>Open</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($batches as $batch): ?>
                    <tr>
                        <td><?= e($batch['batch_code']) ?></td>
                        <td><?= e($batch['journal_date']) ?></td>
                        <td><?= e($batch['source_reference']) ?></td>
                        <td><?= format_money((float) $batch['total_debit']) ?></td>
                        <td><a class="button button-secondary" href="<?= e(url('finance/journals/index.php?batch_id=' . $batch['id'])) ?>">View</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <div class="panel">
        <?php if (!$selectedBatch): ?>
            <p class="eyebrow">Batch Detail</p>
            <h3 class="card-title">Select a journal batch</h3>
            <div class="empty-state">Choose a batch from the left to inspect its debit and credit lines.</div>
        <?php else: ?>
            <p class="eyebrow">Batch Detail</p>
            <h3 class="card-title"><?= e($selectedBatch['batch_code']) ?></h3>
            <table>
                <tbody>
                <tr>
                    <th>Date</th>
                    <td><?= e($selectedBatch['journal_date']) ?></td>
                </tr>
                <tr>
                    <th>Description</th>
                    <td><?= e($selectedBatch['description']) ?></td>
                </tr>
                <tr>
                    <th>Debit</th>
                    <td><?= format_money((float) $selectedBatch['total_debit']) ?></td>
                </tr>
                <tr>
                    <th>Credit</th>
                    <td><?= format_money((float) $selectedBatch['total_credit']) ?></td>
                </tr>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</section>

<?php if ($selectedBatch): ?>
    <section class="table-panel" style="margin-top: 18px;">
        <div class="table-toolbar">
            <div>
                <p class="eyebrow">Journal Lines</p>
                <h3 class="card-title">Debit and credit entries</h3>
            </div>
        </div>

        <?php if (!$entries): ?>
            <div class="empty-state">No journal lines were found for this batch.</div>
        <?php else: ?>
            <table>
                <thead>
                <tr>
                    <th>Line</th>
                    <th>Account</th>
                    <th>Type</th>
                    <th>Amount</th>
                    <th>Narration</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($entries as $entry): ?>
                    <tr>
                        <td><?= e((string) $entry['line_no']) ?></td>
                        <td><?= e($entry['account_code'] . ' - ' . $entry['account_name']) ?></td>
                        <td><span class="badge <?= $entry['entry_type'] === 'DEBIT' ? 'warn' : 'good' ?>"><?= e($entry['entry_type']) ?></span></td>
                        <td><?= format_money((float) $entry['amount']) ?></td>
                        <td><?= e((string) ($entry['narration'] ?? '')) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php require BASE_PATH . '/includes/footer.php'; ?>

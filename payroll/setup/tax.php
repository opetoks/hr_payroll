<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';

require_permission('PAY_SETUP_MANAGE', 'Only payroll setup users can manage tax setup.');

$pageTitle = 'Tax Setup';
$activeSection = 'setup';
$errors = array();

if (is_post()) {
    if (!verify_csrf()) {
        $errors[] = 'Your session token is invalid. Refresh the page and try again.';
    }

    $formType = trim((string) ($_POST['form_type'] ?? ''));

    if ($formType === 'scheme') {
        try {
            db_execute(
                'INSERT INTO tax_schemes (
                    scheme_name,
                    scheme_code,
                    calculation_method,
                    effective_from,
                    effective_to,
                    active_status,
                    created_at
                ) VALUES (
                    :scheme_name,
                    :scheme_code,
                    :calculation_method,
                    :effective_from,
                    :effective_to,
                    :active_status,
                    NOW()
                )',
                array(
                    ':scheme_name' => trim((string) ($_POST['scheme_name'] ?? '')),
                    ':scheme_code' => strtoupper(trim((string) ($_POST['scheme_code'] ?? ''))),
                    ':calculation_method' => trim((string) ($_POST['calculation_method'] ?? 'BANDS')),
                    ':effective_from' => trim((string) ($_POST['effective_from'] ?? date('Y-m-d'))),
                    ':effective_to' => trim((string) ($_POST['effective_to'] ?? '')) ?: null,
                    ':active_status' => checkbox_value('active_status'),
                )
            );

            set_flash('success', 'Tax scheme created.');
            redirect('payroll/setup/tax.php');
        } catch (Throwable $exception) {
            $errors[] = 'Unable to save tax scheme: ' . $exception->getMessage();
        }
    }

    if ($formType === 'band') {
        try {
            db_execute(
                'INSERT INTO tax_bands (
                    tax_scheme_id,
                    band_min,
                    band_max,
                    rate_percent,
                    sequence_no
                ) VALUES (
                    :tax_scheme_id,
                    :band_min,
                    :band_max,
                    :rate_percent,
                    :sequence_no
                )',
                array(
                    ':tax_scheme_id' => (int) ($_POST['tax_scheme_id'] ?? 0),
                    ':band_min' => normalize_money_value($_POST['band_min'] ?? 0),
                    ':band_max' => trim((string) ($_POST['band_max'] ?? '')) !== '' ? normalize_money_value($_POST['band_max']) : null,
                    ':rate_percent' => normalize_money_value($_POST['rate_percent'] ?? 0),
                    ':sequence_no' => (int) ($_POST['sequence_no'] ?? 1),
                )
            );

            set_flash('success', 'Tax band created.');
            redirect('payroll/setup/tax.php');
        } catch (Throwable $exception) {
            $errors[] = 'Unable to save tax band: ' . $exception->getMessage();
        }
    }
}

$schemes = fetch_tax_schemes();
$bands = db_select(
    'SELECT tb.*, ts.scheme_name, ts.scheme_code
     FROM tax_bands tb
     INNER JOIN tax_schemes ts ON ts.id = tb.tax_scheme_id
     ORDER BY ts.scheme_name ASC, tb.sequence_no ASC'
);

require BASE_PATH . '/includes/header.php';
?>

<section class="two-column">
    <div class="form-panel">
        <p class="eyebrow">Tax Schemes</p>
        <h2 class="card-title">Add tax scheme</h2>

        <?php if ($errors): ?>
            <div class="flash flash-error">
                <span><?= e(implode(' ', $errors)) ?></span>
            </div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="form_type" value="scheme">
            <div class="form-grid">
                <div class="field">
                    <label for="scheme_name">Scheme Name</label>
                    <input id="scheme_name" name="scheme_name" required>
                </div>
                <div class="field">
                    <label for="scheme_code">Scheme Code</label>
                    <input id="scheme_code" name="scheme_code" required>
                </div>
                <div class="field">
                    <label for="calculation_method">Method</label>
                    <input id="calculation_method" name="calculation_method" value="BANDS">
                </div>
                <div class="field">
                    <label for="effective_from">Effective From</label>
                    <input id="effective_from" type="date" name="effective_from" value="<?= e(date('Y-m-d')) ?>">
                </div>
            </div>
            <label class="checkbox-card"><input type="checkbox" name="active_status" checked> Active</label>
            <button type="submit">Save scheme</button>
        </form>
    </div>

    <div class="form-panel">
        <p class="eyebrow">Tax Bands</p>
        <h2 class="card-title">Add tax band</h2>
        <form method="post">
            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="form_type" value="band">
            <div class="form-grid">
                <div class="field">
                    <label for="tax_scheme_id">Scheme</label>
                    <select id="tax_scheme_id" name="tax_scheme_id" required>
                        <option value="">Select scheme</option>
                        <?php foreach ($schemes as $scheme): ?>
                            <option value="<?= e((string) $scheme['id']) ?>"><?= e($scheme['scheme_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="sequence_no">Sequence</label>
                    <input id="sequence_no" type="number" name="sequence_no" value="1">
                </div>
                <div class="field">
                    <label for="band_min">Band Min</label>
                    <input id="band_min" name="band_min" value="0.00">
                </div>
                <div class="field">
                    <label for="band_max">Band Max</label>
                    <input id="band_max" name="band_max" value="">
                </div>
                <div class="field">
                    <label for="rate_percent">Rate (%)</label>
                    <input id="rate_percent" name="rate_percent" value="0.00">
                </div>
            </div>
            <button type="submit">Save band</button>
        </form>
    </div>
</section>

<section class="two-column" style="margin-top: 18px;">
    <div class="table-panel">
        <div class="table-toolbar">
            <div>
                <p class="eyebrow">Tax Schemes</p>
                <h3 class="card-title">Configured tax schemes</h3>
            </div>
        </div>
        <table>
            <thead>
            <tr>
                <th>Code</th>
                <th>Name</th>
                <th>Method</th>
                <th>Effective</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($schemes as $scheme): ?>
                <tr>
                    <td><?= e($scheme['scheme_code']) ?></td>
                    <td><?= e($scheme['scheme_name']) ?></td>
                    <td><?= e($scheme['calculation_method']) ?></td>
                    <td><?= e($scheme['effective_from']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="table-panel">
        <div class="table-toolbar">
            <div>
                <p class="eyebrow">Tax Bands</p>
                <h3 class="card-title">Rate table</h3>
            </div>
        </div>
        <table>
            <thead>
            <tr>
                <th>Scheme</th>
                <th>Sequence</th>
                <th>Band</th>
                <th>Rate %</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($bands as $band): ?>
                <tr>
                    <td><?= e($band['scheme_name']) ?></td>
                    <td><?= e((string) $band['sequence_no']) ?></td>
                    <td><?= format_money((float) $band['band_min']) ?> - <?= $band['band_max'] !== null ? format_money((float) $band['band_max']) : 'Above' ?></td>
                    <td><?= e((string) $band['rate_percent']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require BASE_PATH . '/includes/footer.php'; ?>

<?php defined('C5_EXECUTE') or die('Access Denied.'); ?>
<?php
$severityLabels = [
    'danger' => t('Critical'),
    'warning' => t('Warnings'),
    'success' => t('Positive'),
    'info' => t('Info'),
];
$severityClasses = [
    'danger' => 'alert-danger',
    'warning' => 'alert-warning',
    'success' => 'alert-success',
    'info' => 'alert-info',
];
?>
<style>
.mci-filter-form{margin-bottom:1.5rem}.mci-filter-fields{display:flex;gap:.75rem;align-items:flex-end;flex-wrap:wrap}.mci-filter-field,.mci-filter-actions{margin-bottom:0}.mci-filter-field .form-label,.mci-filter-actions .form-label{display:block;margin-bottom:.35rem}.mci-filter-field select{min-width:150px}.mci-filter-field input[type=number]{max-width:110px}.mci-filter-actions .btn{display:inline-flex;align-items:center;justify-content:center;min-height:38px}.mci-summary-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:1rem;margin-bottom:1.5rem}.mci-card{background:#fff;border:1px solid #ddd;border-radius:.25rem;padding:1rem}.mci-label{color:#68737d;font-size:.8125rem;margin-bottom:.35rem}.mci-value{font-size:1.35rem;font-weight:600}.mci-muted{color:#68737d}.mci-alert-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1rem}.mci-alert{border-radius:.25rem;padding:1rem;margin-bottom:0}.mci-alert-head{display:flex;justify-content:space-between;gap:1rem;align-items:flex-start}.mci-alert-title{font-weight:700}.mci-alert-meta{font-size:.8125rem;color:#68737d}.mci-alert-metric{font-weight:600;white-space:nowrap}.mci-alert-message{margin-top:.5rem}.mci-small-table{margin-top:1.5rem}.mci-metric{text-align:right;white-space:nowrap}@media(max-width:1100px){.mci-summary-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.mci-alert-grid{grid-template-columns:1fr}}
</style>
<?php if (!$hasRequiredSettings) { ?>
    <div class="alert alert-warning"><?= t('Matomo API settings are incomplete.') ?> <a href="<?= URL::to('/dashboard/system/seo/matomo_insights_settings') ?>"><?= t('Configure Matomo API settings') ?></a></div>
<?php } elseif ($apiError) { ?>
    <div class="alert alert-danger"><?= h($apiError) ?></div>
<?php } else { ?>
    <form method="get" class="mci-filter-form">
        <div class="mci-filter-fields">
            <div class="form-group mci-filter-field"><label class="form-label" for="mci-date"><?= t('Period') ?></label><select class="form-select" id="mci-date" name="date"><option value="last7" <?= $datePreset === 'last7' ? 'selected' : '' ?>><?= t('Last 7 days') ?></option><option value="last30" <?= $datePreset === 'last30' ? 'selected' : '' ?>><?= t('Last 30 days') ?></option><option value="last90" <?= $datePreset === 'last90' ? 'selected' : '' ?>><?= t('Last 90 days') ?></option><option value="custom" <?= $datePreset === 'custom' || strpos($date, ',') !== false ? 'selected' : '' ?>><?= t('Custom range') ?></option></select></div><div class="form-group mci-filter-field"><label class="form-label" for="mci-from"><?= t('From') ?></label><input type="date" class="form-control" id="mci-from" name="from" value="<?= h($customFrom) ?>"></div><div class="form-group mci-filter-field"><label class="form-label" for="mci-to"><?= t('To') ?></label><input type="date" class="form-control" id="mci-to" name="to" value="<?= h($customTo) ?>"></div>
            <div class="form-group mci-filter-field"><label class="form-label" for="mci-limit"><?= t('Limit') ?></label><input class="form-control" id="mci-limit" name="limit" type="number" min="5" max="100" value="<?= (int) $limit ?>"></div>
            <div class="form-group mci-filter-actions"><label class="form-label" aria-hidden="true">&nbsp;</label><button class="btn btn-primary" type="submit"><?= t('Update') ?></button> <button class="btn btn-secondary" type="submit" name="refresh" value="1"><?= t('Refresh data') ?></button></div>
        </div>
    </form>

    <?php foreach ($secondaryErrors as $message) { ?><div class="alert alert-warning"><?= h($message) ?></div><?php } ?>

    <div class="mci-summary-grid">
        <div class="mci-card"><div class="mci-label"><?= t('Critical') ?></div><div class="mci-value"><?= number_format((int) ($alertSummary['danger'] ?? 0)) ?></div></div>
        <div class="mci-card"><div class="mci-label"><?= t('Warnings') ?></div><div class="mci-value"><?= number_format((int) ($alertSummary['warning'] ?? 0)) ?></div></div>
        <div class="mci-card"><div class="mci-label"><?= t('Positive') ?></div><div class="mci-value"><?= number_format((int) ($alertSummary['success'] ?? 0)) ?></div></div>
        <div class="mci-card"><div class="mci-label"><?= t('Total insights') ?></div><div class="mci-value"><?= number_format((int) ($alertSummary['total'] ?? 0)) ?></div></div>
    </div>

    <div class="mci-card">
        <h4><?= t('Actionable insights') ?></h4>
        <p class="mci-muted"><?= t('These rule-based hints highlight campaign, source, and content items that may deserve attention.') ?></p>
        <?php if (count($alerts) === 0) { ?>
            <p class="mci-muted"><?= t('No alerts were generated for the selected period.') ?></p>
        <?php } else { ?>
            <div class="mci-alert-grid">
                <?php foreach ($alerts as $alert) { $severity = (string) ($alert['severity'] ?? 'info'); ?>
                    <div class="alert <?= h($severityClasses[$severity] ?? 'alert-info') ?> mci-alert">
                        <div class="mci-alert-head">
                            <div>
                                <div class="mci-alert-title"><?= h($alert['title'] ?? '') ?></div>
                                <div class="mci-alert-meta"><?= h($alert['group'] ?? '') ?>: <?= h($alert['label'] ?? '') ?></div>
                            </div>
                            <div class="mci-alert-metric"><?= h($alert['metric'] ?? '') ?></div>
                        </div>
                        <div class="mci-alert-message"><?= h($alert['message'] ?? '') ?></div>
                    </div>
                <?php } ?>
            </div>
        <?php } ?>
    </div>

    <div class="mci-card mci-small-table">
        <h4><?= t('Rules used') ?></h4>
        <table class="table table-striped">
            <thead><tr><th><?= t('Rule') ?></th><th><?= t('Threshold') ?></th><th><?= t('Meaning') ?></th></tr></thead>
            <tbody>
                <tr><td><?= t('Traffic without conversions') ?></td><td><?= t('Visits ≥ 30 and conversions = 0') ?></td><td><?= t('Traffic is coming in, but no configured goal is reached.') ?></td></tr>
                <tr><td><?= t('High bounce rate') ?></td><td><?= t('Visits ≥ 20 and bounce rate ≥ 70%') ?></td><td><?= t('Visitors may not find what they expected after clicking.') ?></td></tr>
                <tr><td><?= t('Weak engagement') ?></td><td><?= t('Visits ≥ 20 and actions / visit < 1.3') ?></td><td><?= t('Visitors perform very few actions after arriving.') ?></td></tr>
                <tr><td><?= t('Strong conversion rate') ?></td><td><?= t('Visits ≥ 10 and conversion rate ≥ 5%') ?></td><td><?= t('This item may be worth repeating or scaling.') ?></td></tr>
            </tbody>
        </table>
    </div>
<?php } ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var periodSelect = document.getElementById('mci-date');
    var fromInput = document.getElementById('mci-from');
    var toInput = document.getElementById('mci-to');

    if (!periodSelect || !fromInput || !toInput) {
        return;
    }

    function updateCustomRangeFields() {
        var isCustomRange = periodSelect.value === 'custom';
        fromInput.disabled = !isCustomRange;
        toInput.disabled = !isCustomRange;
    }

    updateCustomRangeFields();
    periodSelect.addEventListener('change', updateCustomRangeFields);
});
</script>

<?php defined('C5_EXECUTE') or die('Access Denied.'); ?>
<?php

$formatChangeValue = function (array $change) {
    $absolute = (float) ($change['absolute'] ?? 0);
    return ($absolute >= 0 ? '+' : '') . number_format($absolute, 0);
};
$formatChangePercent = function (array $change) {
    if (($change['percent'] ?? null) === null) {
        return (float) ($change['absolute'] ?? 0) === 0.0 ? '0%' : t('new');
    }
    $percent = (float) $change['percent'];
    return ($percent >= 0 ? '+' : '') . number_format($percent, 1) . '%';
};
$changeClass = function (array $change) {
    $absolute = (float) ($change['absolute'] ?? 0);
    if (abs($absolute) < 0.00001) {
        return 'mci-delta-neutral';
    }
    return $absolute > 0 ? 'mci-delta-good' : 'mci-delta-bad';
};
$firstLabel = function (array $rows) {
    return isset($rows[0]) ? (string) ($rows[0]['label'] ?? '') : '-';
};
$firstValue = function (array $rows) use ($formatChangeValue, $formatChangePercent) {
    if (!isset($rows[0])) {
        return '-';
    }
    return $formatChangeValue($rows[0]) . ' (' . $formatChangePercent($rows[0]) . ')';
};
$renderChangeTable = function (string $title, array $rows, string $emptyText) use ($formatChangeValue, $formatChangePercent, $changeClass) {
    ?>
    <div class="mci-card">
        <h4><?= h($title) ?></h4>
        <table class="table table-striped">
            <thead>
                <tr>
                    <th><?= t('Label') ?></th>
                    <th class="mci-metric"><?= t('Current') ?></th>
                    <th class="mci-metric"><?= t('Previous') ?></th>
                    <th class="mci-metric"><?= t('Change') ?></th>
                    <th class="mci-metric"><?= t('Change %') ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $row) { ?>
                <tr>
                    <td><?= h($row['label']) ?></td>
                    <td class="mci-metric"><?= number_format((float) ($row['current'] ?? 0), 0) ?></td>
                    <td class="mci-metric"><?= number_format((float) ($row['previous'] ?? 0), 0) ?></td>
                    <td class="mci-metric <?= h($changeClass($row)) ?>"><?= h($formatChangeValue($row)) ?></td>
                    <td class="mci-metric <?= h($changeClass($row)) ?>"><?= h($formatChangePercent($row)) ?></td>
                </tr>
            <?php } ?>
            <?php if (count($rows) === 0) { ?><tr><td colspan="5" class="mci-muted"><?= h($emptyText) ?></td></tr><?php } ?>
            </tbody>
        </table>
    </div>
    <?php
};
?>
<style>
.mci-filter-form{margin-bottom:1.5rem}.mci-filter-fields{display:flex;gap:.75rem;align-items:flex-end;flex-wrap:wrap}.mci-filter-field,.mci-filter-actions{margin-bottom:0}.mci-filter-field .form-label,.mci-filter-actions .form-label{display:block;margin-bottom:.35rem}.mci-filter-field select{min-width:150px}.mci-filter-field input[type=number]{max-width:110px}.mci-filter-actions .btn{display:inline-flex;align-items:center;justify-content:center;min-height:38px}.mci-summary-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:1rem;margin-bottom:1.5rem}.mci-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1rem;margin-bottom:1.5rem}.mci-card{background:#fff;border:1px solid #ddd;border-radius:.25rem;padding:1rem}.mci-label{color:#68737d;font-size:.8125rem;margin-bottom:.35rem}.mci-value{font-size:1.15rem;font-weight:600}.mci-meta{color:#68737d;font-size:.875rem;margin-top:.25rem}.mci-metric{text-align:right;white-space:nowrap}.mci-muted{color:#68737d}.mci-delta-good{color:#168a45}.mci-delta-bad{color:#b42318}.mci-delta-neutral{color:#68737d}@media(max-width:1100px){.mci-summary-grid,.mci-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:760px){.mci-summary-grid,.mci-grid{grid-template-columns:1fr}}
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
        <div class="form-text mt-2"><?= t('Changes compare the selected period with the previous period of the same length.') ?></div>
    </form>

    <?php foreach ($optionalErrors as $optionalError) { ?>
        <div class="alert alert-warning"><?= h($optionalError) ?></div>
    <?php } ?>

    <div class="mci-summary-grid">
        <div class="mci-card"><div class="mci-label"><?= t('Biggest campaign gain') ?></div><div class="mci-value"><?= h($firstLabel($campaignGainers)) ?></div><div class="mci-meta"><?= h($firstValue($campaignGainers)) ?></div></div>
        <div class="mci-card"><div class="mci-label"><?= t('Biggest campaign drop') ?></div><div class="mci-value"><?= h($firstLabel($campaignLosers)) ?></div><div class="mci-meta"><?= h($firstValue($campaignLosers)) ?></div></div>
        <div class="mci-card"><div class="mci-label"><?= t('Biggest source gain') ?></div><div class="mci-value"><?= h($firstLabel($sourceGainers)) ?></div><div class="mci-meta"><?= h($firstValue($sourceGainers)) ?></div></div>
        <div class="mci-card"><div class="mci-label"><?= t('Biggest page gain') ?></div><div class="mci-value"><?= h($firstLabel($pageGainers)) ?></div><div class="mci-meta"><?= h($firstValue($pageGainers)) ?></div></div>
    </div>

    <div class="mci-grid">
        <?php $renderChangeTable(t('Campaign gains'), $campaignGainers, t('No campaign gains found.')); ?>
        <?php $renderChangeTable(t('Campaign drops'), $campaignLosers, t('No campaign drops found.')); ?>
        <?php $renderChangeTable(t('Source gains'), $sourceGainers, t('No source gains found.')); ?>
        <?php $renderChangeTable(t('Source drops'), $sourceLosers, t('No source drops found.')); ?>
        <?php $renderChangeTable(t('Content variant gains'), $contentGainers, t('No content variant gains found.')); ?>
        <?php $renderChangeTable(t('Content variant drops'), $contentLosers, t('No content variant drops found.')); ?>
        <?php $renderChangeTable(t('Page gains'), $pageGainers, t('No page gains found.')); ?>
        <?php $renderChangeTable(t('Page drops'), $pageLosers, t('No page drops found.')); ?>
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

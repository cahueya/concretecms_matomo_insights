<?php defined('C5_EXECUTE') or die('Access Denied.'); ?>
<?php
$trendCategories = [];
$trendVisits = [];
$campaignVisits = [];
$trendConversions = [];
foreach ($trend as $point) {
    $trendCategories[] = (string) $point['date'];
    $trendVisits[] = (int) $point['visits'];
    $trendConversions[] = (int) $point['conversions'];
}
$campaignTrendByDate = [];
foreach ($campaignTrend as $point) {
    $campaignTrendByDate[(string) $point['date']] = (int) $point['visits'];
}
foreach ($trendCategories as $category) {
    $campaignVisits[] = (int) ($campaignTrendByDate[$category] ?? 0);
}
$formatDelta = function ($key, $percentagePoint = false) use ($comparison) {
    if (!isset($comparison[$key])) {
        return '';
    }
    $absolute = (float) ($comparison[$key]['absolute'] ?? 0);
    if ($percentagePoint) {
        return ($absolute >= 0 ? '+' : '') . number_format($absolute, 1) . ' pp';
    }
    if ($comparison[$key]['percent'] === null) {
        if ($absolute === 0.0) {
            return '0';
        }
        return ($absolute >= 0 ? '+' : '') . number_format($absolute, 0);
    }
    return ($comparison[$key]['percent'] >= 0 ? '+' : '') . number_format((float) $comparison[$key]['percent'], 1) . '%';
};
$deltaClass = function ($key, $lowerIsBetter = false) use ($comparison) {
    if (!isset($comparison[$key])) {
        return 'mci-delta-neutral';
    }
    $absolute = (float) ($comparison[$key]['absolute'] ?? 0);
    if (abs($absolute) < 0.00001) {
        return 'mci-delta-neutral';
    }
    $positive = $absolute > 0;
    if ($lowerIsBetter) {
        $positive = !$positive;
    }
    return $positive ? 'mci-delta-good' : 'mci-delta-bad';
};
?>
<script src="<?= h(DIR_REL) ?>/packages/matomo_insights/js/chart.umd.min.js"></script>
<style>
.mci-filter-form{margin-bottom:1.5rem}.mci-filter-fields{display:flex;gap:.75rem;align-items:flex-end;flex-wrap:wrap}.mci-filter-field,.mci-filter-actions{margin-bottom:0}.mci-filter-field .form-label,.mci-filter-actions .form-label{display:block;margin-bottom:.35rem}.mci-filter-field select{min-width:150px}.mci-filter-actions .btn{display:inline-flex;align-items:center;justify-content:center;min-height:38px}.mci-summary-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:1rem;margin-bottom:1.5rem}.mci-card{background:#fff;border:1px solid #ddd;border-radius:.25rem;padding:1rem}.mci-label{color:#68737d;font-size:.8125rem;margin-bottom:.35rem}.mci-value{font-size:1.35rem;font-weight:600}.mci-delta{font-size:.8125rem;margin-top:.35rem}.mci-delta-good{color:#168a45}.mci-delta-bad{color:#b42318}.mci-delta-neutral{color:#68737d}.mci-chart{background:#fff;border:1px solid #ddd;border-radius:.25rem;padding:1rem;margin-bottom:1.5rem}.mci-chart-container{position:relative;height:320px;min-height:320px}.mci-chart-fallback{display:none}.mci-two-column{display:grid;grid-template-columns:2fr 1fr;gap:1rem;margin-bottom:1.5rem}.mci-insight{border-bottom:1px solid #e8e8e8;padding:.75rem 0}.mci-insight:first-child{padding-top:0}.mci-insight:last-child{border-bottom:0;padding-bottom:0}.mci-insight-label{color:#68737d;font-size:.8125rem}.mci-insight-value{font-weight:600}.mci-insight-meta{color:#68737d;font-size:.875rem}.mci-metric{text-align:right;white-space:nowrap}.mci-muted{color:#68737d}@media(max-width:1100px){.mci-summary-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.mci-two-column{grid-template-columns:1fr}}
</style>
<?php if (!$hasRequiredSettings) { ?>
    <div class="alert alert-warning"><?= t('Matomo API settings are incomplete.') ?> <a href="<?= URL::to('/dashboard/system/seo/matomo_insights_settings') ?>"><?= t('Configure Matomo API settings') ?></a></div>
<?php } elseif ($apiError) { ?>
    <div class="alert alert-danger"><?= h($apiError) ?></div>
<?php } else { ?>
    <form method="get" class="mci-filter-form">
        <div class="mci-filter-fields">
            <div class="form-group mci-filter-field"><label class="form-label" for="mci-date"><?= t('Period') ?></label><select class="form-select" id="mci-date" name="date"><option value="last7" <?= $datePreset === 'last7' ? 'selected' : '' ?>><?= t('Last 7 days') ?></option><option value="last30" <?= $datePreset === 'last30' ? 'selected' : '' ?>><?= t('Last 30 days') ?></option><option value="last90" <?= $datePreset === 'last90' ? 'selected' : '' ?>><?= t('Last 90 days') ?></option><option value="custom" <?= $datePreset === 'custom' || strpos($date, ',') !== false ? 'selected' : '' ?>><?= t('Custom range') ?></option></select></div><div class="form-group mci-filter-field"><label class="form-label" for="mci-from"><?= t('From') ?></label><input type="date" class="form-control" id="mci-from" name="from" value="<?= h($customFrom) ?>"></div><div class="form-group mci-filter-field"><label class="form-label" for="mci-to"><?= t('To') ?></label><input type="date" class="form-control" id="mci-to" name="to" value="<?= h($customTo) ?>"></div>
            <div class="form-group mci-filter-actions"><label class="form-label" aria-hidden="true">&nbsp;</label><button class="btn btn-primary" type="submit"><?= t('Update') ?></button> <button class="btn btn-secondary" type="submit" name="refresh" value="1"><?= t('Refresh data') ?></button></div>
        </div>
        <div class="form-text mt-2"><?= t('Deltas compare the selected period with the previous period of the same length.') ?></div>
    </form>

    <div class="mci-summary-grid">
        <div class="mci-card"><div class="mci-label"><?= t('Campaign visits') ?></div><div class="mci-value"><?= number_format((int) ($summary['visits'] ?? 0)) ?></div><div class="mci-delta <?= h($deltaClass('visits')) ?>"><?= h($formatDelta('visits')) ?></div></div>
        <div class="mci-card"><div class="mci-label"><?= t('Actions') ?></div><div class="mci-value"><?= number_format((int) ($summary['actions'] ?? 0)) ?></div><div class="mci-delta <?= h($deltaClass('actions')) ?>"><?= h($formatDelta('actions')) ?></div></div>
        <div class="mci-card"><div class="mci-label"><?= t('Conversions') ?></div><div class="mci-value"><?= number_format((int) ($summary['conversions'] ?? 0)) ?></div><div class="mci-delta <?= h($deltaClass('conversions')) ?>"><?= h($formatDelta('conversions')) ?></div></div>
        <div class="mci-card"><div class="mci-label"><?= t('Conversion rate') ?></div><div class="mci-value"><?= number_format((float) ($summary['conversion_rate'] ?? 0), 1) ?>%</div><div class="mci-delta <?= h($deltaClass('conversion_rate')) ?>"><?= h($formatDelta('conversion_rate', true)) ?></div></div>
    </div>

    <div class="mci-card">
        <h4><?= t('Weekly snapshot') ?></h4>
        <div class="mci-summary-grid" style="grid-template-columns:repeat(5,minmax(0,1fr));margin-bottom:0">
            <?php foreach ($weeklySnapshot as $item) { ?>
                <div>
                    <div class="mci-label"><?= h($item['label']) ?></div>
                    <div class="mci-value" style="font-size:1.05rem"><?= h($item['value']) ?></div>
                    <div class="mci-muted" style="font-size:.8125rem"><?= h($item['meta']) ?></div>
                </div>
            <?php } ?>
            <?php if (count($weeklySnapshot) === 0) { ?><p class="mci-muted"><?= t('No snapshot data available for this period yet.') ?></p><?php } ?>
        </div>
    </div>

    <div class="mci-two-column">
        <div class="mci-chart">
            <h4><?= t('Traffic and campaign trend') ?></h4>
            <?php if (count($trend) === 0) { ?>
                <p class="mci-muted"><?= t('No trend data returned for this period.') ?></p>
            <?php } else { ?>
                <div class="mci-chart-container"><canvas id="mci-overview-trend-chart"></canvas></div>
                <div id="mci-overview-trend-fallback" class="alert alert-warning mci-chart-fallback">
                    <?= t('Chart.js could not be loaded. The trend data is still available in the report tables.') ?>
                </div>
                <script>
                (function() {
                    var categories = <?= json_encode($trendCategories, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
                    var visits = <?= json_encode($trendVisits, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
                    var campaignVisits = <?= json_encode($campaignVisits, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
                    var conversions = <?= json_encode($trendConversions, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
                    var chartElement = document.getElementById('mci-overview-trend-chart');
                    var fallbackElement = document.getElementById('mci-overview-trend-fallback');

                    if (!chartElement) { return; }
                    if (typeof Chart === 'undefined') {
                        chartElement.style.display = 'none';
                        if (fallbackElement) { fallbackElement.style.display = 'block'; }
                        return;
                    }

                    new Chart(chartElement, {
                        type: 'line',
                        data: {
                            labels: categories,
                            datasets: [
                                { label: <?= json_encode(t('Visits')) ?>, data: visits, tension: 0.35, fill: false },
                                { label: <?= json_encode(t('Campaign visits')) ?>, data: campaignVisits, tension: 0.35, fill: false },
                                { label: <?= json_encode(t('Conversions')) ?>, data: conversions, tension: 0.35, fill: false }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            interaction: { mode: 'index', intersect: false },
                            plugins: {
                                legend: { position: 'top', align: 'start' },
                                tooltip: { mode: 'index', intersect: false }
                            },
                            scales: {
                                x: { title: { display: true, text: <?= json_encode(t('Date')) ?> }, ticks: { maxRotation: 35, minRotation: 0 } },
                                y: { beginAtZero: true, title: { display: true, text: <?= json_encode(t('Count')) ?> } }
                            }
                        }
                    });
                })();
                </script>
            <?php } ?>
        </div>

        <div class="mci-card">
            <h4><?= t('Quick insights') ?></h4>
            <?php foreach ($insights as $insight) { ?>
                <div class="mci-insight">
                    <div class="mci-insight-label"><?= h($insight['label']) ?></div>
                    <div class="mci-insight-value"><?= h($insight['value']) ?></div>
                    <div class="mci-insight-meta"><?= h($insight['meta']) ?></div>
                </div>
            <?php } ?>
            <?php if (count($insights) === 0) { ?><p class="mci-muted"><?= t('No campaign insights available for this period yet.') ?></p><?php } ?>
        </div>
    </div>

    <div class="mci-card">
        <h4><?= t('Top campaigns') ?></h4>
        <table class="table table-striped">
            <thead><tr><th><?= t('Campaign') ?></th><th class="mci-metric"><?= t('Visits') ?></th><th class="mci-metric"><?= t('Actions') ?></th><th class="mci-metric"><?= t('Bounce') ?></th><th class="mci-metric"><?= t('Conversions') ?></th><th class="mci-metric"><?= t('Conv. Rate') ?></th></tr></thead>
            <tbody>
            <?php foreach ($campaignRows as $row) { ?>
                <tr><td><?= h($row['label']) ?></td><td class="mci-metric"><?= number_format($row['visits']) ?></td><td class="mci-metric"><?= number_format($row['actions']) ?></td><td class="mci-metric"><?= h($row['bounce_rate']) ?></td><td class="mci-metric"><?= number_format($row['conversions']) ?></td><td class="mci-metric"><?= h($row['conversion_rate']) ?></td></tr>
            <?php } ?>
            <?php if (count($campaignRows) === 0) { ?><tr><td colspan="6" class="mci-muted"><?= t('No campaign data returned for this period.') ?></td></tr><?php } ?>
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

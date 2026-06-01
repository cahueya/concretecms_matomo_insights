<?php defined('C5_EXECUTE') or die('Access Denied.'); ?>
<?php
$campaignRows = $campaignRows ?? [];
$sourceRows = $sourceRows ?? [];
$contentRows = $contentRows ?? [];
$campaignSummary = $campaignSummary ?? [];
$sourceSummary = $sourceSummary ?? [];
$contentSummary = $contentSummary ?? [];
$secondaryErrors = $secondaryErrors ?? [];

$table = function (array $rows, string $emptyMessage) { ?>
    <div class="table-responsive">
        <table class="table table-striped align-middle">
            <thead><tr><th><?= t('Label') ?></th><th class="mci-metric"><?= t('Visits') ?></th><th class="mci-metric"><?= t('Unique') ?></th><th class="mci-metric"><?= t('Actions') ?></th><th class="mci-metric"><?= t('Actions / Visit') ?></th><th class="mci-metric"><?= t('Bounce') ?></th><th class="mci-metric"><?= t('Avg. Time') ?></th><th class="mci-metric"><?= t('Conversions') ?></th><th class="mci-metric"><?= t('Conv. Rate') ?></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row) { ?>
                <tr>
                    <td><?= h($row['label']) ?></td>
                    <td class="mci-metric"><?= number_format((int) $row['visits']) ?></td>
                    <td class="mci-metric"><?= number_format((int) $row['unique_visitors']) ?></td>
                    <td class="mci-metric"><?= number_format((int) $row['actions']) ?></td>
                    <td class="mci-metric"><?= h($row['actions_per_visit']) ?></td>
                    <td class="mci-metric"><?= h($row['bounce_rate']) ?></td>
                    <td class="mci-metric"><?= h($row['avg_time_on_site']) ?></td>
                    <td class="mci-metric"><?= number_format((int) $row['conversions']) ?></td>
                    <td class="mci-metric"><?= h($row['conversion_rate']) ?></td>
                </tr>
            <?php } ?>
            <?php if (count($rows) === 0) { ?><tr><td colspan="9" class="mci-muted"><?= h($emptyMessage) ?></td></tr><?php } ?>
            </tbody>
        </table>
    </div>
<?php };

$chartLabels = static function (array $rows): array { return array_map(static function ($row) { return (string) ($row['label'] ?? ''); }, $rows); };
$chartVisits = static function (array $rows): array { return array_map(static function ($row) { return (int) ($row['visits'] ?? 0); }, $rows); };
$chartConversions = static function (array $rows): array { return array_map(static function ($row) { return (int) ($row['conversions'] ?? 0); }, $rows); };
?>
<script src="<?= h(DIR_REL) ?>/packages/matomo_insights/js/chart.umd.min.js"></script>
<style>
.mci-filter-form{margin-bottom:1.5rem}.mci-filter-fields{display:flex;gap:.75rem;align-items:flex-end;flex-wrap:wrap}.mci-filter-field,.mci-filter-actions{margin-bottom:0}.mci-filter-field .form-label,.mci-filter-actions .form-label{display:block;margin-bottom:.35rem}.mci-filter-field select{min-width:150px}.mci-filter-field input[type=number]{max-width:110px}.mci-filter-actions .btn{display:inline-flex;align-items:center;justify-content:center;min-height:38px}.mci-summary-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:1rem;margin-bottom:1.5rem}.mci-card{background:#fff;border:1px solid #ddd;border-radius:.25rem;padding:1rem}.mci-label{color:#68737d;font-size:.8125rem;margin-bottom:.35rem}.mci-value{font-size:1.35rem;font-weight:600}.mci-metric{text-align:right;white-space:nowrap}.mci-muted{color:#68737d}.mci-chart-container{position:relative;height:280px;min-height:280px;margin-bottom:1rem}.mci-chart-fallback{display:none}.mci-subtabs{margin-bottom:1rem}@media(max-width:900px){.mci-summary-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
</style>

<?php if (!$hasRequiredSettings) { ?>
    <div class="alert alert-warning"><?= t('Matomo API settings are incomplete.') ?> <a href="<?= URL::to('/dashboard/system/seo/matomo_insights_settings') ?>"><?= t('Configure Matomo API settings') ?></a></div>
<?php } elseif ($apiError) { ?>
    <div class="alert alert-danger"><?= h($apiError) ?></div>
<?php } else { ?>
    <form method="get" class="mci-filter-form">
        <div class="mci-filter-fields">
            <div class="form-group mci-filter-field"><label class="form-label" for="mci-date"><?= t('Period') ?></label><select class="form-select" id="mci-date" name="date"><option value="last7" <?= $datePreset === 'last7' ? 'selected' : '' ?>><?= t('Last 7 days') ?></option><option value="last30" <?= $datePreset === 'last30' ? 'selected' : '' ?>><?= t('Last 30 days') ?></option><option value="last90" <?= $datePreset === 'last90' ? 'selected' : '' ?>><?= t('Last 90 days') ?></option><option value="custom" <?= $datePreset === 'custom' || strpos($date, ',') !== false ? 'selected' : '' ?>><?= t('Custom range') ?></option></select></div>
            <div class="form-group mci-filter-field"><label class="form-label" for="mci-from"><?= t('From') ?></label><input type="date" class="form-control" id="mci-from" name="from" value="<?= h($customFrom) ?>"></div>
            <div class="form-group mci-filter-field"><label class="form-label" for="mci-to"><?= t('To') ?></label><input type="date" class="form-control" id="mci-to" name="to" value="<?= h($customTo) ?>"></div>
            <div class="form-group mci-filter-field"><label class="form-label" for="mci-limit"><?= t('Limit') ?></label><input class="form-control" id="mci-limit" name="limit" type="number" min="5" max="100" value="<?= (int) $limit ?>"></div>
            <div class="form-group mci-filter-actions"><label class="form-label" aria-hidden="true">&nbsp;</label><button class="btn btn-primary" type="submit"><?= t('Update') ?></button> <button class="btn btn-secondary" type="submit" name="refresh" value="1"><?= t('Refresh data') ?></button></div>
        </div>
    </form>

    <?php foreach ($secondaryErrors as $error) { ?><div class="alert alert-warning"><?= h($error) ?></div><?php } ?>

    <ul class="nav nav-tabs mci-subtabs" role="tablist">
        <li class="nav-item" role="presentation"><button class="nav-link active" id="mci-campaigns-tab" data-bs-toggle="tab" data-bs-target="#mci-campaigns-pane" type="button" role="tab"><?= t('Campaigns') ?></button></li>
        <li class="nav-item" role="presentation"><button class="nav-link" id="mci-sources-tab" data-bs-toggle="tab" data-bs-target="#mci-sources-pane" type="button" role="tab"><?= t('Sources') ?></button></li>
        <li class="nav-item" role="presentation"><button class="nav-link" id="mci-variants-tab" data-bs-toggle="tab" data-bs-target="#mci-variants-pane" type="button" role="tab"><?= t('Variants') ?></button></li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="mci-campaigns-pane" role="tabpanel" aria-labelledby="mci-campaigns-tab">
            <div class="mci-summary-grid">
                <div class="mci-card"><div class="mci-label"><?= t('Visits') ?></div><div class="mci-value"><?= number_format((int) ($campaignSummary['visits'] ?? 0)) ?></div></div>
                <div class="mci-card"><div class="mci-label"><?= t('Unique visitors') ?></div><div class="mci-value"><?= number_format((int) ($campaignSummary['unique_visitors'] ?? 0)) ?></div></div>
                <div class="mci-card"><div class="mci-label"><?= t('Actions') ?></div><div class="mci-value"><?= number_format((int) ($campaignSummary['actions'] ?? 0)) ?></div></div>
                <div class="mci-card"><div class="mci-label"><?= t('Conversions') ?></div><div class="mci-value"><?= number_format((int) ($campaignSummary['conversions'] ?? 0)) ?></div></div>
            </div>
            <div class="mci-card"><h4><?= t('Campaign performance') ?></h4><?php $table($campaignRows, t('No campaign data returned for this period.')); ?></div>
        </div>

        <div class="tab-pane fade" id="mci-sources-pane" role="tabpanel" aria-labelledby="mci-sources-tab">
            <div class="mci-summary-grid">
                <div class="mci-card"><div class="mci-label"><?= t('Visits') ?></div><div class="mci-value"><?= number_format((int) ($sourceSummary['visits'] ?? 0)) ?></div></div>
                <div class="mci-card"><div class="mci-label"><?= t('Actions') ?></div><div class="mci-value"><?= number_format((int) ($sourceSummary['actions'] ?? 0)) ?></div></div>
                <div class="mci-card"><div class="mci-label"><?= t('Conversions') ?></div><div class="mci-value"><?= number_format((int) ($sourceSummary['conversions'] ?? 0)) ?></div></div>
                <div class="mci-card"><div class="mci-label"><?= t('Conversion rate') ?></div><div class="mci-value"><?= number_format((float) ($sourceSummary['conversion_rate'] ?? 0), 1) ?>%</div></div>
            </div>
            <div class="mci-card"><h4><?= t('Sources') ?></h4><div class="mci-chart-container"><canvas id="mci-sources-chart"></canvas></div><div id="mci-sources-fallback" class="alert alert-warning mci-chart-fallback"><?= t('Chart.js could not be loaded. The table below still contains the report data.') ?></div><?php $table($sourceRows, t('No source data returned for this period.')); ?></div>
        </div>

        <div class="tab-pane fade" id="mci-variants-pane" role="tabpanel" aria-labelledby="mci-variants-tab">
            <div class="mci-summary-grid">
                <div class="mci-card"><div class="mci-label"><?= t('Visits') ?></div><div class="mci-value"><?= number_format((int) ($contentSummary['visits'] ?? 0)) ?></div></div>
                <div class="mci-card"><div class="mci-label"><?= t('Actions') ?></div><div class="mci-value"><?= number_format((int) ($contentSummary['actions'] ?? 0)) ?></div></div>
                <div class="mci-card"><div class="mci-label"><?= t('Conversions') ?></div><div class="mci-value"><?= number_format((int) ($contentSummary['conversions'] ?? 0)) ?></div></div>
                <div class="mci-card"><div class="mci-label"><?= t('Conversion rate') ?></div><div class="mci-value"><?= number_format((float) ($contentSummary['conversion_rate'] ?? 0), 1) ?>%</div></div>
            </div>
            <div class="mci-card"><h4><?= t('Variants') ?></h4><div class="mci-chart-container"><canvas id="mci-variants-chart"></canvas></div><div id="mci-variants-fallback" class="alert alert-warning mci-chart-fallback"><?= t('Chart.js could not be loaded. The table below still contains the report data.') ?></div><?php $table($contentRows, t('No variant data returned for this period.')); ?></div>
        </div>
    </div>

    <script>
    (function() {
        var periodSelect = document.getElementById('mci-date');
        var fromInput = document.getElementById('mci-from');
        var toInput = document.getElementById('mci-to');
        function updateCustomRangeFields() { var enabled = periodSelect && periodSelect.value === 'custom'; if (fromInput) { fromInput.disabled = !enabled; } if (toInput) { toInput.disabled = !enabled; } }
        updateCustomRangeFields();
        if (periodSelect) { periodSelect.addEventListener('change', updateCustomRangeFields); }

        function renderBarChart(canvasId, fallbackId, labels, visits, conversions) {
            var chartElement = document.getElementById(canvasId);
            var fallbackElement = document.getElementById(fallbackId);
            if (!chartElement || labels.length === 0) { if (chartElement) { chartElement.closest('.mci-chart-container').style.display = 'none'; } return; }
            if (typeof Chart === 'undefined') { chartElement.style.display = 'none'; if (fallbackElement) { fallbackElement.style.display = 'block'; } return; }
            new Chart(chartElement, {type:'bar', data:{labels:labels, datasets:[{label:<?= json_encode(t('Visits')) ?>, data:visits},{label:<?= json_encode(t('Conversions')) ?>, data:conversions}]}, options:{responsive:true, maintainAspectRatio:false, interaction:{mode:'index',intersect:false}, plugins:{legend:{position:'top',align:'start'}, tooltip:{mode:'index',intersect:false}}, scales:{x:{ticks:{maxRotation:35,minRotation:0}}, y:{beginAtZero:true,title:{display:true,text:<?= json_encode(t('Count')) ?>}}}}});
        }
        renderBarChart('mci-sources-chart', 'mci-sources-fallback', <?= json_encode($chartLabels($sourceRows), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>, <?= json_encode($chartVisits($sourceRows), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>, <?= json_encode($chartConversions($sourceRows), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>);
        renderBarChart('mci-variants-chart', 'mci-variants-fallback', <?= json_encode($chartLabels($contentRows), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>, <?= json_encode($chartVisits($contentRows), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>, <?= json_encode($chartConversions($contentRows), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>);
    })();
    </script>
<?php } ?>

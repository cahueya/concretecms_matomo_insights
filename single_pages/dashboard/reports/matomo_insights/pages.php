<?php defined('C5_EXECUTE') or die('Access Denied.'); ?>
<?php
$entryRows = $entryRows ?? [];
$searchRows = $searchRows ?? [];
$keywordRows = $keywordRows ?? [];
$campaignRows = $campaignRows ?? [];
$concreteRows = $concreteRows ?? [];
$unmatchedRows = $unmatchedRows ?? [];
$recentlyPublishedRows = $recentlyPublishedRows ?? [];
$summary = $summary ?? [];
$concreteSummary = $concreteSummary ?? [];
$secondaryErrors = $secondaryErrors ?? [];

$concreteChartLabels = [];
$concreteChartPageviews = [];
$concreteChartCampaignVisits = [];
foreach (array_slice($concreteRows, 0, 12) as $row) {
    $concreteChartLabels[] = (string) $row['title'];
    $concreteChartPageviews[] = (int) $row['pageviews'];
    $concreteChartCampaignVisits[] = (int) ($row['campaign_visits'] ?? 0);
}

$topEntryRows = $entryRows;
usort($topEntryRows, static function ($a, $b) { return ((int) ($b['entries'] ?? 0)) <=> ((int) ($a['entries'] ?? 0)); });

$topCampaignRows = $campaignRows;
usort($topCampaignRows, static function ($a, $b) { return ((int) ($b['visits'] ?? 0)) <=> ((int) ($a['visits'] ?? 0)); });
?>
<script src="<?= h(DIR_REL) ?>/packages/matomo_insights/js/chart.umd.min.js"></script>
<style>
.mci-filter-form{margin-bottom:1.5rem}.mci-filter-fields{display:flex;gap:.75rem;align-items:flex-end;flex-wrap:wrap}.mci-filter-field,.mci-filter-actions{margin-bottom:0}.mci-filter-field .form-label,.mci-filter-actions .form-label{display:block;margin-bottom:.35rem}.mci-filter-field select{min-width:150px}.mci-filter-field input[type=number]{max-width:110px}.mci-filter-actions .btn{display:inline-flex;align-items:center;justify-content:center;min-height:38px}.mci-summary-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:1rem;margin-bottom:1.5rem}.mci-summary-grid-six{grid-template-columns:repeat(6,minmax(0,1fr))}.mci-card{background:#fff;border:1px solid #ddd;border-radius:.25rem;padding:1rem;margin-bottom:1rem}.mci-label{color:#68737d;font-size:.8125rem;margin-bottom:.35rem}.mci-value{font-size:1.35rem;font-weight:600}.mci-metric{text-align:right;white-space:nowrap}.mci-muted{color:#68737d}.mci-two-column{display:grid;grid-template-columns:2fr 1fr;gap:1rem;margin-bottom:1rem}.mci-two-even{display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1rem}.mci-chart-container{position:relative;height:330px;min-height:330px}.mci-chart-fallback{display:none}.mci-small-table td,.mci-small-table th{font-size:.9rem}.mci-url{word-break:break-word}.mci-subtabs{margin-bottom:1rem}.mci-status{display:inline-block;border-radius:999px;padding:.2rem .55rem;font-size:.8125rem;font-weight:600}.mci-page-accordion-button{gap:1rem}.mci-page-accordion-title{flex:1;min-width:0;text-align:left}.mci-page-accordion-meta{display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;margin-left:auto;padding-right:1rem}.mci-page-detail-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:1rem;margin-bottom:1rem}.mci-page-detail-notes{border-top:1px solid #e5e5e5;padding-top:.75rem;color:#4b5563}.mci-value-small{font-size:1.05rem;font-weight:600}.mci-status-danger{background:#f8d7da;color:#842029}.mci-status-warning{background:#fff3cd;color:#664d03}.mci-status-info{background:#cff4fc;color:#055160}.mci-status-success{background:#d1e7dd;color:#0f5132}.mci-note{font-size:.875rem;color:#68737d;max-width:300px}.mci-score{font-size:1.05rem;font-weight:700}.mci-score-muted{color:#68737d}@media(max-width:1200px){.mci-summary-grid,.mci-summary-grid-six{grid-template-columns:repeat(2,minmax(0,1fr))}.mci-two-column,.mci-two-even{grid-template-columns:1fr}.mci-page-detail-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:768px){.mci-page-accordion-meta{width:100%;margin-left:0;margin-top:.5rem}.mci-page-accordion-button{align-items:flex-start;flex-direction:column}.mci-page-detail-grid{grid-template-columns:1fr}}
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
        <li class="nav-item" role="presentation"><button class="nav-link active" id="mci-pages-tab" data-bs-toggle="tab" data-bs-target="#mci-pages-pane" type="button" role="tab"><?= t('Pages') ?></button></li>
        <li class="nav-item" role="presentation"><button class="nav-link" id="mci-unmatched-tab" data-bs-toggle="tab" data-bs-target="#mci-unmatched-pane" type="button" role="tab"><?= t('Unmatched URLs') ?></button></li>
        <li class="nav-item" role="presentation"><button class="nav-link" id="mci-seo-tab" data-bs-toggle="tab" data-bs-target="#mci-seo-pane" type="button" role="tab"><?= t('SEO Snapshot') ?></button></li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="mci-pages-pane" role="tabpanel" aria-labelledby="mci-pages-tab">
            <div class="form-text mb-3"><?= t('This view lists concreteCMS pages and enriches them with matched Matomo page URL metrics. Pages marked with the Exclude from analytics attribute are skipped.') ?></div>
            <div class="mci-summary-grid mci-summary-grid-six">
                <div class="mci-card"><div class="mci-label"><?= t('CMS pages checked') ?></div><div class="mci-value"><?= number_format((int) ($concreteSummary['cms_pages'] ?? 0)) ?></div></div>
                <div class="mci-card"><div class="mci-label"><?= t('Average Score') ?></div><div class="mci-value"><?= number_format((int) ($concreteSummary['average_score'] ?? 0)) ?></div></div>
                <div class="mci-card"><div class="mci-label"><?= t('Strong Pages') ?></div><div class="mci-value"><?= number_format((int) ($concreteSummary['strong_pages'] ?? 0)) ?></div></div>
                <div class="mci-card"><div class="mci-label"><?= t('Needs Work') ?></div><div class="mci-value"><?= number_format((int) ($concreteSummary['needs_work_pages'] ?? 0)) ?></div></div>
                <div class="mci-card"><div class="mci-label"><?= t('No Data') ?></div><div class="mci-value"><?= number_format((int) ($concreteSummary['no_data_pages'] ?? 0)) ?></div></div>
                <div class="mci-card"><div class="mci-label"><?= t('Excluded') ?></div><div class="mci-value"><?= number_format((int) ($concreteSummary['excluded_from_analytics'] ?? 0)) ?></div></div>
            </div>

            <div class="mci-two-column">
                <div class="mci-card">
                    <h4><?= t('Top concreteCMS pages') ?></h4>
                    <?php if (count($concreteRows) === 0) { ?>
                        <p class="mci-muted"><?= t('No concreteCMS pages found for this view.') ?></p>
                    <?php } else { ?>
                        <div class="mci-chart-container"><canvas id="mci-concrete-pages-chart"></canvas></div>
                        <div id="mci-concrete-pages-fallback" class="alert alert-warning mci-chart-fallback"><?= t('Chart.js could not be loaded. The table below still contains the report data.') ?></div>
                    <?php } ?>
                </div>
                <div class="mci-card">
                    <h4><?= t('Campaign traffic snapshot') ?></h4>
                    <table class="table table-striped mci-small-table">
                        <thead><tr><th><?= t('Campaign') ?></th><th class="mci-metric"><?= t('Visits') ?></th><th class="mci-metric"><?= t('Conversions') ?></th></tr></thead>
                        <tbody>
                        <?php foreach (array_slice($topCampaignRows, 0, 8) as $row) { ?><tr><td><?= h($row['label']) ?></td><td class="mci-metric"><?= number_format((int) $row['visits']) ?></td><td class="mci-metric"><?= number_format((int) $row['conversions']) ?></td></tr><?php } ?>
                        <?php if (count($topCampaignRows) === 0) { ?><tr><td colspan="3" class="mci-muted"><?= t('No campaign data.') ?></td></tr><?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mci-card">
                <h4><?= t('Recently published pages') ?></h4>
                <div class="form-text mb-3"><?= t('Newest concreteCMS pages in this report, including their first Matomo signals.') ?></div>
                <table class="table table-striped mci-small-table align-middle">
                    <thead>
                        <tr>
                            <th><?= t('Page') ?></th>
                            <th><?= t('Published') ?></th>
                            <th class="mci-metric"><?= t('Score') ?></th>
                            <th><?= t('Status') ?></th>
                            <th class="mci-metric"><?= t('Pageviews') ?></th>
                            <th class="mci-metric"><?= t('Campaign') ?></th>
                            <th class="mci-metric"><?= t('Search') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentlyPublishedRows as $row) { ?>
                            <tr>
                                <td><strong><?= h($row['title']) ?></strong><br><a class="mci-muted" href="<?= URL::to($row['url'] ?? $row['path']) ?>" target="_blank" rel="noopener noreferrer"><?= h($row['path']) ?></a></td>
                                <td><?= h($row['public_date']) ?></td>
                                <td class="mci-metric"><?= number_format((int) ($row['performance_score'] ?? 0)) ?></td>
                                <td><span class="mci-status mci-status-<?= h($row['status_class'] ?? 'info') ?>"><?= h($row['status_label'] ?? '-') ?></span></td>
                                <td class="mci-metric"><?= number_format((int) ($row['pageviews'] ?? 0)) ?></td>
                                <td class="mci-metric"><?= $row['campaign_visits'] === null ? '&ndash;' : number_format((int) $row['campaign_visits']) ?></td>
                                <td class="mci-metric"><?= $row['search_visits'] === null ? '&ndash;' : number_format((int) $row['search_visits']) ?></td>
                            </tr>
                        <?php } ?>
                        <?php if (count($recentlyPublishedRows) === 0) { ?><tr><td colspan="7" class="mci-muted"><?= t('No recently published pages found.') ?></td></tr><?php } ?>
                    </tbody>
                </table>
            </div>

            <div class="mci-card">
                <h4><?= t('Page performance') ?></h4>
                <?php if (count($concreteRows) === 0) { ?>
                    <p class="mci-muted"><?= t('No rows available.') ?></p>
                <?php } else { ?>
                    <div class="accordion mci-page-accordion" id="mci-page-performance-accordion">
                        <?php foreach ($concreteRows as $index => $row) { ?>
                            <?php
                            $accordionId = 'mci-page-row-' . (int) $index;
                            $headingId = $accordionId . '-heading';
                            $collapseId = $accordionId . '-collapse';
                            ?>
                            <div class="accordion-item">
                                <h2 class="accordion-header" id="<?= h($headingId) ?>">
                                    <button class="accordion-button collapsed mci-page-accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#<?= h($collapseId) ?>" aria-expanded="false" aria-controls="<?= h($collapseId) ?>">
                                        <span class="mci-page-accordion-title">
                                            <strong><?= h($row['title']) ?></strong>
                                        </span>
                                        <span class="mci-page-accordion-meta">
                                            <span class="mci-score <?= ((int) ($row['pageviews'] ?? 0)) > 0 ? '' : 'mci-score-muted' ?>"><?= t('Score') ?> <?= number_format((int) ($row['performance_score'] ?? 0)) ?></span>
                                            <span class="mci-status mci-status-<?= h($row['performance_class'] ?? 'info') ?>"><?= h($row['performance_label'] ?? '-') ?></span>
                                            <span class="mci-status mci-status-<?= h($row['status_class']) ?>"><?= h($row['status_label']) ?></span>
                                        </span>
                                    </button>
                                </h2>
                                <div id="<?= h($collapseId) ?>" class="accordion-collapse collapse" aria-labelledby="<?= h($headingId) ?>" data-bs-parent="#mci-page-performance-accordion">
                                    <div class="accordion-body">
                                        <div class="mci-page-detail-grid">
                                            <div><div class="mci-label"><?= t('Path') ?></div><div class="mci-url"><a href="<?= URL::to($row['url'] ?? $row['path']) ?>" target="_blank" rel="noopener noreferrer"><?= h($row['path']) ?></a></div></div>
                                            <div><div class="mci-label"><?= t('Published') ?></div><div><?= h($row['public_date']) ?></div></div>
                                            <div><div class="mci-label"><?= t('Pageviews') ?></div><div class="mci-value-small"><?= number_format((int) $row['pageviews']) ?></div></div>
                                            <div><div class="mci-label"><?= t('Unique pageviews') ?></div><div class="mci-value-small"><?= number_format((int) $row['unique_pageviews']) ?></div></div>
                                            <div><div class="mci-label"><?= t('Campaign visits') ?></div><div class="mci-value-small"><?= $row['campaign_visits'] === null ? '&ndash;' : number_format((int) $row['campaign_visits']) ?></div></div>
                                            <div><div class="mci-label"><?= t('Search visits') ?></div><div class="mci-value-small"><?= $row['search_visits'] === null ? '&ndash;' : number_format((int) $row['search_visits']) ?></div></div>
                                            <div><div class="mci-label"><?= t('Avg. Time') ?></div><div><?= h($row['avg_time_on_page'] ?: '-') ?></div></div>
                                            <div><div class="mci-label"><?= t('Bounce Rate') ?></div><div><?= h($row['bounce_rate'] ?: '-') ?></div></div>
                                            <div><div class="mci-label"><?= t('Exit Rate') ?></div><div><?= h($row['exit_rate'] ?: '-') ?></div></div>
                                            <div><div class="mci-label"><?= t('Conversions') ?></div><div class="mci-value-small"><?= number_format((int) $row['conversions']) ?></div></div>
                                        </div>
                                        <div class="mci-page-detail-notes">
                                            <?php if (!empty($row['performance_message'])) { ?><div><strong><?= t('Performance') ?>:</strong> <?= h($row['performance_message']) ?></div><?php } ?>
                                            <?php if (!empty($row['status_message'])) { ?><div><strong><?= t('Status') ?>:</strong> <?= h($row['status_message']) ?></div><?php } ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                <?php } ?>
            </div>
        </div>

        <div class="tab-pane fade" id="mci-unmatched-pane" role="tabpanel" aria-labelledby="mci-unmatched-tab">
            <div class="form-text mb-3"><?= t('These Matomo page URLs could not be matched to a concreteCMS page. They may be old URLs, redirects, deleted pages, query variants, or technical paths.') ?></div>
            <div class="mci-summary-grid">
                <div class="mci-card"><div class="mci-label"><?= t('Unmatched URLs') ?></div><div class="mci-value"><?= number_format(count($unmatchedRows)) ?></div></div>
                <div class="mci-card"><div class="mci-label"><?= t('Total pageviews') ?></div><div class="mci-value"><?= number_format(array_sum(array_map(static function ($row) { return (int) ($row['pageviews'] ?? 0); }, $unmatchedRows))) ?></div></div>
                <div class="mci-card"><div class="mci-label"><?= t('Conversions') ?></div><div class="mci-value"><?= number_format(array_sum(array_map(static function ($row) { return (int) ($row['conversions'] ?? 0); }, $unmatchedRows))) ?></div></div>
            </div>
            <div class="mci-card">
                <h4><?= t('Unmatched Matomo URLs') ?></h4>
                <div class="table-responsive">
                    <table class="table table-striped align-middle">
                        <thead><tr><th><?= t('URL / Path') ?></th><th class="mci-metric"><?= t('Pageviews') ?></th><th class="mci-metric"><?= t('Unique') ?></th><th class="mci-metric"><?= t('Avg. Time') ?></th><th class="mci-metric"><?= t('Bounce') ?></th><th class="mci-metric"><?= t('Exit') ?></th><th class="mci-metric"><?= t('Conversions') ?></th></tr></thead>
                        <tbody>
                        <?php foreach ($unmatchedRows as $row) { ?>
                            <tr><td class="mci-url"><?= h($row['path'] ?? $row['label']) ?></td><td class="mci-metric"><?= number_format((int) ($row['pageviews'] ?? 0)) ?></td><td class="mci-metric"><?= number_format((int) ($row['unique_pageviews'] ?? 0)) ?></td><td class="mci-metric"><?= h($row['avg_time_on_page'] ?? '-') ?></td><td class="mci-metric"><?= h($row['bounce_rate'] ?? '-') ?></td><td class="mci-metric"><?= h($row['exit_rate'] ?? '-') ?></td><td class="mci-metric"><?= number_format((int) ($row['conversions'] ?? 0)) ?></td></tr>
                        <?php } ?>
                        <?php if (count($unmatchedRows) === 0) { ?><tr><td colspan="7" class="mci-muted"><?= t('No unmatched URLs found for the selected period and limit.') ?></td></tr><?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="mci-seo-pane" role="tabpanel" aria-labelledby="mci-seo-tab">
            <div class="mci-summary-grid">
                <div class="mci-card"><div class="mci-label"><?= t('Search visits') ?></div><div class="mci-value"><?= number_format((int) ($summary['search_visits'] ?? 0)) ?></div></div>
                <div class="mci-card"><div class="mci-label"><?= t('Entrances') ?></div><div class="mci-value"><?= number_format((int) ($summary['entrances'] ?? 0)) ?></div></div>
                <div class="mci-card"><div class="mci-label"><?= t('Pageviews') ?></div><div class="mci-value"><?= number_format((int) ($summary['pageviews'] ?? 0)) ?></div></div>
            </div>
            <div class="mci-two-even">
                <div class="mci-card">
                    <h4><?= t('Entry pages') ?></h4>
                    <table class="table table-striped mci-small-table">
                        <thead><tr><th><?= t('Page') ?></th><th class="mci-metric"><?= t('Entrances') ?></th><th class="mci-metric"><?= t('Actions / Entry') ?></th><th class="mci-metric"><?= t('Bounce') ?></th><th class="mci-metric"><?= t('Conversions') ?></th></tr></thead>
                        <tbody>
                        <?php foreach (array_slice($topEntryRows, 0, 10) as $row) { ?><tr><td class="mci-url"><?= h($row['label']) ?></td><td class="mci-metric"><?= number_format((int) $row['entries']) ?></td><td class="mci-metric"><?= number_format((float) $row['actions_per_entry'], 2) ?></td><td class="mci-metric"><?= h($row['bounce_rate']) ?></td><td class="mci-metric"><?= number_format((int) $row['conversions']) ?></td></tr><?php } ?>
                        <?php if (count($topEntryRows) === 0) { ?><tr><td colspan="5" class="mci-muted"><?= t('No entry page data.') ?></td></tr><?php } ?>
                        </tbody>
                    </table>
                </div>
                <div class="mci-card">
                    <h4><?= t('SEO snapshot') ?></h4>
                    <h5><?= t('Search engines') ?></h5>
                    <table class="table table-striped mci-small-table">
                        <tbody>
                        <?php foreach (array_slice($searchRows, 0, 5) as $row) { ?><tr><td><?= h($row['label']) ?></td><td class="mci-metric"><?= number_format((int) $row['visits']) ?></td></tr><?php } ?>
                        <?php if (count($searchRows) === 0) { ?><tr><td class="mci-muted"><?= t('No search engine data.') ?></td></tr><?php } ?>
                        </tbody>
                    </table>
                    <h5><?= t('Keywords') ?></h5>
                    <table class="table table-striped mci-small-table">
                        <tbody>
                        <?php foreach (array_slice($keywordRows, 0, 5) as $row) { ?><tr><td><?= h($row['label']) ?></td><td class="mci-metric"><?= number_format((int) $row['visits']) ?></td></tr><?php } ?>
                        <?php if (count($keywordRows) === 0) { ?><tr><td class="mci-muted"><?= t('No keyword data.') ?></td></tr><?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
    (function() {
        var dateSelect = document.getElementById('mci-date');
        var fromInput = document.getElementById('mci-from');
        var toInput = document.getElementById('mci-to');
        function toggleCustomRange() { var enabled = dateSelect && dateSelect.value === 'custom'; if (fromInput) { fromInput.disabled = !enabled; } if (toInput) { toInput.disabled = !enabled; } }
        if (dateSelect) { dateSelect.addEventListener('change', toggleCustomRange); }
        toggleCustomRange();

        function renderBarChart(canvasId, fallbackId, labels, primary, secondary, primaryLabel, secondaryLabel) {
            var chartElement = document.getElementById(canvasId);
            var fallbackElement = document.getElementById(fallbackId);
            if (!chartElement || labels.length === 0) { if (chartElement) { chartElement.closest('.mci-chart-container').style.display = 'none'; } return; }
            if (typeof Chart === 'undefined') { chartElement.style.display = 'none'; if (fallbackElement) { fallbackElement.style.display = 'block'; } return; }
            new Chart(chartElement, {type:'bar', data:{labels:labels, datasets:[{label:primaryLabel, data:primary},{label:secondaryLabel, data:secondary}]}, options:{responsive:true, maintainAspectRatio:false, interaction:{mode:'index',intersect:false}, plugins:{legend:{position:'top',align:'start'}, tooltip:{mode:'index',intersect:false}}, scales:{x:{ticks:{maxRotation:45,minRotation:0}}, y:{beginAtZero:true,title:{display:true,text:<?= json_encode(t('Count')) ?>}}}}});
        }
        renderBarChart('mci-concrete-pages-chart', 'mci-concrete-pages-fallback', <?= json_encode($concreteChartLabels, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>, <?= json_encode($concreteChartPageviews, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>, <?= json_encode($concreteChartCampaignVisits, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>, <?= json_encode(t('Pageviews')) ?>, <?= json_encode(t('Campaign visits')) ?>);
    })();
    </script>
<?php } ?>

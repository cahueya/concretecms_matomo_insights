<?php
namespace Concrete\Package\MatomoInsights\Src;

trait ReportControllerTrait
{
    public function getSettings(): array
    {
        $pkg = \Package::getByHandle('matomo_insights');
        $cacheTtl = $pkg->getConfig()->get('settings.cache_ttl_minutes');

        return [
            'base_url' => (string) ($pkg->getConfig()->get('settings.matomo_base_url') ?: ''),
            'site_id' => (string) ($pkg->getConfig()->get('settings.matomo_site_id') ?: ''),
            'token_auth' => (string) ($pkg->getConfig()->get('settings.matomo_token_auth') ?: ''),
            'default_date' => (string) ($pkg->getConfig()->get('settings.matomo_default_date') ?: 'last30'),
            'cache_ttl_minutes' => is_numeric($cacheTtl) ? (int) $cacheTtl : 30,
        ];
    }

    public function hasRequiredSettings(array $settings): bool
    {
        return trim($settings['base_url']) !== '' && trim($settings['site_id']) !== '' && trim($settings['token_auth']) !== '';
    }

    public function getRequestSettings(): array
    {
        $settings = $this->getSettings();
        $settings['_force_refresh'] = $this->isForceRefresh();

        return $settings;
    }

    public function isForceRefresh(): bool
    {
        return (string) $this->request->query->get('refresh', '') === '1';
    }

    public function getDateFilter(): string
    {
        $settings = $this->getSettings();
        $preset = (string) $this->request->query->get('date', $settings['default_date'] ?: 'last30');

        if ($preset === 'custom') {
            $from = $this->normalizeDateInput((string) $this->request->query->get('from', ''));
            $to = $this->normalizeDateInput((string) $this->request->query->get('to', ''));
            if ($from !== '' && $to !== '') {
                if (strtotime($from) > strtotime($to)) {
                    [$from, $to] = [$to, $from];
                }
                return $from . ',' . $to;
            }
        }

        return in_array($preset, ['last7', 'last30', 'last90'], true) ? $preset : 'last30';
    }

    public function getDatePreset(): string
    {
        $preset = (string) $this->request->query->get('date', '');
        return in_array($preset, ['last7', 'last30', 'last90', 'custom'], true) ? $preset : $this->getSettings()['default_date'];
    }

    public function getCustomFrom(): string
    {
        return $this->normalizeDateInput((string) $this->request->query->get('from', ''));
    }

    public function getCustomTo(): string
    {
        return $this->normalizeDateInput((string) $this->request->query->get('to', ''));
    }

    public function normalizeDateInput(string $date): string
    {
        $date = trim($date);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return '';
        }
        $parts = explode('-', $date);
        return checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0]) ? $date : '';
    }

    public function getPreviousDateFilter(string $date): string
    {
        $map = [
            'last7' => 'previous7',
            'last30' => 'previous30',
            'last90' => 'previous90',
        ];

        if (isset($map[$date])) {
            return $map[$date];
        }

        if (strpos($date, ',') !== false) {
            [$from, $to] = array_map('trim', explode(',', $date, 2));
            if ($this->normalizeDateInput($from) !== '' && $this->normalizeDateInput($to) !== '') {
                $fromTs = strtotime($from . ' 00:00:00');
                $toTs = strtotime($to . ' 00:00:00');
                if ($fromTs !== false && $toTs !== false) {
                    $days = max(1, (int) floor(($toTs - $fromTs) / 86400) + 1);
                    $previousTo = date('Y-m-d', $fromTs - 86400);
                    $previousFrom = date('Y-m-d', $fromTs - ($days * 86400));
                    return $previousFrom . ',' . $previousTo;
                }
            }
        }

        return 'previous30';
    }

    public function getLimitFilter(): int
    {
        $limit = (int) $this->request->query->get('limit', 25);
        if ($limit < 5) {
            return 5;
        }
        if ($limit > 100) {
            return 100;
        }
        return $limit;
    }

    public function normalizeRows(array $rows): array
    {
        $normalized = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $normalized[] = [
                'label' => (string) ($row['label'] ?? ''),
                'visits' => (int) ($row['nb_visits'] ?? 0),
                'unique_visitors' => (int) ($row['nb_uniq_visitors'] ?? 0),
                'actions' => (int) ($row['nb_actions'] ?? 0),
                'actions_per_visit' => (string) ($row['nb_actions_per_visit'] ?? ''),
                'bounce_rate' => (string) ($row['bounce_rate'] ?? ''),
                'bounce_rate_value' => $this->percentageToFloat((string) ($row['bounce_rate'] ?? '')),
                'avg_time_on_site' => (string) ($row['avg_time_on_site'] ?? ''),
                'conversions' => (int) ($row['nb_conversions'] ?? 0),
                'conversion_rate' => (string) ($row['conversion_rate'] ?? ''),
                'conversion_rate_value' => $this->percentageToFloat((string) ($row['conversion_rate'] ?? '')),
            ];
        }

        return $normalized;
    }

    public function buildSummary(array $rows): array
    {
        $summary = [
            'visits' => 0,
            'unique_visitors' => 0,
            'actions' => 0,
            'conversions' => 0,
            'top_label' => '',
            'top_visits' => 0,
            'actions_per_visit' => 0.0,
            'conversion_rate' => 0.0,
        ];

        foreach ($rows as $row) {
            $summary['visits'] += (int) ($row['visits'] ?? 0);
            $summary['unique_visitors'] += (int) ($row['unique_visitors'] ?? 0);
            $summary['actions'] += (int) ($row['actions'] ?? 0);
            $summary['conversions'] += (int) ($row['conversions'] ?? 0);
            if ((int) ($row['visits'] ?? 0) > $summary['top_visits']) {
                $summary['top_visits'] = (int) $row['visits'];
                $summary['top_label'] = (string) ($row['label'] ?? '');
            }
        }

        if ($summary['visits'] > 0) {
            $summary['actions_per_visit'] = $summary['actions'] / $summary['visits'];
            $summary['conversion_rate'] = ($summary['conversions'] / $summary['visits']) * 100;
        }

        return $summary;
    }

    public function buildComparison(array $current, array $previous): array
    {
        $keys = ['visits', 'unique_visitors', 'actions', 'conversions', 'actions_per_visit', 'conversion_rate'];
        $comparison = [];
        foreach ($keys as $key) {
            $now = (float) ($current[$key] ?? 0);
            $before = (float) ($previous[$key] ?? 0);
            $comparison[$key] = [
                'current' => $now,
                'previous' => $before,
                'absolute' => $now - $before,
                'percent' => $before > 0 ? (($now - $before) / $before) * 100 : null,
            ];
        }

        return $comparison;
    }

    public function formatDelta(array $delta, bool $percentagePoint = false): string
    {
        $absolute = (float) ($delta['absolute'] ?? 0);
        if ($percentagePoint) {
            return ($absolute >= 0 ? '+' : '') . number_format($absolute, 1) . ' pp';
        }

        if ($delta['percent'] === null) {
            if ($absolute === 0.0) {
                return '0';
            }
            return ($absolute >= 0 ? '+' : '') . number_format($absolute, 0);
        }

        return ($delta['percent'] >= 0 ? '+' : '') . number_format((float) $delta['percent'], 1) . '%';
    }

    public function deltaClass(array $delta, bool $lowerIsBetter = false): string
    {
        $absolute = (float) ($delta['absolute'] ?? 0);
        if (abs($absolute) < 0.00001) {
            return 'mci-delta-neutral';
        }
        $positive = $absolute > 0;
        if ($lowerIsBetter) {
            $positive = !$positive;
        }

        return $positive ? 'mci-delta-good' : 'mci-delta-bad';
    }

    public function buildInsights(array $rows): array
    {
        $insights = [];
        if (count($rows) === 0) {
            return $insights;
        }

        $byVisits = $rows;
        usort($byVisits, static function ($a, $b) {
            return ((int) ($b['visits'] ?? 0)) <=> ((int) ($a['visits'] ?? 0));
        });
        $topTraffic = $byVisits[0] ?? null;
        if ($topTraffic) {
            $insights[] = [
                'label' => t('Top traffic'),
                'value' => (string) ($topTraffic['label'] ?? '-'),
                'meta' => t('%s visits', number_format((int) ($topTraffic['visits'] ?? 0))),
            ];
        }

        $byConversions = array_values(array_filter($rows, static function ($row) {
            return (int) ($row['conversions'] ?? 0) > 0;
        }));
        usort($byConversions, static function ($a, $b) {
            return ((int) ($b['conversions'] ?? 0)) <=> ((int) ($a['conversions'] ?? 0));
        });
        if (isset($byConversions[0])) {
            $insights[] = [
                'label' => t('Top conversions'),
                'value' => (string) ($byConversions[0]['label'] ?? '-'),
                'meta' => t('%s conversions', number_format((int) ($byConversions[0]['conversions'] ?? 0))),
            ];
        }

        $qualified = array_values(array_filter($rows, static function ($row) {
            return (int) ($row['visits'] ?? 0) >= 10;
        }));
        usort($qualified, static function ($a, $b) {
            return ((float) ($b['conversion_rate_value'] ?? 0)) <=> ((float) ($a['conversion_rate_value'] ?? 0));
        });
        if (isset($qualified[0]) && (float) ($qualified[0]['conversion_rate_value'] ?? 0) > 0) {
            $insights[] = [
                'label' => t('Best conversion rate'),
                'value' => (string) ($qualified[0]['label'] ?? '-'),
                'meta' => number_format((float) $qualified[0]['conversion_rate_value'], 1) . '%',
            ];
        }

        usort($qualified, static function ($a, $b) {
            return ((float) ($b['bounce_rate_value'] ?? 0)) <=> ((float) ($a['bounce_rate_value'] ?? 0));
        });
        if (isset($qualified[0]) && (float) ($qualified[0]['bounce_rate_value'] ?? 0) >= 60) {
            $insights[] = [
                'label' => t('Needs attention'),
                'value' => (string) ($qualified[0]['label'] ?? '-'),
                'meta' => t('Bounce rate %s', number_format((float) $qualified[0]['bounce_rate_value'], 1) . '%'),
            ];
        }

        return $insights;
    }

    public function normalizeTrend(array $data): array
    {
        $trend = [];
        foreach ($data as $date => $row) {
            if (!is_array($row)) {
                continue;
            }
            $trend[(string) $date] = [
                'date' => (string) $date,
                'visits' => (int) ($row['nb_visits'] ?? 0),
                'actions' => (int) ($row['nb_actions'] ?? 0),
                'conversions' => (int) ($row['nb_conversions'] ?? 0),
            ];
        }
        ksort($trend);
        return array_values($trend);
    }

    public function normalizeCampaignTrend(array $data): array
    {
        $trend = [];
        foreach ($data as $date => $rows) {
            $visits = 0;
            $actions = 0;
            $conversions = 0;
            if (is_array($rows)) {
                foreach ($rows as $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $visits += (int) ($row['nb_visits'] ?? 0);
                    $actions += (int) ($row['nb_actions'] ?? 0);
                    $conversions += (int) ($row['nb_conversions'] ?? 0);
                }
            }
            $trend[(string) $date] = [
                'date' => (string) $date,
                'visits' => $visits,
                'actions' => $actions,
                'conversions' => $conversions,
            ];
        }
        ksort($trend);
        return array_values($trend);
    }


    public function normalizePageRows(array $rows): array
    {
        $normalized = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $pageviews = (int) ($row['nb_hits'] ?? $row['nb_pageviews'] ?? $row['nb_actions'] ?? 0);
            $uniquePageviews = (int) ($row['nb_visits'] ?? $row['nb_uniq_pageviews'] ?? $row['nb_uniq_visitors'] ?? 0);
            $normalized[] = [
                'label' => (string) ($row['label'] ?? ''),
                'pageviews' => $pageviews,
                'unique_pageviews' => $uniquePageviews,
                'visits' => (int) ($row['nb_visits'] ?? $uniquePageviews),
                'unique_visitors' => (int) ($row['nb_uniq_visitors'] ?? 0),
                'avg_time_on_page' => (string) ($row['avg_time_on_page'] ?? $row['avg_time_on_site'] ?? ''),
                'bounce_rate' => (string) ($row['bounce_rate'] ?? ''),
                'bounce_rate_value' => $this->percentageToFloat((string) ($row['bounce_rate'] ?? '')),
                'exit_rate' => (string) ($row['exit_rate'] ?? ''),
                'exit_rate_value' => $this->percentageToFloat((string) ($row['exit_rate'] ?? '')),
                'conversions' => (int) ($row['nb_conversions'] ?? 0),
                'conversion_rate' => (string) ($row['conversion_rate'] ?? ''),
                'conversion_rate_value' => $this->percentageToFloat((string) ($row['conversion_rate'] ?? '')),
            ];
        }

        return $normalized;
    }

    public function normalizeEntryPageRows(array $rows): array
    {
        $normalized = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $entries = (int) ($row['entry_nb_visits'] ?? $row['nb_visits'] ?? 0);
            $actions = (int) ($row['entry_nb_actions'] ?? $row['nb_actions'] ?? 0);
            $bounceCount = (int) ($row['entry_bounce_count'] ?? 0);
            $bounceRate = (string) ($row['entry_bounce_rate'] ?? $row['bounce_rate'] ?? '');
            if ($bounceRate === '' && $entries > 0 && $bounceCount > 0) {
                $bounceRate = number_format(($bounceCount / $entries) * 100, 1) . '%';
            }
            $normalized[] = [
                'label' => (string) ($row['label'] ?? ''),
                'entries' => $entries,
                'actions' => $actions,
                'actions_per_entry' => $entries > 0 ? $actions / $entries : 0.0,
                'bounce_rate' => $bounceRate,
                'bounce_rate_value' => $this->percentageToFloat($bounceRate),
                'avg_time_on_site' => (string) ($row['entry_avg_time_on_site'] ?? $row['avg_time_on_site'] ?? ''),
                'conversions' => (int) ($row['entry_nb_conversions'] ?? $row['nb_conversions'] ?? 0),
            ];
        }

        return $normalized;
    }

    public function buildPageSummary(array $pageRows, array $entryRows = [], array $searchRows = [], array $campaignRows = []): array
    {
        $summary = [
            'pageviews' => 0,
            'unique_pageviews' => 0,
            'entrances' => 0,
            'search_visits' => 0,
            'campaign_visits' => 0,
            'conversions' => 0,
            'top_page_label' => '',
            'top_pageviews' => 0,
        ];

        foreach ($pageRows as $row) {
            $summary['pageviews'] += (int) ($row['pageviews'] ?? 0);
            $summary['unique_pageviews'] += (int) ($row['unique_pageviews'] ?? 0);
            $summary['conversions'] += (int) ($row['conversions'] ?? 0);
            if ((int) ($row['pageviews'] ?? 0) > $summary['top_pageviews']) {
                $summary['top_pageviews'] = (int) ($row['pageviews'] ?? 0);
                $summary['top_page_label'] = (string) ($row['label'] ?? '');
            }
        }

        foreach ($entryRows as $row) {
            $summary['entrances'] += (int) ($row['entries'] ?? 0);
        }
        foreach ($searchRows as $row) {
            $summary['search_visits'] += (int) ($row['visits'] ?? 0);
        }
        foreach ($campaignRows as $row) {
            $summary['campaign_visits'] += (int) ($row['visits'] ?? 0);
        }

        return $summary;
    }


    public function normalizeGoalDefinitions(array $rows): array
    {
        $definitions = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $definitions[] = [
                'id' => (string) ($row['idgoal'] ?? $row['id'] ?? ''),
                'name' => (string) ($row['name'] ?? $row['label'] ?? ''),
                'description' => (string) ($row['description'] ?? ''),
                'match_attribute' => (string) ($row['match_attribute'] ?? ''),
                'pattern' => (string) ($row['pattern'] ?? ''),
                'allow_multiple' => !empty($row['allow_multiple']),
            ];
        }

        return $definitions;
    }

    public function buildGoalConversionSummary(array $goalRows, array $campaignRows = [], array $sourceRows = [], array $contentRows = []): array
    {
        $summary = $this->buildSummary($goalRows);
        $summary['campaign_conversions'] = 0;
        $summary['source_conversions'] = 0;
        $summary['content_conversions'] = 0;
        $summary['top_campaign_conversion_label'] = '';
        $summary['top_campaign_conversions'] = 0;
        $summary['top_source_conversion_label'] = '';
        $summary['top_source_conversions'] = 0;
        $summary['top_content_conversion_label'] = '';
        $summary['top_content_conversions'] = 0;

        foreach ($campaignRows as $row) {
            $conversions = (int) ($row['conversions'] ?? 0);
            $summary['campaign_conversions'] += $conversions;
            if ($conversions > $summary['top_campaign_conversions']) {
                $summary['top_campaign_conversions'] = $conversions;
                $summary['top_campaign_conversion_label'] = (string) ($row['label'] ?? '');
            }
        }
        foreach ($sourceRows as $row) {
            $conversions = (int) ($row['conversions'] ?? 0);
            $summary['source_conversions'] += $conversions;
            if ($conversions > $summary['top_source_conversions']) {
                $summary['top_source_conversions'] = $conversions;
                $summary['top_source_conversion_label'] = (string) ($row['label'] ?? '');
            }
        }
        foreach ($contentRows as $row) {
            $conversions = (int) ($row['conversions'] ?? 0);
            $summary['content_conversions'] += $conversions;
            if ($conversions > $summary['top_content_conversions']) {
                $summary['top_content_conversions'] = $conversions;
                $summary['top_content_conversion_label'] = (string) ($row['label'] ?? '');
            }
        }

        return $summary;
    }


    public function buildAlertInsights(array $campaignRows, array $sourceRows = [], array $contentRows = []): array
    {
        $alerts = [];
        $this->appendAlertInsightsForGroup($alerts, t('Campaign'), $campaignRows);
        $this->appendAlertInsightsForGroup($alerts, t('Source'), $sourceRows);
        $this->appendAlertInsightsForGroup($alerts, t('Content'), $contentRows);

        usort($alerts, static function ($a, $b) {
            $severityOrder = ['danger' => 0, 'warning' => 1, 'success' => 2, 'info' => 3];
            $aSeverity = $severityOrder[$a['severity'] ?? 'info'] ?? 3;
            $bSeverity = $severityOrder[$b['severity'] ?? 'info'] ?? 3;
            if ($aSeverity !== $bSeverity) {
                return $aSeverity <=> $bSeverity;
            }
            return ((int) ($b['visits'] ?? 0)) <=> ((int) ($a['visits'] ?? 0));
        });

        return array_slice($alerts, 0, 30);
    }

    public function appendAlertInsightsForGroup(array &$alerts, string $group, array $rows): void
    {
        foreach ($rows as $row) {
            $label = (string) ($row['label'] ?? '');
            $visits = (int) ($row['visits'] ?? 0);
            if ($label === '' || $visits < 10) {
                continue;
            }

            $conversions = (int) ($row['conversions'] ?? 0);
            $bounceRate = (float) ($row['bounce_rate_value'] ?? 0);
            $conversionRate = (float) ($row['conversion_rate_value'] ?? 0);
            $actionsPerVisit = $this->numberToFloat((string) ($row['actions_per_visit'] ?? ''));

            if ($bounceRate >= 70.0 && $visits >= 20) {
                $alerts[] = [
                    'severity' => 'warning',
                    'group' => $group,
                    'label' => $label,
                    'title' => t('High bounce rate'),
                    'message' => t('This item receives traffic but many visitors leave after the first page.'),
                    'metric' => number_format($bounceRate, 1) . '% ' . t('bounce rate'),
                    'visits' => $visits,
                ];
            }

            if ($conversions === 0 && $visits >= 30) {
                $alerts[] = [
                    'severity' => 'danger',
                    'group' => $group,
                    'label' => $label,
                    'title' => t('Traffic without conversions'),
                    'message' => t('This item has meaningful traffic but no conversions in the selected period.'),
                    'metric' => t('%s visits, 0 conversions', number_format($visits)),
                    'visits' => $visits,
                ];
            }

            if ($actionsPerVisit > 0 && $actionsPerVisit < 1.3 && $visits >= 20) {
                $alerts[] = [
                    'severity' => 'warning',
                    'group' => $group,
                    'label' => $label,
                    'title' => t('Weak engagement'),
                    'message' => t('Visitors do not perform many actions after arriving.'),
                    'metric' => number_format($actionsPerVisit, 2) . ' ' . t('actions / visit'),
                    'visits' => $visits,
                ];
            }

            if ($conversionRate >= 5.0 && $visits >= 10) {
                $alerts[] = [
                    'severity' => 'success',
                    'group' => $group,
                    'label' => $label,
                    'title' => t('Strong conversion rate'),
                    'message' => t('This item converts well relative to its traffic.'),
                    'metric' => number_format($conversionRate, 1) . '% ' . t('conversion rate'),
                    'visits' => $visits,
                ];
            }
        }
    }

    public function summarizeAlerts(array $alerts): array
    {
        $summary = ['danger' => 0, 'warning' => 0, 'success' => 0, 'info' => 0, 'total' => count($alerts)];
        foreach ($alerts as $alert) {
            $severity = (string) ($alert['severity'] ?? 'info');
            if (!isset($summary[$severity])) {
                $severity = 'info';
            }
            $summary[$severity]++;
        }

        return $summary;
    }


    public function buildChangeRows(array $currentRows, array $previousRows, string $metricKey = 'visits'): array
    {
        $currentByLabel = [];
        foreach ($currentRows as $row) {
            $label = (string) ($row['label'] ?? '');
            if ($label === '') {
                continue;
            }
            $currentByLabel[$label] = $row;
        }

        $previousByLabel = [];
        foreach ($previousRows as $row) {
            $label = (string) ($row['label'] ?? '');
            if ($label === '') {
                continue;
            }
            $previousByLabel[$label] = $row;
        }

        $labels = array_unique(array_merge(array_keys($currentByLabel), array_keys($previousByLabel)));
        $changes = [];
        foreach ($labels as $label) {
            $current = (float) ($currentByLabel[$label][$metricKey] ?? 0);
            $previous = (float) ($previousByLabel[$label][$metricKey] ?? 0);
            $absolute = $current - $previous;
            $changes[] = [
                'label' => $label,
                'current' => $current,
                'previous' => $previous,
                'absolute' => $absolute,
                'percent' => $previous > 0 ? (($absolute / $previous) * 100) : null,
            ];
        }

        usort($changes, static function ($a, $b) {
            return abs((float) ($b['absolute'] ?? 0)) <=> abs((float) ($a['absolute'] ?? 0));
        });

        return $changes;
    }

    public function topGainers(array $changes, int $limit = 10): array
    {
        $rows = array_values(array_filter($changes, static function ($row) {
            return (float) ($row['absolute'] ?? 0) > 0;
        }));
        usort($rows, static function ($a, $b) {
            return (float) ($b['absolute'] ?? 0) <=> (float) ($a['absolute'] ?? 0);
        });

        return array_slice($rows, 0, $limit);
    }

    public function topLosers(array $changes, int $limit = 10): array
    {
        $rows = array_values(array_filter($changes, static function ($row) {
            return (float) ($row['absolute'] ?? 0) < 0;
        }));
        usort($rows, static function ($a, $b) {
            return (float) ($a['absolute'] ?? 0) <=> (float) ($b['absolute'] ?? 0);
        });

        return array_slice($rows, 0, $limit);
    }

    public function formatChangeValue(array $change): string
    {
        $absolute = (float) ($change['absolute'] ?? 0);
        return ($absolute >= 0 ? '+' : '') . number_format($absolute, 0);
    }

    public function formatChangePercent(array $change): string
    {
        if (($change['percent'] ?? null) === null) {
            return (float) ($change['absolute'] ?? 0) === 0.0 ? '0%' : t('new');
        }

        $percent = (float) $change['percent'];
        return ($percent >= 0 ? '+' : '') . number_format($percent, 1) . '%';
    }

    public function changeClass(array $change): string
    {
        $absolute = (float) ($change['absolute'] ?? 0);
        if (abs($absolute) < 0.00001) {
            return 'mci-delta-neutral';
        }

        return $absolute > 0 ? 'mci-delta-good' : 'mci-delta-bad';
    }



    public function normalizePathForMatching(string $value): string
    {
        $value = trim(html_entity_decode($value, ENT_QUOTES, 'UTF-8'));
        if ($value === '') {
            return '/';
        }

        if (preg_match('#^https?://#i', $value)) {
            $path = (string) parse_url($value, PHP_URL_PATH);
        } else {
            $questionPos = strpos($value, '?');
            $path = $questionPos === false ? $value : substr($value, 0, $questionPos);
        }

        $path = trim($path);
        if ($path === '' || $path === 'index.php' || $path === '/index.php') {
            return '/';
        }

        if ($path[0] !== '/') {
            $path = '/' . $path;
        }

        $path = preg_replace('#/+#', '/', $path);
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        return $path ?: '/';
    }

    public function buildPageMetricMap(array $pageRows): array
    {
        $map = [];
        foreach ($pageRows as $row) {
            $path = $this->normalizePathForMatching((string) ($row['label'] ?? ''));
            if ($path === '') {
                continue;
            }
            if (!isset($map[$path])) {
                $map[$path] = $row;
                continue;
            }

            $map[$path]['pageviews'] = (int) ($map[$path]['pageviews'] ?? 0) + (int) ($row['pageviews'] ?? 0);
            $map[$path]['unique_pageviews'] = (int) ($map[$path]['unique_pageviews'] ?? 0) + (int) ($row['unique_pageviews'] ?? 0);
            $map[$path]['visits'] = (int) ($map[$path]['visits'] ?? 0) + (int) ($row['visits'] ?? 0);
            $map[$path]['conversions'] = (int) ($map[$path]['conversions'] ?? 0) + (int) ($row['conversions'] ?? 0);
        }

        return $map;
    }

    public function sumVisits(array $rows): int
    {
        $sum = 0;
        foreach ($rows as $row) {
            $sum += (int) ($row['visits'] ?? 0);
        }

        return $sum;
    }

    public function buildConcretePageContextRows(array $cmsPages, array $pageMetricMap, MatomoApiClient $client, array $settings, string $date): array
    {
        $rows = [];
        $campaignSegmentsAvailable = true;
        $searchSegmentsAvailable = true;

        foreach ($cmsPages as $page) {
            if (!is_object($page)) {
                continue;
            }

            $path = method_exists($page, 'getCollectionPath') ? (string) $page->getCollectionPath() : '';
            $path = $this->normalizePathForMatching($path);
            if ($path === '' || strpos($path, '/dashboard') === 0) {
                continue;
            }

            $metrics = $pageMetricMap[$path] ?? [];
            $pageviews = (int) ($metrics['pageviews'] ?? 0);
            $uniquePageviews = (int) ($metrics['unique_pageviews'] ?? 0);
            $conversions = (int) ($metrics['conversions'] ?? 0);
            $bounceRate = (string) ($metrics['bounce_rate'] ?? '');
            $bounceRateValue = (float) ($metrics['bounce_rate_value'] ?? 0);
            $avgTime = (string) ($metrics['avg_time_on_page'] ?? '');

            $campaignVisits = null;
            $searchVisits = null;

            if ($pageviews > 0) {
                if ($campaignSegmentsAvailable) {
                    try {
                        $campaignVisits = $this->sumVisits($this->normalizeRows($client->request($settings, 'Referrers.getCampaigns', [
                            'period' => 'range',
                            'date' => $date,
                            'filter_limit' => 100,
                            'segment' => 'pageUrl=@' . $path,
                        ])));
                    } catch (\Throwable $e) {
                        $campaignSegmentsAvailable = false;
                        $campaignVisits = null;
                    }
                }

                if ($searchSegmentsAvailable) {
                    try {
                        $searchVisits = $this->sumVisits($this->normalizeRows($client->request($settings, 'Referrers.getSearchEngines', [
                            'period' => 'range',
                            'date' => $date,
                            'filter_limit' => 100,
                            'segment' => 'pageUrl=@' . $path,
                        ])));
                    } catch (\Throwable $e) {
                        $searchSegmentsAvailable = false;
                        $searchVisits = null;
                    }
                }
            } else {
                $campaignVisits = 0;
                $searchVisits = 0;
            }

            $status = $this->evaluateConcretePageStatus($pageviews, $campaignVisits, $searchVisits, $bounceRateValue, $conversions);
            $performance = $this->calculatePagePerformanceScore($pageviews, $uniquePageviews, $campaignVisits, $searchVisits, $bounceRateValue, $avgTime, $conversions);
            $rows[] = [
                'title' => method_exists($page, 'getCollectionName') ? (string) $page->getCollectionName() : '',
                'path' => $path,
                'url' => $path,
                'public_date' => method_exists($page, 'getCollectionDatePublic') ? (string) $page->getCollectionDatePublic() : '',
                'pageviews' => $pageviews,
                'unique_pageviews' => $uniquePageviews,
                'campaign_visits' => $campaignVisits,
                'search_visits' => $searchVisits,
                'bounce_rate' => $bounceRate,
                'bounce_rate_value' => $bounceRateValue,
                'exit_rate' => (string) ($metrics['exit_rate'] ?? ''),
                'exit_rate_value' => (float) ($metrics['exit_rate_value'] ?? 0),
                'avg_time_on_page' => $avgTime,
                'conversions' => $conversions,
                'performance_score' => $performance['score'],
                'performance_label' => $performance['label'],
                'performance_class' => $performance['class'],
                'performance_message' => $performance['message'],
                'status_label' => $status['label'],
                'status_class' => $status['class'],
                'status_message' => $status['message'],
            ];
        }

        usort($rows, static function ($a, $b) {
            $attentionOrder = ['danger' => 0, 'warning' => 1, 'info' => 2, 'success' => 3];
            $aOrder = $attentionOrder[$a['status_class'] ?? 'info'] ?? 2;
            $bOrder = $attentionOrder[$b['status_class'] ?? 'info'] ?? 2;
            if ($aOrder !== $bOrder) {
                return $aOrder <=> $bOrder;
            }

            return ((int) ($b['pageviews'] ?? 0)) <=> ((int) ($a['pageviews'] ?? 0));
        });

        return $rows;
    }

    public function calculatePagePerformanceScore(int $pageviews, int $uniquePageviews, ?int $campaignVisits, ?int $searchVisits, float $bounceRate, string $avgTimeOnPage, int $conversions): array
    {
        if ($pageviews <= 0) {
            return [
                'score' => 0,
                'label' => t('No data'),
                'class' => 'info',
                'message' => t('No Matomo page data was found for the selected period.'),
            ];
        }

        $score = 0.0;

        // Traffic signal, capped at 20 points.
        $score += min(12.0, ($pageviews / 50.0) * 12.0);
        $score += min(8.0, ($uniquePageviews / 30.0) * 8.0);

        // Engagement signal, capped at 35 points.
        if ($bounceRate > 0.0) {
            $score += max(0.0, min(20.0, (100.0 - $bounceRate) / 100.0 * 20.0));
        } else {
            $score += 10.0;
        }

        $seconds = $this->durationToSeconds($avgTimeOnPage);
        $score += min(15.0, ($seconds / 180.0) * 15.0);

        // Outcome signal, capped at 25 points.
        if ($conversions > 0) {
            $conversionRate = ($conversions / max(1, $pageviews)) * 100.0;
            $score += min(25.0, 10.0 + ($conversionRate * 3.0));
        }

        // Acquisition diversity signal, capped at 20 points.
        if (($campaignVisits ?? 0) > 0) {
            $score += min(10.0, (($campaignVisits ?? 0) / max(1, $pageviews)) * 10.0);
        }
        if (($searchVisits ?? 0) > 0) {
            $score += min(10.0, (($searchVisits ?? 0) / max(1, $pageviews)) * 10.0);
        }

        $score = (int) max(0, min(100, round($score)));

        if ($score >= 80) {
            return ['score' => $score, 'label' => t('Strong'), 'class' => 'success', 'message' => t('Strong traffic quality and engagement signals.')];
        }
        if ($score >= 60) {
            return ['score' => $score, 'label' => t('Good'), 'class' => 'success', 'message' => t('Good performance with room for improvement.')];
        }
        if ($score >= 40) {
            return ['score' => $score, 'label' => t('Watch'), 'class' => 'warning', 'message' => t('Mixed signals. Review engagement and conversion quality.')];
        }

        return ['score' => $score, 'label' => t('Needs work'), 'class' => 'danger', 'message' => t('Weak performance signals for the selected period.')];
    }

    public function durationToSeconds(string $duration): int
    {
        $duration = trim($duration);
        if ($duration === '') {
            return 0;
        }
        if (is_numeric($duration)) {
            return (int) $duration;
        }
        if (preg_match('/^(?:(\d+):)?(\d{1,2}):(\d{2})$/', $duration, $matches)) {
            $hours = isset($matches[1]) && $matches[1] !== '' ? (int) $matches[1] : 0;
            $minutes = (int) $matches[2];
            $seconds = (int) $matches[3];
            return ($hours * 3600) + ($minutes * 60) + $seconds;
        }

        return 0;
    }

    public function evaluateConcretePageStatus(int $pageviews, ?int $campaignVisits, ?int $searchVisits, float $bounceRate, int $conversions): array
    {
        if ($pageviews === 0) {
            return [
                'label' => t('No traffic'),
                'class' => 'danger',
                'message' => t('Published in concreteCMS, but no Matomo pageviews were found in the selected period.'),
            ];
        }

        if ($campaignVisits === 0 && $pageviews >= 5) {
            return [
                'label' => t('No campaign traffic'),
                'class' => 'warning',
                'message' => t('The page has visits, but no campaign visits were detected.'),
            ];
        }

        if ($bounceRate >= 70.0 && $pageviews >= 10) {
            return [
                'label' => t('High bounce rate'),
                'class' => 'warning',
                'message' => t('Visitors arrive, but many leave after viewing only one page.'),
            ];
        }

        if (($searchVisits ?? 0) > 0 && $conversions === 0 && $pageviews >= 10) {
            return [
                'label' => t('SEO opportunity'),
                'class' => 'info',
                'message' => t('Search traffic exists, but no conversions were detected.'),
            ];
        }

        return [
            'label' => t('OK'),
            'class' => 'success',
            'message' => t('No obvious issue detected for the selected period.'),
        ];
    }


    public function buildUnmatchedPageRows(array $pageMetricMap, array $matchedPaths, int $limit = 25): array
    {
        $matched = [];
        foreach ($matchedPaths as $path) {
            $normalized = $this->normalizePathForMatching((string) $path);
            if ($normalized !== '') {
                $matched[$normalized] = true;
            }
        }

        $rows = [];
        foreach ($pageMetricMap as $path => $row) {
            $normalized = $this->normalizePathForMatching((string) $path);
            if ($normalized === '' || isset($matched[$normalized])) {
                continue;
            }
            if ($normalized === '/' || strpos($normalized, '/dashboard') === 0) {
                continue;
            }

            $row['path'] = $normalized;
            $rows[] = $row;
        }

        usort($rows, static function ($a, $b) {
            return ((int) ($b['pageviews'] ?? 0)) <=> ((int) ($a['pageviews'] ?? 0));
        });

        return array_slice($rows, 0, $limit);
    }

    public function buildConcretePageContextSummary(array $rows, array $cmsPageContext = []): array
    {
        $summary = [
            'cms_pages' => count($rows),
            'total_found' => (int) ($cmsPageContext['total_found'] ?? count($rows)),
            'excluded_system' => (int) ($cmsPageContext['excluded_system'] ?? 0),
            'excluded_from_analytics' => (int) ($cmsPageContext['excluded_from_analytics'] ?? 0),
            'available_after_exclusions' => (int) ($cmsPageContext['available_after_exclusions'] ?? count($rows)),
            'with_traffic' => 0,
            'without_traffic' => 0,
            'with_campaign_traffic' => 0,
            'needs_attention' => 0,
            'average_score' => 0,
            'strong_pages' => 0,
            'needs_work_pages' => 0,
            'no_data_pages' => 0,
        ];

        $scoreTotal = 0;
        $scoredRows = 0;

        foreach ($rows as $row) {
            if ((int) ($row['pageviews'] ?? 0) > 0) {
                $summary['with_traffic']++;
            } else {
                $summary['without_traffic']++;
            }

            if (($row['campaign_visits'] ?? 0) > 0) {
                $summary['with_campaign_traffic']++;
            }

            if (in_array((string) ($row['status_class'] ?? ''), ['danger', 'warning'], true)) {
                $summary['needs_attention']++;
            }

            $score = (int) ($row['performance_score'] ?? 0);
            if ((int) ($row['pageviews'] ?? 0) > 0) {
                $scoreTotal += $score;
                $scoredRows++;
            }
            if ((string) ($row['performance_label'] ?? '') === t('Strong')) {
                $summary['strong_pages']++;
            }
            if ((string) ($row['performance_label'] ?? '') === t('Needs work')) {
                $summary['needs_work_pages']++;
            }
            if ((string) ($row['performance_label'] ?? '') === t('No data')) {
                $summary['no_data_pages']++;
            }
        }

        if ($scoredRows > 0) {
            $summary['average_score'] = (int) round($scoreTotal / $scoredRows);
        }

        return $summary;
    }

    public function numberToFloat(string $value): float
    {
        $value = trim(str_replace(',', '.', $value));
        if ($value === '' || !is_numeric($value)) {
            return 0.0;
        }

        return (float) $value;
    }

    public function percentageToFloat(string $value): float
    {
        $value = trim(str_replace(['%', ','], ['', '.'], $value));
        if ($value === '' || !is_numeric($value)) {
            return 0.0;
        }

        return (float) $value;
    }

    public function setCommonViewVariables(array $settings, string $date, int $limit, ?string $apiError = null): void
    {
        $this->set('settings', $settings);
        $this->set('hasRequiredSettings', $this->hasRequiredSettings($settings));
        $this->set('date', $date);
        $this->set('datePreset', $this->getDatePreset());
        $this->set('customFrom', $this->getCustomFrom());
        $this->set('customTo', $this->getCustomTo());
        $this->set('limit', $limit);
        $this->set('apiError', $apiError);
        $this->set('forceRefresh', $this->isForceRefresh());
        $this->set('cacheTtlMinutes', (int) ($settings['cache_ttl_minutes'] ?? 30));
    }
}

<?php
namespace Concrete\Package\MatomoInsights\Controller\SinglePage\Dashboard\Reports\MatomoInsights;

use Concrete\Core\Page\Controller\DashboardPageController;
use Concrete\Core\Page\PageList;
use Concrete\Package\MatomoInsights\Src\MatomoApiClient;
use Concrete\Package\MatomoInsights\Src\ReportControllerTrait;

class Pages extends DashboardPageController
{
    use ReportControllerTrait;

    public function view()
    {
        $settings = $this->getRequestSettings();
        $date = $this->getDateFilter();
        $limit = $this->getLimitFilter();
        $rows = [];
        $entryRows = [];
        $searchRows = [];
        $keywordRows = [];
        $campaignRows = [];
        $concreteRows = [];
        $recentlyPublishedRows = [];
        $unmatchedRows = [];
        $concreteSummary = null;
        $summary = null;
        $secondaryErrors = [];
        $apiError = null;

        if ($this->hasRequiredSettings($settings)) {
            try {
                $client = new MatomoApiClient();
                $rows = $this->normalizePageRows($client->request($settings, 'Actions.getPageUrls', [
                    'period' => 'range',
                    'date' => $date,
                    'filter_limit' => $limit,
                    'flat' => 1,
                ]));
                $entryRows = $this->normalizeEntryPageRows($client->request($settings, 'Actions.getEntryPageUrls', [
                    'period' => 'range',
                    'date' => $date,
                    'filter_limit' => $limit,
                    'flat' => 1,
                ]));
                $searchRows = $this->normalizeRows($client->request($settings, 'Referrers.getSearchEngines', [
                    'period' => 'range',
                    'date' => $date,
                    'filter_limit' => 10,
                ]));
                $keywordRows = $this->normalizeRows($client->request($settings, 'Referrers.getKeywords', [
                    'period' => 'range',
                    'date' => $date,
                    'filter_limit' => 10,
                ]));
                $campaignRows = $this->normalizeRows($client->request($settings, 'Referrers.getCampaigns', [
                    'period' => 'range',
                    'date' => $date,
                    'filter_limit' => $limit,
                ]));
                $summary = $this->buildPageSummary($rows, $entryRows, $searchRows, $campaignRows);

                try {
                    $pageRowsForMatching = $this->normalizePageRows($client->request($settings, 'Actions.getPageUrls', [
                        'period' => 'range',
                        'date' => $date,
                        'filter_limit' => 500,
                        'flat' => 1,
                    ]));
                    $pageMetricMap = $this->buildPageMetricMap($pageRowsForMatching);
                    $cmsPageContext = $this->getConcreteCmsPages($limit);
                    $cmsPages = $cmsPageContext['pages'] ?? [];
                    $concreteRows = $this->buildConcretePageContextRows($cmsPages, $pageMetricMap, $client, $settings, $date);
                    $matchedPaths = array_map(static function ($row) { return (string) ($row['path'] ?? ''); }, $concreteRows);
                    $unmatchedRows = $this->buildUnmatchedPageRows($pageMetricMap, $matchedPaths, $limit);
                    $recentlyPublishedRows = $this->buildRecentlyPublishedRows($concreteRows, 8);
                    $concreteSummary = $this->buildConcretePageContextSummary($concreteRows, $cmsPageContext);
                    $concreteSummary['unmatched_urls'] = count($unmatchedRows);
                } catch (\Throwable $e) {
                    $secondaryErrors[] = t('concreteCMS page context is not available: %s', $e->getMessage());
                }
            } catch (\Throwable $e) {
                $apiError = $e->getMessage();
            }
        }

        $this->setCommonViewVariables($settings, $date, $limit, $apiError);
        $this->set('rows', $rows);
        $this->set('entryRows', $entryRows);
        $this->set('searchRows', $searchRows);
        $this->set('keywordRows', $keywordRows);
        $this->set('campaignRows', $campaignRows);
        $this->set('concreteRows', $concreteRows);
        $this->set('unmatchedRows', $unmatchedRows);
        $this->set('recentlyPublishedRows', $recentlyPublishedRows);
        $this->set('summary', $summary);
        $this->set('concreteSummary', $concreteSummary);
        $this->set('secondaryErrors', $secondaryErrors);
    }

    public function getConcreteCmsPages(int $limit): array
    {
        $list = new PageList();
        if (method_exists($list, 'ignorePermissions')) {
            $list->ignorePermissions();
        }
        if (method_exists($list, 'sortByPublicDateDescending')) {
            $list->sortByPublicDateDescending();
        }
        if (method_exists($list, 'setItemsPerPage')) {
            $list->setItemsPerPage(10000);
        }

        if (method_exists($list, 'getResults')) {
            $pages = $list->getResults();
        } else {
            $pagination = $list->getPagination();
            $pages = is_object($pagination) && method_exists($pagination, 'getCurrentPageResults') ? $pagination->getCurrentPageResults() : [];
        }

        $filtered = [];
        $stats = [
            'total_found' => 0,
            'excluded_system' => 0,
            'excluded_from_analytics' => 0,
        ];

        foreach ($pages as $page) {
            if (!is_object($page)) {
                continue;
            }

            $stats['total_found']++;
            $path = method_exists($page, 'getCollectionPath') ? (string) $page->getCollectionPath() : '';
            if (strpos($path, '/dashboard') === 0) {
                $stats['excluded_system']++;
                continue;
            }

            $excludeFromAnalytics = false;
            if (method_exists($page, 'getAttribute')) {
                $excludeFromAnalytics = (bool) $page->getAttribute('exclude_from_analytics');
            }
            if ($excludeFromAnalytics) {
                $stats['excluded_from_analytics']++;
                continue;
            }

            $filtered[] = $page;
        }

        return [
            'pages' => array_slice($filtered, 0, $limit),
            'total_found' => $stats['total_found'],
            'excluded_system' => $stats['excluded_system'],
            'excluded_from_analytics' => $stats['excluded_from_analytics'],
            'available_after_exclusions' => count($filtered),
        ];
    }

    public function buildRecentlyPublishedRows(array $rows, int $limit = 8): array
    {
        $recent = array_values(array_filter($rows, static function ($row) {
            return trim((string) ($row['public_date'] ?? '')) !== '';
        }));

        usort($recent, static function ($a, $b) {
            return strtotime((string) ($b['public_date'] ?? '')) <=> strtotime((string) ($a['public_date'] ?? ''));
        });

        return array_slice($recent, 0, $limit);
    }

}
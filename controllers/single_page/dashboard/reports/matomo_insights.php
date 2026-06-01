<?php
namespace Concrete\Package\MatomoInsights\Controller\SinglePage\Dashboard\Reports;

use Concrete\Core\Page\Controller\DashboardPageController;
use Concrete\Package\MatomoInsights\Src\MatomoApiClient;
use Concrete\Package\MatomoInsights\Src\ReportControllerTrait;

class MatomoInsights extends DashboardPageController
{
    use ReportControllerTrait;

    public function view()
    {
        $settings = $this->getRequestSettings();
        $date = $this->getDateFilter();
        $previousDate = $this->getPreviousDateFilter($date);
        $limit = $this->getLimitFilter();
        $trend = [];
        $campaignTrend = [];
        $campaignRows = [];
        $previousCampaignRows = [];
        $summary = null;
        $previousSummary = null;
        $comparison = [];
        $insights = [];
        $pageRowsForSnapshot = [];
        $weeklySnapshot = [];
        $apiError = null;

        if ($this->hasRequiredSettings($settings)) {
            try {
                $client = new MatomoApiClient();
                $trend = $this->normalizeTrend($client->request($settings, 'VisitsSummary.get', [
                    'period' => 'day',
                    'date' => $date,
                ]));
                $campaignTrend = $this->normalizeCampaignTrend($client->request($settings, 'Referrers.getCampaigns', [
                    'period' => 'day',
                    'date' => $date,
                    'filter_limit' => -1,
                    'expanded' => 1,
                ]));
                $campaignRows = $this->normalizeRows($client->request($settings, 'Referrers.getCampaigns', [
                    'period' => 'range',
                    'date' => $date,
                    'filter_limit' => 10,
                    'expanded' => 1,
                ]));
                $previousCampaignRows = $this->normalizeRows($client->request($settings, 'Referrers.getCampaigns', [
                    'period' => 'range',
                    'date' => $previousDate,
                    'filter_limit' => -1,
                    'expanded' => 1,
                ]));
                $pageRowsForSnapshot = $this->normalizePageRows($client->request($settings, 'Actions.getPageUrls', [
                    'period' => 'range',
                    'date' => $date,
                    'filter_limit' => 50,
                    'flat' => 1,
                ]));
                $summary = $this->buildSummary($campaignRows);
                $previousSummary = $this->buildSummary($previousCampaignRows);
                $comparison = $this->buildComparison($summary, $previousSummary);
                $insights = $this->buildInsights($campaignRows);
                $weeklySnapshot = $this->buildWeeklySnapshot($summary, $campaignRows, $pageRowsForSnapshot);
            } catch (\Throwable $e) {
                $apiError = $e->getMessage();
            }
        }

        $this->setCommonViewVariables($settings, $date, $limit, $apiError);
        $this->set('previousDate', $previousDate);
        $this->set('trend', $trend);
        $this->set('campaignTrend', $campaignTrend);
        $this->set('campaignRows', $campaignRows);
        $this->set('summary', $summary);
        $this->set('previousSummary', $previousSummary);
        $this->set('comparison', $comparison);
        $this->set('insights', $insights);
        $this->set('weeklySnapshot', $weeklySnapshot);
    }


    public function buildWeeklySnapshot(array $summary, array $campaignRows, array $pageRows): array
    {
        $topCampaign = '';
        $topCampaignVisits = 0;
        $campaignsWithoutConversions = 0;

        foreach ($campaignRows as $row) {
            $visits = (int) ($row['visits'] ?? 0);
            if ($visits > $topCampaignVisits) {
                $topCampaignVisits = $visits;
                $topCampaign = (string) ($row['label'] ?? '');
            }
            if ($visits >= 10 && (int) ($row['conversions'] ?? 0) === 0) {
                $campaignsWithoutConversions++;
            }
        }

        $topPage = '';
        $topPageviews = 0;
        $pagesNeedingAttention = 0;
        foreach ($pageRows as $row) {
            $pageviews = (int) ($row['pageviews'] ?? 0);
            if ($pageviews > $topPageviews) {
                $topPageviews = $pageviews;
                $topPage = (string) ($row['label'] ?? '');
            }
            $bounceRate = (float) ($row['bounce_rate_value'] ?? 0);
            $conversions = (int) ($row['conversions'] ?? 0);
            if ($pageviews >= 10 && ($bounceRate >= 70.0 || $conversions === 0)) {
                $pagesNeedingAttention++;
            }
        }

        return [
            [
                'label' => t('Campaign visits'),
                'value' => number_format((int) ($summary['visits'] ?? 0)),
                'meta' => t('Tracked campaign traffic in this period'),
            ],
            [
                'label' => t('Strongest campaign'),
                'value' => $topCampaign !== '' ? $topCampaign : t('No data'),
                'meta' => $topCampaignVisits > 0 ? t('%s visits', number_format($topCampaignVisits)) : t('No campaign traffic yet'),
            ],
            [
                'label' => t('Strongest page'),
                'value' => $topPage !== '' ? $topPage : t('No data'),
                'meta' => $topPageviews > 0 ? t('%s pageviews', number_format($topPageviews)) : t('No page traffic yet'),
            ],
            [
                'label' => t('Needs attention'),
                'value' => number_format($pagesNeedingAttention),
                'meta' => t('Pages with high bounce or no conversions'),
            ],
            [
                'label' => t('Campaigns without conversions'),
                'value' => number_format($campaignsWithoutConversions),
                'meta' => t('Campaigns with at least 10 visits and 0 conversions'),
            ],
        ];
    }
}

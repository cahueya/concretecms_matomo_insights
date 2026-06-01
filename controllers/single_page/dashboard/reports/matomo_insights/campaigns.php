<?php
namespace Concrete\Package\MatomoInsights\Controller\SinglePage\Dashboard\Reports\MatomoInsights;

use Concrete\Core\Page\Controller\DashboardPageController;
use Concrete\Package\MatomoInsights\Src\MatomoApiClient;
use Concrete\Package\MatomoInsights\Src\ReportControllerTrait;

class Campaigns extends DashboardPageController
{
    use ReportControllerTrait;

    public function view()
    {
        $settings = $this->getRequestSettings();
        $date = $this->getDateFilter();
        $limit = $this->getLimitFilter();
        $campaignRows = [];
        $sourceRows = [];
        $contentRows = [];
        $campaignSummary = null;
        $sourceSummary = null;
        $contentSummary = null;
        $secondaryErrors = [];
        $apiError = null;

        if ($this->hasRequiredSettings($settings)) {
            try {
                $client = new MatomoApiClient();
                $campaignRows = $this->normalizeRows($client->request($settings, 'Referrers.getCampaigns', [
                    'period' => 'range',
                    'date' => $date,
                    'filter_limit' => $limit,
                    'expanded' => 1,
                ]));
                $campaignSummary = $this->buildSummary($campaignRows);

                try {
                    $sourceRows = $this->normalizeRows($client->request($settings, 'MarketingCampaignsReporting.getSource', [
                        'period' => 'range',
                        'date' => $date,
                        'filter_limit' => $limit,
                    ]));
                    $sourceSummary = $this->buildSummary($sourceRows);
                } catch (\Throwable $e) {
                    $secondaryErrors[] = t('Campaign source report is not available: %s', $e->getMessage());
                }

                try {
                    $contentRows = $this->normalizeRows($client->request($settings, 'MarketingCampaignsReporting.getContent', [
                        'period' => 'range',
                        'date' => $date,
                        'filter_limit' => $limit,
                    ]));
                    $contentSummary = $this->buildSummary($contentRows);
                } catch (\Throwable $e) {
                    $secondaryErrors[] = t('Campaign content report is not available: %s', $e->getMessage());
                }
            } catch (\Throwable $e) {
                $apiError = $e->getMessage();
            }
        }

        $this->setCommonViewVariables($settings, $date, $limit, $apiError);
        $this->set('campaignRows', $campaignRows);
        $this->set('sourceRows', $sourceRows);
        $this->set('contentRows', $contentRows);
        $this->set('campaignSummary', $campaignSummary);
        $this->set('sourceSummary', $sourceSummary);
        $this->set('contentSummary', $contentSummary);
        $this->set('secondaryErrors', $secondaryErrors);
    }
}

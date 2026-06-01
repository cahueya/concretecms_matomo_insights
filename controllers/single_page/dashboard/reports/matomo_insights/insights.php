<?php
namespace Concrete\Package\MatomoInsights\Controller\SinglePage\Dashboard\Reports\MatomoInsights;

use Concrete\Core\Page\Controller\DashboardPageController;
use Concrete\Package\MatomoInsights\Src\MatomoApiClient;
use Concrete\Package\MatomoInsights\Src\ReportControllerTrait;

class Insights extends DashboardPageController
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
        $alerts = [];
        $alertSummary = ['danger' => 0, 'warning' => 0, 'success' => 0, 'info' => 0, 'total' => 0];
        $apiError = null;
        $secondaryErrors = [];

        if ($this->hasRequiredSettings($settings)) {
            try {
                $client = new MatomoApiClient();

                $campaignRows = $this->normalizeRows($client->request($settings, 'Referrers.getCampaigns', [
                    'period' => 'range',
                    'date' => $date,
                    'filter_limit' => $limit,
                    'expanded' => 1,
                ]));

                try {
                    $sourceRows = $this->normalizeRows($client->request($settings, 'MarketingCampaignsReporting.getSource', [
                        'period' => 'range',
                        'date' => $date,
                        'filter_limit' => $limit,
                    ]));
                } catch (\Throwable $e) {
                    $secondaryErrors[] = t('Source insights are unavailable. The Marketing Campaigns Reporting plugin may be missing.');
                }

                try {
                    $contentRows = $this->normalizeRows($client->request($settings, 'MarketingCampaignsReporting.getContent', [
                        'period' => 'range',
                        'date' => $date,
                        'filter_limit' => $limit,
                    ]));
                } catch (\Throwable $e) {
                    $secondaryErrors[] = t('Content insights are unavailable. The Marketing Campaigns Reporting plugin may be missing.');
                }

                $alerts = $this->buildAlertInsights($campaignRows, $sourceRows, $contentRows);
                $alertSummary = $this->summarizeAlerts($alerts);
            } catch (\Throwable $e) {
                $apiError = $e->getMessage();
            }
        }

        $this->setCommonViewVariables($settings, $date, $limit, $apiError);
        $this->set('campaignRows', $campaignRows);
        $this->set('sourceRows', $sourceRows);
        $this->set('contentRows', $contentRows);
        $this->set('alerts', $alerts);
        $this->set('alertSummary', $alertSummary);
        $this->set('secondaryErrors', $secondaryErrors);
    }
}

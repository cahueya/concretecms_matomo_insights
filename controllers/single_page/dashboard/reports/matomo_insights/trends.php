<?php
namespace Concrete\Package\MatomoInsights\Controller\SinglePage\Dashboard\Reports\MatomoInsights;

use Concrete\Core\Page\Controller\DashboardPageController;
use Concrete\Package\MatomoInsights\Src\MatomoApiClient;
use Concrete\Package\MatomoInsights\Src\ReportControllerTrait;

class Trends extends DashboardPageController
{
    use ReportControllerTrait;

    public function view()
    {
        $settings = $this->getRequestSettings();
        $date = $this->getDateFilter();
        $previousDate = $this->getPreviousDateFilter($date);
        $limit = $this->getLimitFilter();
        $apiError = null;
        $optionalErrors = [];

        $campaignChanges = [];
        $sourceChanges = [];
        $contentChanges = [];
        $pageChanges = [];

        if ($this->hasRequiredSettings($settings)) {
            try {
                $client = new MatomoApiClient();

                $campaignCurrent = $this->normalizeRows($client->request($settings, 'Referrers.getCampaigns', [
                    'period' => 'range',
                    'date' => $date,
                    'filter_limit' => $limit,
                    'expanded' => 1,
                ]));
                $campaignPrevious = $this->normalizeRows($client->request($settings, 'Referrers.getCampaigns', [
                    'period' => 'range',
                    'date' => $previousDate,
                    'filter_limit' => $limit,
                    'expanded' => 1,
                ]));
                $campaignChanges = $this->buildChangeRows($campaignCurrent, $campaignPrevious, 'visits');

                try {
                    $sourceCurrent = $this->normalizeRows($client->request($settings, 'MarketingCampaignsReporting.getSource', [
                        'period' => 'range',
                        'date' => $date,
                        'filter_limit' => $limit,
                    ]));
                    $sourcePrevious = $this->normalizeRows($client->request($settings, 'MarketingCampaignsReporting.getSource', [
                        'period' => 'range',
                        'date' => $previousDate,
                        'filter_limit' => $limit,
                    ]));
                    $sourceChanges = $this->buildChangeRows($sourceCurrent, $sourcePrevious, 'visits');
                } catch (\Throwable $e) {
                    $optionalErrors[] = t('Source changes are unavailable: %s', $e->getMessage());
                }

                try {
                    $contentCurrent = $this->normalizeRows($client->request($settings, 'MarketingCampaignsReporting.getContent', [
                        'period' => 'range',
                        'date' => $date,
                        'filter_limit' => $limit,
                    ]));
                    $contentPrevious = $this->normalizeRows($client->request($settings, 'MarketingCampaignsReporting.getContent', [
                        'period' => 'range',
                        'date' => $previousDate,
                        'filter_limit' => $limit,
                    ]));
                    $contentChanges = $this->buildChangeRows($contentCurrent, $contentPrevious, 'visits');
                } catch (\Throwable $e) {
                    $optionalErrors[] = t('Content variant changes are unavailable: %s', $e->getMessage());
                }

                $pageCurrent = $this->normalizePageRows($client->request($settings, 'Actions.getPageUrls', [
                    'period' => 'range',
                    'date' => $date,
                    'filter_limit' => $limit,
                    'flat' => 1,
                ]));
                $pagePrevious = $this->normalizePageRows($client->request($settings, 'Actions.getPageUrls', [
                    'period' => 'range',
                    'date' => $previousDate,
                    'filter_limit' => $limit,
                    'flat' => 1,
                ]));
                $pageChanges = $this->buildChangeRows($pageCurrent, $pagePrevious, 'pageviews');
            } catch (\Throwable $e) {
                $apiError = $e->getMessage();
            }
        }

        $this->setCommonViewVariables($settings, $date, $limit, $apiError);
        $this->set('previousDate', $previousDate);
        $this->set('optionalErrors', $optionalErrors);
        $this->set('campaignChanges', $campaignChanges);
        $this->set('sourceChanges', $sourceChanges);
        $this->set('contentChanges', $contentChanges);
        $this->set('pageChanges', $pageChanges);
        $this->set('campaignGainers', $this->topGainers($campaignChanges, 10));
        $this->set('campaignLosers', $this->topLosers($campaignChanges, 10));
        $this->set('sourceGainers', $this->topGainers($sourceChanges, 10));
        $this->set('sourceLosers', $this->topLosers($sourceChanges, 10));
        $this->set('contentGainers', $this->topGainers($contentChanges, 10));
        $this->set('contentLosers', $this->topLosers($contentChanges, 10));
        $this->set('pageGainers', $this->topGainers($pageChanges, 10));
        $this->set('pageLosers', $this->topLosers($pageChanges, 10));
    }
}

<?php
namespace Concrete\Package\MatomoInsights\Controller\SinglePage\Dashboard\System\Seo;

use Concrete\Core\Page\Controller\DashboardPageController;
use Concrete\Core\Support\Facade\Application;
use Concrete\Package\MatomoInsights\Src\MatomoApiClient;

class MatomoInsightsSettings extends DashboardPageController
{
    public function view()
    {
        $saved = false;
        $testResult = null;
        $testError = null;
        $settings = $this->getSettings();

        if ($this->request->isMethod('POST')) {
            $app = Application::getFacadeApplication();
            $token = $app->make('token');

            if (!$token->validate('matomo_insights_settings')) {
                $this->error->add($token->getErrorMessage());
            } else {
                $action = (string) $this->request->request->get('action');

                if ($action === 'save') {
                    $settings = $this->getPostedSettings($settings);
                    $this->saveSettings($settings);
                    $saved = true;
                }

                if ($action === 'test') {
                    try {
                        $testResult = $this->testConnection($settings);
                    } catch (\Throwable $e) {
                        $testError = $e->getMessage();
                    }
                }
            }
        }

        $this->set('settings', $settings);
        $this->set('saved', $saved);
        $this->set('testResult', $testResult);
        $this->set('testError', $testError);
        $this->set('tokenConfigured', trim((string) ($settings['token_auth'] ?? '')) !== '');
        $this->set('token', Application::getFacadeApplication()->make('token'));
    }

    public function getPostedSettings(array $existingSettings = []): array
    {
        $postedToken = trim((string) $this->request->request->get('token_auth', ''));
        $settings = [
            'base_url' => trim((string) $this->request->request->get('base_url', '')),
            'site_id' => trim((string) $this->request->request->get('site_id', '')),
            'token_auth' => $postedToken !== '' ? $postedToken : (string) ($existingSettings['token_auth'] ?? ''),
            'default_date' => (string) $this->request->request->get('default_date', 'last30'),
            'cache_ttl_minutes' => (int) $this->request->request->get('cache_ttl_minutes', 30),
        ];

        if (!in_array($settings['default_date'], ['last7', 'last30', 'last90'], true)) {
            $settings['default_date'] = 'last30';
        }
        if ($settings['cache_ttl_minutes'] < 0) {
            $settings['cache_ttl_minutes'] = 0;
        }
        if ($settings['cache_ttl_minutes'] > 1440) {
            $settings['cache_ttl_minutes'] = 1440;
        }

        return $settings;
    }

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

    public function saveSettings(array $settings): void
    {
        $pkg = \Package::getByHandle('matomo_insights');
        $pkg->getConfig()->save('settings.matomo_base_url', $settings['base_url']);
        $pkg->getConfig()->save('settings.matomo_site_id', $settings['site_id']);
        $pkg->getConfig()->save('settings.matomo_token_auth', $settings['token_auth']);
        $pkg->getConfig()->save('settings.matomo_default_date', $settings['default_date']);
        $pkg->getConfig()->save('settings.cache_ttl_minutes', (int) $settings['cache_ttl_minutes']);
    }

    public function testConnection(array $settings): array
    {
        $client = new MatomoApiClient();
        $testSettings = $settings;
        $testSettings['_force_refresh'] = true;
        $testSettings['cache_ttl_minutes'] = 0;

        $checks = [];
        $checks[] = [
            'label' => t('Configuration'),
            'status' => $this->hasMinimumSettings($testSettings) ? 'success' : 'danger',
            'message' => $this->hasMinimumSettings($testSettings)
                ? t('Matomo URL, Site ID and API token are configured.')
                : t('Matomo URL, Site ID and API token are required.'),
        ];

        if (!$this->hasMinimumSettings($testSettings)) {
            return $checks;
        }

        try {
            $client->request($testSettings, 'VisitsSummary.get', [
                'period' => 'range',
                'date' => $testSettings['default_date'],
            ]);
            $checks[] = [
                'label' => t('Basic API access'),
                'status' => 'success',
                'message' => t('VisitsSummary report loaded successfully.'),
            ];
        } catch (\Throwable $e) {
            $checks[] = [
                'label' => t('Basic API access'),
                'status' => 'danger',
                'message' => $e->getMessage(),
            ];
            return $checks;
        }

        try {
            $campaigns = $client->request($testSettings, 'Referrers.getCampaigns', [
                'period' => 'range',
                'date' => $testSettings['default_date'],
                'filter_limit' => 1,
            ]);
            $checks[] = [
                'label' => t('Campaign report'),
                'status' => 'success',
                'message' => is_array($campaigns)
                    ? t('Campaign report is available.')
                    : t('Campaign report returned an unexpected response.'),
            ];
        } catch (\Throwable $e) {
            $checks[] = [
                'label' => t('Campaign report'),
                'status' => 'warning',
                'message' => $e->getMessage(),
            ];
        }

        try {
            $goals = $client->request($testSettings, 'Goals.getGoals', []);
            $checks[] = [
                'label' => t('Goals'),
                'status' => 'success',
                'message' => count($goals) > 0
                    ? t('%s goal(s) found.', count($goals))
                    : t('Goals API works, but no goals are configured for this site.'),
            ];
        } catch (\Throwable $e) {
            $checks[] = [
                'label' => t('Goals'),
                'status' => 'warning',
                'message' => $e->getMessage(),
            ];
        }

        return $checks;
    }

    public function hasMinimumSettings(array $settings): bool
    {
        return trim((string) ($settings['base_url'] ?? '')) !== ''
            && trim((string) ($settings['site_id'] ?? '')) !== ''
            && trim((string) ($settings['token_auth'] ?? '')) !== '';
    }
}

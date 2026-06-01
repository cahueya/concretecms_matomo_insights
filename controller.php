<?php
namespace Concrete\Package\MatomoInsights;

use Concrete\Core\Package\Package;
use Concrete\Core\Page\Single as SinglePage;
use Concrete\Core\Page\Page;

class Controller extends Package
{
    protected $pkgHandle = 'matomo_insights';
    protected $appVersionRequired = '9.0.0';
    protected $pkgVersion = '3.2.0';
    protected $pkgAutoloaderRegistries = [
        'controllers' => '\\Concrete\\Package\\MatomoInsights\\Controller',
        'src' => '\\Concrete\\Package\\MatomoInsights\\Src',
    ];

    public function getPackageName()
    {
        return t('Matomo Insights');
    }

    public function getPackageDescription()
    {
        return t('Pulls selected Matomo reports into the concreteCMS dashboard.');
    }

    public function install()
    {
        $pkg = parent::install();
        $this->ensureDashboardPages($pkg);
        $this->ensurePageAttributes($pkg);

        return $pkg;
    }

    public function upgrade()
    {
        parent::upgrade();
        $pkg = $this->getPackageEntity();
        if (!is_object($pkg)) {
            return;
        }

        $this->ensureDashboardPages($pkg);
        $this->ensurePageAttributes($pkg);
    }

    public function ensureDashboardPages($pkg): void
    {
        $pages = [
            '/dashboard/system/seo/matomo_insights_settings' => t('Matomo Insights'),
            '/dashboard/reports/matomo_insights' => t('Matomo Insights'),
            '/dashboard/reports/matomo_insights/trends' => t('Trends & Changes'),
            '/dashboard/reports/matomo_insights/campaigns' => t('Campaigns'),
            '/dashboard/reports/matomo_insights/pages' => t('Pages & SEO'),
            '/dashboard/reports/matomo_insights/insights' => t('Insights & Alerts'),
        ];

        foreach ($pages as $path => $name) {
            $existing = Page::getByPath($path);
            if (!$existing || $existing->isError()) {
                $sp = SinglePage::add($path, $pkg);
                if (is_object($sp)) {
                    $sp->update(['cName' => $name]);
                }
            } else {
                $existing->update(['cName' => $name]);
            }
        }


        $obsoletePages = [
            '/dashboard/reports/matomo_insights/sources',
            '/dashboard/reports/matomo_insights/content',
            '/dashboard/reports/matomo_insights/concrete_pages',
            '/dashboard/reports/matomo_insights/goals',
        ];

        foreach ($obsoletePages as $path) {
            $page = Page::getByPath($path);
            if (is_object($page) && !$page->isError() && method_exists($page, 'delete')) {
                $page->delete();
            }
        }
    }

    public function ensurePageAttributes($pkg): void
    {
        $service = $this->app->make('Concrete\Core\Attribute\Category\CategoryService');
        $categoryEntity = $service->getByHandle('collection');
        if (!is_object($categoryEntity) || !method_exists($categoryEntity, 'getController')) {
            return;
        }

        $category = $categoryEntity->getController();
        if (!is_object($category) || !method_exists($category, 'getByHandle')) {
            return;
        }

        $key = $category->getByHandle('exclude_from_analytics');
        if (is_object($key)) {
            return;
        }

        $key = new \Concrete\Core\Entity\Attribute\Key\PageKey();
        $key->setAttributeKeyHandle('exclude_from_analytics');
        $key->setAttributeKeyName(t('Exclude from analytics'));
        if (method_exists($key, 'setIsAttributeKeySearchable')) {
            $key->setIsAttributeKeySearchable(false);
        }
        if (method_exists($key, 'setIsAttributeKeyContentIndexed')) {
            $key->setIsAttributeKeyContentIndexed(false);
        }

        $category->add('boolean', $key, null, $pkg);
    }

}
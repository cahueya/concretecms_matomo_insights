# Matomo Insights v3.2.0

## Changed

- Renamed the package handle to `matomo_insights`.
- Dashboard report path is now `/dashboard/reports/matomo_insights`.
- Settings path is now `/dashboard/system/seo/matomo_insights_settings`.
- Updated namespaces, asset paths, documentation, and package folder name to match the new package name.

## Included feature set

- Overview dashboard with trend chart and Weekly Snapshot.
- Trends & Changes report.
- Campaigns page with Campaigns, Sources, and Variants tabs.
- Pages & SEO page with concreteCMS page context, performance scores, recently published pages, unmatched URLs, and SEO snapshot.
- Insights & Alerts page.
- Local Chart.js integration.
- Matomo API requests via POST.
- `Exclude from analytics` page attribute.

## Upgrade notes

This release changes the package handle. For previous local test installations using `matomo_campaign_insights`, perform a clean install:

1. Uninstall the old test package.
2. Remove the old `packages/matomo_campaign_insights` folder.
3. Copy the new `matomo_insights` folder into `packages/`.
4. Install `Matomo Insights` from the concreteCMS dashboard.

No migration from the old package handle is provided.

# Changelog

## 3.2.0

- Renamed the package handle from `matomo_campaign_insights` to `matomo_insights`.
- Renamed dashboard paths from `/dashboard/reports/matomo_campaign_insights` to `/dashboard/reports/matomo_insights`.
- Renamed the settings path from `/dashboard/system/seo/matomo_campaign_insights_settings` to `/dashboard/system/seo/matomo_insights_settings`.
- Updated package namespace, autoloader registry, asset paths, and documentation accordingly.
- This is intended as the clean public release package name. For earlier test installations using the old handle, uninstall the old package and install this one fresh.

## 3.1.0

- Added Weekly Snapshot to the overview page.
- Added Recently Published Pages to Pages & SEO.
- No configuration migration required.

## 3.0.0 - Release readiness

### Changed

- Prepared the package for a public release candidate.
- Reworked README structure.
- Added dedicated release notes, installation notes, security notes, and release checklist files.
- Documented bundled Chart.js usage and license location.
- Documented the `Exclude from analytics` page attribute.
- Documented page-path based matching for Pages & SEO.

### Notes

- No feature migration required.
- No database migration required.
- Existing package config keys remain unchanged.

## 2.5.2

- Changed the Pages & SEO accordion so the header stays clean and the page path in the detail area links directly to the corresponding concreteCMS page.

## 2.5.1

- Replaced the wide Pages & SEO performance table with a Bootstrap accordion.
- Accordion headers show only the page title, score, performance badge, and status.
- Detailed metrics such as path, pageviews, campaign visits, search visits, bounce rate, exit rate, and conversions are shown inside the accordion body.

## 2.5.0

- Added a page performance score to Pages & SEO.
- Added score-related summary cards.
- Added performance/status badges.

## 2.4.0

- Consolidated Page Performance and concreteCMS Pages into one Pages view.
- Added Unmatched URLs tab.
- Kept SEO Snapshot as a tab on Pages & SEO.

## 2.3.0

- Consolidated the dashboard navigation.
- Campaigns now contains Campaigns, Sources, and Variants tabs.
- Pages & SEO now contains grouped tabs.
- Obsolete dashboard single pages are removed on package upgrade.

## 2.2.1

- Fixed package upgrades creating the page attribute with the wrong package object type.

## 2.2.0

- Added the `exclude_from_analytics` boolean page attribute.
- Pages marked as excluded from analytics are skipped in the concreteCMS page-context view.

## Previous highlights

- 1.1.0: Added Trends / Changes report.
- 1.0.0: Stabilization release and local Chart.js.
- 0.9.1: Custom date inputs are disabled unless Custom range is selected.
- 0.9.0: Added custom date ranges with previous-period comparison.
- 0.8.0: Added server-side report caching and manual refresh.
- 0.7.0: Added Insights / Alerts page.
- 0.6.0: Expanded Goals / Conversions.
- 0.5.0: Expanded Pages into Pages / SEO.
- 0.4.0: Added Sources and Content Variants reports.
- 0.3.0: Added previous-period comparison and quick insights.

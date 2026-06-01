# Matomo Insights for concreteCMS 9

Matomo Insights is a concreteCMS dashboard package that pulls selected Matomo analytics reports into concreteCMS.

The package is designed as a compact editorial and marketing overview. It does not try to replace Matomo. Instead, it shows the most useful campaign, SEO, page-performance, trend, and alert information directly inside the concreteCMS dashboard.

This package is independent from campaign-link-generator packages. It does not create tracking URLs and it does not add frontend toolbar buttons.

## Requirements

- concreteCMS 9.x
- PHP version supported by your concreteCMS installation
- A reachable Matomo instance
- A Matomo `token_auth` with access to the configured site
- JavaScript enabled in the concreteCMS dashboard

## Main features

- Matomo API settings page.
- Server-side Matomo API calls via POST.
- API token is stored server-side and is never exposed to the browser.
- Saved API token is not rendered back into the settings form.
- Connection test with diagnostics for configuration, basic API access, campaigns, and goals.
- Server-side report caching with manual refresh.
- Custom date ranges on report pages.
- Previous-period comparison.
- Local Chart.js visualisations; no external chart CDN is used.
- Compact dashboard navigation:
  - Matomo Insights
  - Trends & Changes
  - Campaigns
  - Pages & SEO
  - Insights & Alerts
- Campaigns page with Bootstrap tabs for campaigns, sources, and variants.
- Pages & SEO page with Bootstrap tabs for pages, unmatched URLs, and SEO snapshot.
- Consolidated Pages view that starts from published concreteCMS pages and enriches them with Matomo URL metrics.
- Pages accordion with performance score, performance badge, status badge, and detailed Matomo metrics.
- Unmatched URLs view for Matomo URLs that could not be matched to a concreteCMS page.
- `Exclude from analytics` boolean page attribute for intentionally internal or irrelevant pages.
- Rule-based insights for high bounce rates, weak engagement, traffic without conversions, and strong performers.

## Installation

Copy the folder `matomo_insights` into your concreteCMS `packages/` directory and install it from:

`Dashboard > Extend Concrete > Add Functionality`

After installation, configure the package at:

`Dashboard > System & Settings > SEO & Statistics > Matomo Insights`

## Configuration

Configure:

- Matomo URL
- Matomo Site ID
- API `token_auth`
- Default reporting period
- Report cache duration

Use `Save` to persist settings. Use `Test Connection` to verify the saved settings.

When a token is already saved, the token field is shown empty. Leave it empty to keep the existing token, or enter a new token to replace it.

## Reports

Go to:

`Dashboard > Reports > Matomo Insights`

The sidebar contains the main report sections. Secondary dimensions are grouped inside related pages with Bootstrap tabs so the dashboard navigation stays compact.

## Page matching

The Pages & SEO report compares concreteCMS pages with Matomo URL reports. Matching is based on normalized page paths, not page titles.

This works best when the concreteCMS instance and the Matomo site refer to the same public URL structure. Local development instances can still be useful for UI testing, but page matching may be incomplete if local paths differ from production paths.

## Excluding pages from analytics reports

The package installs a boolean page attribute:

- Handle: `exclude_from_analytics`
- Label: `Exclude from analytics`

Set this attribute on pages that should not appear in the concreteCMS page-context analytics view, for example internal pages, utility pages, or intentionally hidden pages.

## Bundled JavaScript

This package bundles Chart.js locally in:

`js/chart.umd.min.js`

The Chart.js license is included in:

`licenses/CHARTJS_LICENSE.md`

No external chart CDN is used.

## Stored settings

Settings are stored in package config keys:

- `settings.matomo_base_url`
- `settings.matomo_site_id`
- `settings.matomo_token_auth`
- `settings.matomo_default_date`
- `settings.cache_ttl_minutes`

## Security notes

The Matomo `token_auth` is sensitive and should be treated like a password. It is stored server-side in concreteCMS package configuration and is used only for server-side POST requests to Matomo.

Restrict access to the Matomo Insights settings and report pages using concreteCMS dashboard permissions.

## Release status

Version `3.2.0` is the clean public release package using the package handle `matomo_insights`.

## Project license

This package is released under the MIT License. See `LICENSE`.

Chart.js remains under its own bundled MIT license in `licenses/CHARTJS_LICENSE.md`.


## Package handle

The package folder and handle are:

`matomo_insights`

Earlier local test builds used `matomo_campaign_insights`. Those builds should be uninstalled before installing this clean package.

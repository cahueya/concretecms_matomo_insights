# Security

## Matomo API token

The Matomo `token_auth` should be treated like a password.

This package stores the token server-side in concreteCMS package configuration and uses it only for server-side POST requests to Matomo.

The saved token is not rendered back into the settings form.

## Dashboard permissions

Restrict access to the settings and report pages using concreteCMS dashboard permissions.

Users who can access the report pages may see analytics data. Users who can access the settings page can configure or replace the Matomo API token.

## Reporting issues

Before sharing logs or screenshots, remove sensitive values such as:

- Matomo API tokens
- private URLs
- visitor data
- internal page paths, if sensitive

# Release checklist

- [ ] Confirm package version in `controller.php`.
- [ ] Run PHP lint on all PHP files.
- [ ] Run `unzip -t` on the release ZIP.
- [ ] Install on a clean concreteCMS 9 instance.
- [ ] Upgrade from the previous release.
- [ ] Configure Matomo URL, Site ID, token, and cache settings.
- [ ] Run `Test Connection`.
- [ ] Verify all report pages.
- [ ] Verify Chart.js is loaded locally.
- [ ] Verify no external chart CDN is referenced.
- [ ] Verify `Exclude from analytics` page attribute exists.
- [ ] Verify Pages & SEO path matching with production-like URLs.
- [ ] Verify `LICENSE` is included and references the MIT License.
- [ ] Create GitHub release notes.

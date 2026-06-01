<?php defined('C5_EXECUTE') or die('Access Denied.'); ?>

<?php if ($saved) { ?>
    <div class="alert alert-success"><?= t('Settings saved.') ?></div>
<?php } ?>

<?php if (is_array($testResult)) { ?>
    <div class="card mb-4">
        <div class="card-header"><strong><?= t('Connection test') ?></strong></div>
        <div class="list-group list-group-flush">
            <?php foreach ($testResult as $check) { ?>
                <?php
                $status = (string) ($check['status'] ?? 'info');
                $badgeClass = $status === 'success' ? 'bg-success' : ($status === 'warning' ? 'bg-warning text-dark' : ($status === 'danger' ? 'bg-danger' : 'bg-secondary'));
                ?>
                <div class="list-group-item d-flex align-items-start justify-content-between gap-3">
                    <div>
                        <div class="fw-semibold"><?= h((string) ($check['label'] ?? '')) ?></div>
                        <div class="text-muted small"><?= h((string) ($check['message'] ?? '')) ?></div>
                    </div>
                    <span class="badge <?= $badgeClass ?>"><?= h(ucfirst($status)) ?></span>
                </div>
            <?php } ?>
        </div>
    </div>
<?php } ?>

<?php if ($testError) { ?>
    <div class="alert alert-danger"><?= h($testError) ?></div>
<?php } ?>

<form method="post" action="<?= h($view->url('/dashboard/system/seo/matomo_insights_settings')) ?>">
    <?php $token->output('matomo_insights_settings'); ?>

    <fieldset>
        <legend><?= t('Matomo API Settings') ?></legend>

        <div class="form-group mb-3">
            <label class="form-label" for="mci-base-url"><?= t('Matomo URL') ?></label>
            <input class="form-control" id="mci-base-url" name="base_url" type="url" placeholder="https://matomo.example.com" value="<?= h($settings['base_url']) ?>">
        </div>

        <div class="form-group mb-3">
            <label class="form-label" for="mci-site-id"><?= t('Site ID') ?></label>
            <input class="form-control" id="mci-site-id" name="site_id" type="text" value="<?= h($settings['site_id']) ?>">
        </div>

        <div class="form-group mb-3">
            <label class="form-label" for="mci-token-auth"><?= t('API token_auth') ?></label>
            <input class="form-control" id="mci-token-auth" name="token_auth" type="password" autocomplete="new-password" value="" placeholder="<?= $tokenConfigured ? h(t('Token is saved. Leave empty to keep it.')) : '' ?>">
            <div class="form-text">
                <?php if ($tokenConfigured) { ?>
                    <?= t('A token is saved. Leave this field empty to keep the existing token, or enter a new token to replace it.') ?>
                <?php } else { ?>
                    <?= t('The token is used server-side only and is not sent to the browser.') ?>
                <?php } ?>
            </div>
        </div>

        <div class="form-group mb-3">
            <label class="form-label" for="mci-default-date"><?= t('Default reporting period') ?></label>
            <select class="form-select" id="mci-default-date" name="default_date">
                <option value="last7" <?= $settings['default_date'] === 'last7' ? 'selected' : '' ?>><?= t('Last 7 days') ?></option>
                <option value="last30" <?= $settings['default_date'] === 'last30' ? 'selected' : '' ?>><?= t('Last 30 days') ?></option>
                <option value="last90" <?= $settings['default_date'] === 'last90' ? 'selected' : '' ?>><?= t('Last 90 days') ?></option>
            </select>
        </div>
        <div class="form-group mb-3">
            <label class="form-label" for="mci-cache-ttl"><?= t('Report cache duration') ?></label>
            <div class="input-group">
                <input class="form-control" id="mci-cache-ttl" name="cache_ttl_minutes" type="number" min="0" max="1440" step="1" value="<?= h((string) $settings['cache_ttl_minutes']) ?>">
                <span class="input-group-text"><?= t('minutes') ?></span>
            </div>
            <div class="form-text"><?= t('Use 0 to disable caching. Cached reports make the dashboard faster and reduce API load on Matomo.') ?></div>
        </div>

    </fieldset>

    <div class="ccm-dashboard-form-actions-wrapper">
        <div class="ccm-dashboard-form-actions">
            <button class="btn btn-secondary" type="submit" name="action" value="test"><?= t('Test Connection') ?></button>
            <button class="btn btn-primary pull-right float-end" type="submit" name="action" value="save"><?= t('Save') ?></button>
        </div>
    </div>
</form>

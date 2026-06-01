<?php
namespace Concrete\Package\MatomoInsights\Src;

class MatomoApiClient
{
    public function request(array $settings, string $method, array $params = []): array
    {
        $baseUrl = rtrim((string) ($settings['base_url'] ?? ''), '/');
        $siteId = trim((string) ($settings['site_id'] ?? ''));
        $token = trim((string) ($settings['token_auth'] ?? ''));

        if ($baseUrl === '' || $siteId === '' || $token === '') {
            throw new \RuntimeException(t('Matomo URL, Site ID and API token are required.'));
        }

        if (!preg_match('#^https?://#i', $baseUrl)) {
            $baseUrl = 'https://' . $baseUrl;
        }

        $query = array_merge([
            'module' => 'API',
            'method' => $method,
            'idSite' => $siteId,
            'format' => 'JSON',
            'token_auth' => $token,
        ], $params);

        $url = $baseUrl . '/index.php';
        $cacheTtl = (int) ($settings['cache_ttl_minutes'] ?? 30);
        $forceRefresh = !empty($settings['_force_refresh']);
        $cacheKey = $this->buildCacheKey($baseUrl, $siteId, $method, $params);

        if (!$forceRefresh && $cacheTtl > 0) {
            $cachedBody = $this->getCachedBody($cacheKey, $cacheTtl);
            if ($cachedBody !== null) {
                $body = $cachedBody;
            } else {
                $body = $this->httpPost($url, $query);
                $this->setCachedBody($cacheKey, $body);
            }
        } else {
            $body = $this->httpPost($url, $query);
            if ($cacheTtl > 0) {
                $this->setCachedBody($cacheKey, $body);
            }
        }
        $data = json_decode($body, true);

        if (!is_array($data)) {
            throw new \RuntimeException(t('Matomo returned an invalid JSON response.'));
        }

        if (($data['result'] ?? '') === 'error') {
            throw new \RuntimeException((string) ($data['message'] ?? t('Matomo returned an API error.')));
        }

        return $data;
    }

    private function buildCacheKey(string $baseUrl, string $siteId, string $method, array $params): string
    {
        ksort($params);
        return sha1($baseUrl . '|' . $siteId . '|' . $method . '|' . json_encode($params));
    }

    private function getCacheDirectory(): string
    {
        if (defined('DIR_APPLICATION')) {
            $dir = rtrim((string) DIR_APPLICATION, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'files' . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'matomo_insights';
        } else {
            $dir = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'matomo_insights';
        }

        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        if (!is_dir($dir) || !is_writable($dir)) {
            return rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR);
        }

        return $dir;
    }

    private function getCacheFile(string $cacheKey): string
    {
        return $this->getCacheDirectory() . DIRECTORY_SEPARATOR . $cacheKey . '.json';
    }

    private function getCachedBody(string $cacheKey, int $ttlMinutes): ?string
    {
        $file = $this->getCacheFile($cacheKey);
        if (!is_file($file)) {
            return null;
        }

        $raw = @file_get_contents($file);
        if ($raw === false) {
            return null;
        }

        $payload = json_decode($raw, true);
        if (!is_array($payload) || !isset($payload['created'], $payload['body'])) {
            return null;
        }

        if ((time() - (int) $payload['created']) > ($ttlMinutes * 60)) {
            return null;
        }

        return (string) $payload['body'];
    }

    private function setCachedBody(string $cacheKey, string $body): void
    {
        $file = $this->getCacheFile($cacheKey);
        $payload = json_encode([
            'created' => time(),
            'body' => $body,
        ]);

        if ($payload !== false) {
            @file_put_contents($file, $payload, LOCK_EX);
        }
    }

    private function httpPost(string $url, array $postFields): string
    {
        $postBody = http_build_query($postFields, '', '&', PHP_QUERY_RFC3986);
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $postBody,
                CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
                CURLOPT_CONNECTTIMEOUT => 8,
                CURLOPT_TIMEOUT => 20,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_USERAGENT => 'concreteCMS Matomo Insights',
            ]);
            $body = curl_exec($ch);
            $errno = curl_errno($ch);
            $error = curl_error($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            curl_close($ch);

            if ($body === false || $errno) {
                throw new \RuntimeException(t('Matomo request failed: %s', $error ?: ('cURL error ' . $errno)));
            }
            if ($status >= 400) {
                throw new \RuntimeException(t('Matomo request failed with HTTP status %s.', $status));
            }

            return (string) $body;
        }

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'timeout' => 20,
                'header' => "User-Agent: concreteCMS Matomo Insights\r\nContent-Type: application/x-www-form-urlencoded\r\n",
                'content' => $postBody,
            ],
        ]);
        $body = @file_get_contents($url, false, $context);
        if ($body === false) {
            throw new \RuntimeException(t('Matomo request failed. Enable cURL or allow_url_fopen.'));
        }

        return (string) $body;
    }
}

<?php

namespace Hardpdf\Laravel;

use GuzzleHttp\ClientInterface;
use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use RuntimeException;

class HardpdfClient
{
    private ClientInterface $http;
    private array $config;
    private ?CacheRepository $cache;

    public function __construct(ClientInterface $http, array $config, ?CacheFactory $cacheFactory = null)
    {
        $this->http = $http;
        $this->config = $config;
        $this->cache = $this->resolveCache($cacheFactory, $config['cache_store'] ?? null);
    }

    public function getAccessToken(): string
    {
        $cacheKey = $this->config['cache_key'] ?? 'hardpdf.access_token';

        if ($this->cache && ($token = $this->cache->get($cacheKey))) {
            return $token;
        }

        $form = ['grant_type' => 'client_credentials'];
        if (!empty($this->config['scope'])) {
            $form['scope'] = $this->config['scope'];
        }

        $this->assertCredentials();
        $response = $this->http->request('POST', 'oauth/token', [
            'headers' => ['Accept' => 'application/json'],
            'auth' => [$this->config['client_id'] ?? '', $this->config['client_secret'] ?? ''],
            'form_params' => $form,
        ]);

        $data = json_decode((string) $response->getBody(), true) ?? [];
        if (!isset($data['access_token'])) {
            throw new RuntimeException('Hardpdf token response missing access_token');
        }

        $token = $data['access_token'];
        $ttl = $this->tokenTtl($data['expires_in'] ?? null);

        if ($this->cache && $ttl) {
            $this->cache->put($cacheKey, $token, $ttl);
        }

        return $token;
    }

    public function render(string $html, array $options = []): string
    {
        $payload = ['html' => $html];
        if (!empty($options)) {
            $payload['options'] = $options;
        }

        $response = $this->http->request('POST', 'render', [
            'headers' => [
                'Accept' => 'application/pdf',
                'Authorization' => 'Bearer '.$this->getAccessToken(),
                'Content-Type' => 'application/json',
            ],
            'json' => $payload,
        ]);

        return (string) $response->getBody();
    }

    public function renderToFile(string $path, string $html, array $options = []): string
    {
        $pdf = $this->render($html, $options);
        file_put_contents($path, $pdf);

        return $path;
    }

    private function tokenTtl(?int $expiresIn): ?int
    {
        $configured = $this->config['token_cache_seconds'] ?? null;
        $ttl = $configured ?? $expiresIn;
        if (!$ttl) {
            return null;
        }

        $buffer = $this->config['token_cache_buffer'] ?? 30;
        $ttlWithBuffer = $ttl - $buffer;

        return $ttlWithBuffer > 0 ? $ttlWithBuffer : $ttl;
    }

    private function resolveCache(?CacheFactory $cacheFactory, ?string $store): ?CacheRepository
    {
        $cacheTokens = $this->config['cache_token'] ?? true;
        if (!$cacheFactory || !$cacheTokens) {
            return null;
        }

        return $store ? $cacheFactory->store($store) : $cacheFactory->store();
    }

    private function assertCredentials(): void
    {
        if (empty($this->config['client_id']) || empty($this->config['client_secret'])) {
            throw new RuntimeException('Hardpdf client_id and client_secret must be configured.');
        }
    }
}

<?php

namespace Hardpdf\Laravel;

use GuzzleHttp\Client;
use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Support\ServiceProvider;

class HardpdfServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/hardpdf.php', 'hardpdf');

        $this->app->singleton(HardpdfClient::class, function ($app) {
            $config = $app['config']->get('hardpdf');

            $httpConfig = [
                'base_uri' => rtrim($config['base_url'], '/').'/',
                'timeout' => $config['http']['timeout'] ?? 30,
                'connect_timeout' => $config['http']['connect_timeout'] ?? 5,
            ];

            return new HardpdfClient(
                new Client($httpConfig),
                $config,
                $app->bound(CacheFactory::class) ? $app->make(CacheFactory::class) : null
            );
        });

        $this->app->alias(HardpdfClient::class, 'hardpdf');
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/hardpdf.php' => $this->configPath('hardpdf.php'),
        ], 'config');
    }

    private function configPath(string $path): string
    {
        if (function_exists('config_path')) {
            return config_path($path);
        }

        return app()->basePath('config/'.$path);
    }
}

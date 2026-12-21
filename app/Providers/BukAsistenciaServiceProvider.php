<?php

namespace App\Providers;

use App\Services\BukAsistenciaService;
use Illuminate\Support\ServiceProvider;

class BukAsistenciaServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(BukAsistenciaService::class, function ($app) {
            $config = $app['config']->get('services.buk_asistencia', []);

            return new BukAsistenciaService(
                baseUrl: $config['base_url'] ?? '',
                token: $config['token'] ?? null,
                timeout: $config['timeout'] ?? 30,
                connectTimeout: $config['connect_timeout'] ?? 5,
                verifySsl: $config['verify_ssl'] ?? true,
            );
        });
    }

    public function provides(): array
    {
        return [BukAsistenciaService::class];
    }
}

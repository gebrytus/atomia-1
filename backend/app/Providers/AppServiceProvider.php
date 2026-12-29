<?php

declare(strict_types=1);

namespace App\Providers;

use App\Repositories\AiRepository;
use App\Repositories\Interfaces\AiRepositoryInterface;
use App\Repositories\Interfaces\OrganizationRepositoryInterface;
use App\Repositories\Interfaces\SystemHealthRepositoryInterface;
use App\Repositories\Interfaces\UserRepositoryInterface;
use App\Repositories\OrganizationRepository;
use App\Repositories\SystemHealthRepository;
use App\Repositories\UserRepository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Mendaftarkan binding interface Repository ke implementasinya.
     */
    public function register(): void
    {
        $this->app->bind(
            SystemHealthRepositoryInterface::class,
            SystemHealthRepository::class,
        );

        $this->app->bind(
            UserRepositoryInterface::class,
            UserRepository::class,
        );

        $this->app->bind(
            AiRepositoryInterface::class,
            AiRepository::class,
        );

        $this->app->bind(
            OrganizationRepositoryInterface::class,
            OrganizationRepository::class,
        );
    }

    /**
     * Konfigurasi proteksi model agar query tetap efisien sesuai SOP.
     */
    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());
    }
}

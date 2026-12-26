<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Role;
use App\Models\User;
use App\Policies\RolePolicy;
use App\Policies\UserPolicy;
use App\Repositories\AiRepository;
use App\Repositories\AutonomousWorkforceRepository;
use App\Repositories\DemoSimulatorRepository;
use App\Repositories\IntegrationRepository;
use App\Repositories\Interfaces\AiRepositoryInterface;
use App\Repositories\Interfaces\AutonomousWorkforceRepositoryInterface;
use App\Repositories\Interfaces\DemoSimulatorRepositoryInterface;
use App\Repositories\Interfaces\IntegrationRepositoryInterface;
use App\Repositories\Interfaces\RbacRepositoryInterface;
use App\Repositories\Interfaces\SecurityAuditRepositoryInterface;
use App\Repositories\Interfaces\SystemHealthRepositoryInterface;
use App\Repositories\Interfaces\UserRepositoryInterface;
use App\Repositories\RbacRepository;
use App\Repositories\SecurityAuditRepository;
use App\Repositories\SystemHealthRepository;
use App\Repositories\UserRepository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Mendaftarkan binding interface Repository ke implementasinya.
     */
    public function register(): void
    {
        $this->app->bind(SystemHealthRepositoryInterface::class, SystemHealthRepository::class);
        $this->app->bind(UserRepositoryInterface::class, UserRepository::class);
        $this->app->bind(AiRepositoryInterface::class, AiRepository::class);
        $this->app->bind(RbacRepositoryInterface::class, RbacRepository::class);
        $this->app->bind(SecurityAuditRepositoryInterface::class, SecurityAuditRepository::class);
        $this->app->bind(AutonomousWorkforceRepositoryInterface::class, AutonomousWorkforceRepository::class);
        $this->app->bind(IntegrationRepositoryInterface::class, IntegrationRepository::class);
        $this->app->bind(DemoSimulatorRepositoryInterface::class, DemoSimulatorRepository::class);
    }

    /**
     * Konfigurasi proteksi N+1 dan pendaftaran Policy Granular RBAC.
     */
    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());

        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);

        Gate::before(static function (User $user, string $ability, array $arguments): ?bool {
            if ($arguments === [] && $user->hasPermission($ability)) {
                return true;
            }

            return null;
        });
    }
}

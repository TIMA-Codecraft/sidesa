<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Ttpryg\AuthUser\Application\Service\RbacManager;
use Ttpryg\AuthUser\Contracts\RbacRepositoryInterface;
use Ttpryg\AuthUser\Contracts\TokenRepositoryInterface;
use Ttpryg\AuthUser\Contracts\UserRepositoryInterface;
use Ttpryg\AuthUser\Infrastructure\Persistence\Pdo\PdoRbacRepository;
use Ttpryg\AuthUser\Infrastructure\Persistence\Pdo\PdoTokenRepository;
use Ttpryg\AuthUser\Infrastructure\Persistence\Pdo\PdoUserRepository;

class AuthUserServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Bind RbacRepositoryInterface
        $this->app->singleton(function (): RbacRepositoryInterface {
            $pdo = DB::connection()->getPdo();

            return new PdoRbacRepository($pdo);
        });

        // Bind UserRepositoryInterface
        $this->app->singleton(function (): UserRepositoryInterface {
            $pdo = DB::connection()->getPdo();

            return new PdoUserRepository($pdo);
        });

        // Bind TokenRepositoryInterface
        $this->app->singleton(function (): TokenRepositoryInterface {
            $pdo = DB::connection()->getPdo();

            return new PdoTokenRepository($pdo);
        });

        // Bind RbacManager
        $this->app->singleton(fn ($app): RbacManager => new RbacManager(
            $app->make(RbacRepositoryInterface::class),
            $app->make(UserRepositoryInterface::class)
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}

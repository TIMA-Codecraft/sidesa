<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Ttpryg\ContentEngine\Application\Service\CategoryService;
use Ttpryg\ContentEngine\Application\Service\ContentService;
use Ttpryg\ContentEngine\Contracts\SlugGeneratorInterface;
use Ttpryg\ContentEngine\Domain\Repository\CategoryRepositoryInterface;
use Ttpryg\ContentEngine\Domain\Repository\ContentRepositoryInterface;
use Ttpryg\ContentEngine\Infrastructure\Persistence\Pdo\PdoCategoryRepository;
use Ttpryg\ContentEngine\Infrastructure\Persistence\Pdo\PdoContentRepository;
use Ttpryg\ContentEngine\Utilities\NativeSlugGenerator;

class ContentEngineServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // 1. Bind SlugGenerator
        $this->app->singleton(fn (): SlugGeneratorInterface => new NativeSlugGenerator);

        // 2. Bind ContentRepository ke PdoContentRepository
        $this->app->singleton(function (): ContentRepositoryInterface {
            $pdo = DB::connection()->getPdo();

            return new PdoContentRepository($pdo, 'contents');
        });

        // 3. Bind CategoryRepository ke PdoCategoryRepository
        $this->app->singleton(function (): CategoryRepositoryInterface {
            $pdo = DB::connection()->getPdo();

            return new PdoCategoryRepository($pdo, 'categories', 'content_category');
        });

        // 4. Bind ContentService
        $this->app->singleton(fn ($app): ContentService => new ContentService(
            contentRepository: $app->make(ContentRepositoryInterface::class),
            slugGenerator: $app->make(SlugGeneratorInterface::class)
        ));

        // 5. Bind CategoryService
        $this->app->singleton(fn ($app): CategoryService => new CategoryService(
            categoryRepository: $app->make(CategoryRepositoryInterface::class),
            slugGenerator: $app->make(SlugGeneratorInterface::class)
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

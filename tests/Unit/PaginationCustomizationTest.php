<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class PaginationCustomizationTest extends TestCase
{
    private function makeController(): Controller
    {
        return new class extends Controller
        {
            /**
             * @param  array<int, int>|null  $allowed
             */
            public function test_resolve_per_page(Request $request, int $default = 15, ?array $allowed = null): int
            {
                return $this->resolvePerPage($request, $default, $allowed);
            }
        };
    }

    public function test_resolve_per_page_uses_default_and_enforces_whitelist(): void
    {
        $controller = $this->makeController();

        $this->assertSame(15, $controller->testResolvePerPage(Request::create('/admin/residents', 'GET'), 15));
        $this->assertSame(50, $controller->testResolvePerPage(Request::create('/admin/residents?per_page=50', 'GET'), 15));
        $this->assertSame(15, $controller->testResolvePerPage(Request::create('/admin/residents?per_page=9999', 'GET'), 15));
        $this->assertSame(15, $controller->testResolvePerPage(Request::create('/admin/residents?per_page=-1', 'GET'), 15));
        $this->assertSame(15, $controller->testResolvePerPage(Request::create('/admin/residents?per_page=abc', 'GET'), 15));
        $this->assertSame([10, 15, 25, 50, 100], View::shared('paginationPerPageOptions'));
    }

    public function test_resolve_per_page_supports_custom_grid_options(): void
    {
        $controller = $this->makeController();

        $this->assertSame(9, $controller->testResolvePerPage(Request::create('/berita', 'GET'), 9, [9, 18, 27, 36]));
        $this->assertSame(27, $controller->testResolvePerPage(Request::create('/berita?per_page=27', 'GET'), 9, [9, 18, 27, 36]));
        $this->assertSame(9, $controller->testResolvePerPage(Request::create('/berita?per_page=15', 'GET'), 9, [9, 18, 27, 36]));
        $this->assertSame([9, 18, 27, 36], View::shared('paginationPerPageOptions'));
    }

    public function test_custom_pagination_view_renders_light_theme_and_per_page_selector(): void
    {
        $request = Request::create('/admin/residents?search=budi&page=2&per_page=15', 'GET');
        $this->app->instance('request', $request);

        View::share('paginationPerPageOptions', [10, 15, 25, 50, 100]);

        $paginator = new LengthAwarePaginator(
            items: range(16, 30),
            total: 45,
            perPage: 15,
            currentPage: 2,
            options: ['path' => '/admin/residents']
        );

        $html = (string) $paginator->links();

        $this->assertStringNotContainsString('dark:', $html);
        $this->assertStringContainsString('bg-blue-600', $html);
        $this->assertStringContainsString('name="per_page"', $html);
        $this->assertStringContainsString('Menampilkan', $html);
        $this->assertStringContainsString('per halaman', $html);
        $this->assertStringContainsString('name="search" value="budi"', $html);
        $this->assertStringNotContainsString('name="page"', $html);
    }

    public function test_custom_pagination_view_shows_per_page_on_single_page_and_hides_when_empty(): void
    {
        $request = Request::create('/admin/residents?per_page=100', 'GET');
        $this->app->instance('request', $request);

        View::share('paginationPerPageOptions', [10, 15, 25, 50, 100]);

        $singlePage = new LengthAwarePaginator(
            items: range(1, 5),
            total: 5,
            perPage: 100,
            currentPage: 1,
            options: ['path' => '/admin/residents']
        );

        $singleHtml = (string) $singlePage->links();
        $this->assertStringContainsString('name="per_page"', $singleHtml);
        $this->assertStringContainsString('Menampilkan', $singleHtml);

        $empty = new LengthAwarePaginator(
            items: [],
            total: 0,
            perPage: 15,
            currentPage: 1,
            options: ['path' => '/admin/residents']
        );

        $this->assertSame('', trim((string) $empty->links()));
    }

    public function test_custom_pagination_view_limits_visible_page_numbers(): void
    {
        $request = Request::create('/admin/residents?page=10&per_page=10', 'GET');
        $this->app->instance('request', $request);

        View::share('paginationPerPageOptions', [10, 15, 25, 50, 100]);

        // 50 halaman, posisi di tengah (hal 10): tampilkan 1, ..., 9, 10, 11, ..., 50 (maks 5 nomor halaman)
        $middle = new LengthAwarePaginator(
            items: range(91, 100),
            total: 500,
            perPage: 10,
            currentPage: 10,
            options: ['path' => '/admin/residents']
        );
        $middleHtml = (string) $middle->links();

        $this->assertStringContainsString('aria-label="Ke halaman 1"', $middleHtml);
        $this->assertStringContainsString('aria-label="Ke halaman 9"', $middleHtml);
        $this->assertStringContainsString('aria-label="Ke halaman 11"', $middleHtml);
        $this->assertStringContainsString('aria-label="Ke halaman 50"', $middleHtml);
        $this->assertStringNotContainsString('aria-label="Ke halaman 2"', $middleHtml);
        $this->assertStringNotContainsString('aria-label="Ke halaman 8"', $middleHtml);
        $this->assertStringNotContainsString('aria-label="Ke halaman 12"', $middleHtml);
        $this->assertSame(2, substr_count($middleHtml, '&hellip;'));

        // 20 halaman, posisi di awal (hal 1): tampilkan 1, 2, 3, 4, ..., 20
        $start = new LengthAwarePaginator(
            items: range(1, 10),
            total: 200,
            perPage: 10,
            currentPage: 1,
            options: ['path' => '/admin/residents']
        );
        $startHtml = (string) $start->links();

        $this->assertStringContainsString('aria-label="Ke halaman 4"', $startHtml);
        $this->assertStringContainsString('aria-label="Ke halaman 20"', $startHtml);
        $this->assertStringNotContainsString('aria-label="Ke halaman 5"', $startHtml);
        $this->assertSame(1, substr_count($startHtml, '&hellip;'));

        // 20 halaman, posisi di akhir (hal 20): tampilkan 1, ..., 17, 18, 19, 20
        $end = new LengthAwarePaginator(
            items: range(191, 200),
            total: 200,
            perPage: 10,
            currentPage: 20,
            options: ['path' => '/admin/residents']
        );
        $endHtml = (string) $end->links();

        $this->assertStringContainsString('aria-label="Ke halaman 1"', $endHtml);
        $this->assertStringContainsString('aria-label="Ke halaman 17"', $endHtml);
        $this->assertStringNotContainsString('aria-label="Ke halaman 16"', $endHtml);
        $this->assertSame(1, substr_count($endHtml, '&hellip;'));
    }

    public function test_core_pagination_is_decoupled_and_each_theme_renders_its_own_partial(): void
    {
        $coreSource = file_get_contents(resource_path('views/vendor/pagination/tailwind.blade.php'));
        $this->assertIsString($coreSource);
        $this->assertStringNotContainsString('active_theme', $coreSource);
        $this->assertStringNotContainsString('emerald', $coreSource);

        $request = Request::create('/berita?q=desa&page=2&per_page=9', 'GET');
        $this->app->instance('request', $request);
        View::share('paginationPerPageOptions', [9, 18, 27, 36]);

        $paginator = new LengthAwarePaginator(
            items: range(10, 18),
            total: 90,
            perPage: 9,
            currentPage: 2,
            options: ['path' => '/berita']
        );

        $defaultHtml = (string) $paginator->links('themes.default.partials.pagination');
        $this->assertStringNotContainsString('dark:', $defaultHtml);
        $this->assertStringContainsString('bg-sky-600', $defaultHtml);
        $this->assertStringContainsString('name="per_page"', $defaultHtml);
        $this->assertStringContainsString('name="q" value="desa"', $defaultHtml);

        $emeraldHtml = (string) $paginator->links('themes.emerald.partials.pagination');
        $this->assertStringNotContainsString('dark:', $emeraldHtml);
        $this->assertStringContainsString('from-emerald-600', $emeraldHtml);
        $this->assertStringContainsString('name="per_page"', $emeraldHtml);
        $this->assertStringContainsString('name="q" value="desa"', $emeraldHtml);
    }
}

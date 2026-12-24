<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class InjectDemoBanner
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Hanya aktif jika APP_DEMO_MODE=true
        if (! config('app.demo_mode', false)) {
            return $response;
        }

        // Jangan inject jika response berupa file download, JSON, atau redirect
        if ($response->isRedirection()) {
            return $response;
        }

        $contentType = (string) $response->headers->get('Content-Type');
        if (! str_contains($contentType, 'text/html')) {
            return $response;
        }

        $content = $response->getContent();
        if ($content === false || ! str_contains($content, '</body>')) {
            return $response;
        }

        $bannerHtml = $this->renderBanner();

        // Inject banner dan style tepat sebelum penutup tag </body>
        $newContent = str_replace('</body>', $bannerHtml."\n</body>", $content);
        $response->setContent($newContent);

        return $response;
    }

    /**
     * Render banner informasi demo sticky mengambang.
     */
    protected function renderBanner(): string
    {
        $resetDays = max(1, (int) config('app.demo_reset_days', 1));
        $resetTime = (string) config('app.demo_reset_time', '00:00');
        if (! preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $resetTime)) {
            $resetTime = '00:00';
        }

        $tzLabel = function_exists('timezone_label') ? timezone_label() : 'WIB';
        $resetLabel = $resetDays === 1
            ? "Reset {$resetTime} {$tzLabel}"
            : "Reset {$resetDays} hari • {$resetTime} {$tzLabel}";

        return view('partials.demo-banner', [
            'resetLabel' => $resetLabel,
        ])->render();
    }
}

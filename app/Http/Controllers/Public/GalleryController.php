<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Content;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class GalleryController extends Controller
{
    /**
     * Tampilkan daftar album galeri foto desa untuk publik.
     */
    public function index(Request $request): View
    {
        $perPage = $this->resolvePerPage($request, 12, [12, 24, 36, 48]);
        $galleries = Content::galleries()
            ->published()
            ->withCount('photos')
            ->with(['author', 'photos'])
            ->orderByDesc('published_at')
            ->paginate($perPage)
            ->withQueryString();

        return theme_view('galleries.index', ['galleries' => $galleries]);
    }

    /**
     * Tampilkan detail album galeri foto beserta kumpulan foto di dalamnya.
     */
    public function show(string $slug): View
    {
        $gallery = Content::galleries()
            ->published()
            ->with(['author', 'photos' => fn ($q) => $q->orderBy('sort_order')->orderBy('id')])
            ->where('slug', $slug)
            ->firstOrFail();

        $gallery->increment('view_count');

        $recentGalleries = Content::galleries()
            ->published()
            ->where('id', '!=', $gallery->id)
            ->withCount('photos')
            ->latest('published_at')
            ->take(4)
            ->get();

        return theme_view('galleries.show', ['gallery' => $gallery, 'recentGalleries' => $recentGalleries]);
    }
}

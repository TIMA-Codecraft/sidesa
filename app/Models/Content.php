<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Date;

class Content extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    public const TYPE_POST = 'post';

    public const TYPE_PAGE = 'page';

    public const TYPE_ANNOUNCEMENT = 'announcement';

    public const TYPE_GALLERY = 'gallery';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_ARCHIVED = 'archived';

    protected $table = 'contents';

    protected $fillable = [
        'tenant_type',
        'tenant_id',
        'author_id',
        'type',
        'title',
        'slug',
        'summary',
        'body',
        'meta',
        'status',
        'sort_order',
        'view_count',
        'published_at',
    ];

    /**
     * Relasi ke penulis (User).
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * Relasi many-to-many ke Kategori / Tag.
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'content_category', 'content_id', 'category_id');
    }

    /**
     * Relasi ke foto-foto dalam album galeri.
     */
    public function photos(): HasMany
    {
        return $this->hasMany(GalleryPhoto::class, 'gallery_id')->orderBy('sort_order');
    }

    /**
     * Scope artikel berita (type: post).
     */
    #[Scope]
    protected function posts(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_POST);
    }

    /**
     * Scope halaman statis (type: page).
     */
    #[Scope]
    protected function pages(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_PAGE);
    }

    /**
     * Scope galeri foto (type: gallery).
     */
    #[Scope]
    protected function galleries(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_GALLERY);
    }

    /**
     * Scope pengumuman (type: announcement atau kategori pengumuman).
     */
    #[Scope]
    protected function announcements(Builder $query): Builder
    {
        return $query->where(function ($q): void {
            $q->where('type', self::TYPE_ANNOUNCEMENT)
                ->orWhereHas('categories', function ($catQuery): void {
                    $catQuery->where('slug', 'pengumuman');
                });
        });
    }

    /**
     * Scope konten yang sudah tayang / terbit publik.
     */
    #[Scope]
    protected function published(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', Date::now());
    }

    /**
     * Helper URL gambar sampul/cover.
     */
    protected function getCoverImageAttribute(): ?string
    {
        if (! empty($this->meta['cover_image'])) {
            return $this->meta['cover_image'];
        }

        if ($this->relationLoaded('photos')) {
            if ($this->photos->isNotEmpty()) {
                return $this->photos->first()->image_url;
            }
        } elseif ($this->type === self::TYPE_GALLERY) {
            $firstPhoto = $this->photos()->first();
            if ($firstPhoto) {
                return $firstPhoto->image_url;
            }
        }

        return 'https://images.unsplash.com/photo-1500382017468-9049fed747ef?auto=format&fit=crop&w=1200&q=80';
    }

    /**
     * Helper estimasi waktu baca (menit).
     */
    protected function getReadingTimeAttribute(): int
    {
        $words = str_word_count(strip_tags((string) $this->body));
        $minutes = (int) ceil($words / 200);

        return max(1, $minutes);
    }

    /**
     * Render konten body dengan sanitasi XSS yang aman untuk format HTML dan plain text.
     */
    protected function getRenderedBodyAttribute(): string
    {
        $body = (string) $this->body;

        // Cek jika konten mengandung markup HTML
        if ($body !== strip_tags($body)) {
            // Izinkan hanya tag aman untuk tata letak artikel & halaman
            $allowedTags = '<p><br><hr><h1><h2><h3><h4><h5><h6><strong><b><em><i><u><s><del><strike><a><ul><ol><li><blockquote><code><pre><img><table><thead><tbody><tr><th><td><div><span>';
            $sanitized = strip_tags($body, $allowedTags);

            // Bersihkan event handler javascript berbahaya (on* attributes)
            $sanitized = preg_replace('/(\s+on\w+\s*=\s*(?:["\'][^"\']*["\']|[^\s>]+))/i', '', $sanitized);

            // Bersihkan href/src yang memuat skema javascript: atau vbscript:
            $sanitized = preg_replace('/((?:href|src)\s*=\s*["\']\s*(?:javascript|vbscript|data):[^"\']*["\'])/i', '', (string) $sanitized);

            return (string) $sanitized;
        }

        // Jika konten berupa plain text murni dari textarea, konversi newline ke <br> dengan auto-escape
        return nl2br(e($body));
    }

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'published_at' => 'datetime',
            'view_count' => 'integer',
            'sort_order' => 'integer',
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class Setting extends Model
{
    use Auditable, HasFactory;

    /**
     * Kunci cache untuk seluruh nilai setting (single-query cache).
     */
    public const CACHE_KEY = 'settings.values';

    /**
     * Cache in-request agar pembacaan berulang tidak memicu query tambahan.
     *
     * @var array<string, mixed>|null
     */
    protected static ?array $requestCache = null;

    protected static bool $cacheLoaded = false;

    protected $table = 'settings';

    protected $fillable = [
        'key',
        'value',
        'group',
        'description',
    ];

    /**
     * Boot trait/model untuk invalidate cache saat ada perubahan langsung via Eloquent.
     */
    protected static function booted(): void
    {
        static::saved(static function (): void {
            static::flushCache();
        });

        static::deleted(static function (): void {
            static::flushCache();
        });
    }

    /**
     * Mengambil nilai setting berdasarkan key.
     *
     * Nilai dibaca dari cache in-request yang dimuat sekali per request
     * (satu query pluck), sehingga pemanggilan berulang tidak memicu query tambahan.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $values = static::allValues();

        if (! array_key_exists($key, $values)) {
            return $default;
        }

        $value = $values[$key];

        // Dekode jika format JSON (konsisten dengan perilaku sebelumnya)
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (json_last_error() === JSON_ERROR_NONE && (is_array($decoded) || is_object($decoded))) {
                return $decoded;
            }
        }

        return $value;
    }

    /**
     * Mengambil seluruh pasangan key => value settings dengan cache dua lapis
     * (in-request + cache store). Return array kosong jika tabel belum tersedia.
     *
     * @return array<string, mixed>
     */
    public static function allValues(): array
    {
        if (static::$cacheLoaded && static::$requestCache !== null) {
            return static::$requestCache;
        }

        try {
            if (! Schema::hasTable('settings')) {
                return [];
            }

            $cached = Cache::remember(self::CACHE_KEY, now()->addDay(), static function (): array {
                return static::query()->pluck('value', 'key')->all();
            });

            static::$requestCache = is_array($cached) ? $cached : [];
            static::$cacheLoaded = true;
        } catch (\Throwable) {
            // Fallback saat database/cache belum siap (misal: sebelum migrasi)
            return [];
        }

        return static::$requestCache;
    }

    /**
     * Membersihkan seluruh lapisan cache settings.
     */
    public static function flushCache(): void
    {
        static::$requestCache = null;
        static::$cacheLoaded = false;

        try {
            Cache::forget(self::CACHE_KEY);
        } catch (\Throwable) {
            // Abaikan bila cache store belum tersedia
        }
    }

    /**
     * Menyimpan atau memperbarui nilai setting.
     */
    public static function set(string $key, mixed $value, string $group = 'general', ?string $description = null): self
    {
        $storedValue = is_array($value) || is_object($value) ? json_encode($value) : (string) $value;

        $setting = static::updateOrCreate(
            ['key' => $key],
            [
                'value' => $storedValue,
                'group' => $group,
                'description' => $description,
            ]
        );

        static::flushCache();

        return $setting;
    }
}

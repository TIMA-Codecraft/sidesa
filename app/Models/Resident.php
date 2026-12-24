<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Date;

class Resident extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $table = 'residents';

    protected $fillable = [
        'family_id',
        'nik',
        'name',
        'birth_place',
        'birth_date',
        'gender',
        'blood_type',
        'religion',
        'marital_status',
        'family_relationship_status',
        'education_level',
        'occupation',
        'nationality',
        'father_name',
        'mother_name',
        'status',
        'user_id',
    ];

    /**
     * Relasi ke Kartu Keluarga (Family).
     */
    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class, 'family_id');
    }

    /**
     * Relasi ke akun pengguna (User), jika warga memiliki akun aplikasi.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relasi ke log mutasi kependudukan (ResidentMutation).
     */
    public function mutations(): HasMany
    {
        return $this->hasMany(ResidentMutation::class, 'resident_id')->latest('date');
    }

    /**
     * Scope penduduk berstatus aktif (masih hidup dan berdomisili di desa).
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope pencarian berdasarkan NIK atau Nama.
     */
    #[Scope]
    protected function search(Builder $query, ?string $keyword): Builder
    {
        if (empty($keyword)) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($keyword): void {
            $q->where('nik', 'like', "%{$keyword}%")
                ->orWhere('name', 'like', "%{$keyword}%");
        });
    }

    /**
     * Menampilkan NIK dengan format masking untuk perlindungan privasi (UU No. 27/2022).
     * Contoh: 320101******0001
     */
    protected function getMaskedNikAttribute(): string
    {
        if (empty($this->nik) || strlen($this->nik) < 10) {
            return $this->nik ?? '';
        }

        return substr($this->nik, 0, 6).'******'.substr($this->nik, -4);
    }

    /**
     * Scope filter berdasarkan jenis kelamin.
     */
    #[Scope]
    protected function gender(Builder $query, ?string $gender): Builder
    {
        if (empty($gender)) {
            return $query;
        }

        return $query->where('gender', $gender);
    }

    /**
     * Scope filter berdasarkan status penduduk.
     */
    #[Scope]
    protected function status(Builder $query, ?string $status): Builder
    {
        if (empty($status)) {
            return $query;
        }

        return $query->where('status', $status);
    }

    /**
     * Accessor menghitung umur penduduk dalam tahun.
     */
    protected function getAgeAttribute(): int
    {
        return $this->birth_date ? Date::parse($this->birth_date)->age : 0;
    }

    /**
     * Accessor label jenis kelamin lengkap.
     */
    protected function getGenderLabelAttribute(): string
    {
        return $this->gender === 'L' ? 'Laki-laki' : 'Perempuan';
    }

    /**
     * Cek apakah penduduk adalah Kepala Keluarga di KK-nya.
     */
    protected function getIsHeadOfFamilyAttribute(): bool
    {
        return $this->family && (int) $this->family->head_of_family_id === (int) $this->id;
    }

    /**
     * Format Tempat, Tanggal Lahir (TTL).
     */
    protected function getFormattedTtlAttribute(): string
    {
        $date = $this->birth_date ? $this->birth_date->translatedFormat('d F Y') : '-';

        return "{$this->birth_place}, {$date}";
    }

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
        ];
    }
}

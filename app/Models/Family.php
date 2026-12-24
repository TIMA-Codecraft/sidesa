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
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Family extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $table = 'families';

    protected $fillable = [
        'family_card_number',
        'head_of_family_id',
        'address',
        'rt',
        'rw',
        'hamlet',
        'postal_code',
        'social_assistance_status',
        'economic_status',
    ];

    /**
     * Relasi ke Kepala Keluarga (Resident).
     */
    public function headOfFamily(): BelongsTo
    {
        return $this->belongsTo(Resident::class, 'head_of_family_id');
    }

    /**
     * Relasi ke seluruh anggota keluarga (Residents).
     */
    public function members(): HasMany
    {
        return $this->hasMany(Resident::class, 'family_id');
    }

    /**
     * Mengambil anggota keluarga yang berstatus aktif.
     */
    public function activeMembers(): HasMany
    {
        return $this->hasMany(Resident::class, 'family_id')->where('status', 'active');
    }

    /**
     * Relasi ke seluruh log peristiwa dan mutasi kependudukan dari seluruh anggota keluarga ini.
     */
    public function mutations(): HasManyThrough
    {
        return $this->hasManyThrough(ResidentMutation::class, Resident::class, 'family_id', 'resident_id')
            ->latest('resident_mutations.date');
    }

    /**
     * Scope untuk pencarian berdasarkan nomor KK atau nama kepala keluarga.
     */
    #[Scope]
    protected function search(Builder $query, ?string $keyword): Builder
    {
        if (empty($keyword)) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($keyword): void {
            $q->where('family_card_number', 'like', "%{$keyword}%")
                ->orWhereHas('headOfFamily', function (Builder $hq) use ($keyword): void {
                    $hq->where('name', 'like', "%{$keyword}%")
                        ->orWhere('nik', 'like', "%{$keyword}%");
                });
        });
    }

    /**
     * Menampilkan Nomor Kartu Keluarga dengan format masking untuk perlindungan privasi (UU No. 27/2022).
     * Contoh: 320101******0002
     */
    protected function getMaskedFamilyCardNumberAttribute(): string
    {
        if (empty($this->family_card_number) || strlen($this->family_card_number) < 10) {
            return $this->family_card_number ?? '';
        }

        return substr($this->family_card_number, 0, 6).'******'.substr($this->family_card_number, -4);
    }

    /**
     * Scope filter berdasarkan dusun / wilayah.
     */
    #[Scope]
    protected function byHamlet(Builder $query, ?string $hamlet): Builder
    {
        if (empty($hamlet)) {
            return $query;
        }

        return $query->where('hamlet', $hamlet);
    }

    /**
     * Format alamat lengkap KK.
     */
    protected function getFullAddressAttribute(): string
    {
        $parts = array_filter([
            $this->address,
            "RT {$this->rt} / RW {$this->rw}",
            $this->hamlet ? "Dusun {$this->hamlet}" : null,
            $this->postal_code ? "Kode Pos {$this->postal_code}" : null,
        ]);

        return implode(', ', $parts);
    }
}

<?php

declare(strict_types=1);

namespace App\Http\ViewComposers;

use App\Models\InformationObjection;
use App\Models\InformationRequest;
use App\Models\LetterRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class AdminSidebarComposer
{
    /**
     * Bind data pending counters to the view.
     */
    public function compose(View $view): void
    {
        $user = Auth::user();

        if (! $user) {
            $view->with('pendingCounts', [
                'ppid_requests' => 0,
                'ppid_objections' => 0,
                'letters' => 0,
                'citizen_letters' => 0,
            ]);

            return;
        }

        try {
            // Cache per-user selama 60 detik agar setiap navigasi admin
            // tidak memicu hingga 7 query tambahan pada sidebar.
            $cacheKey = 'sidebar.pending_counts:user.'.$user->id;

            $pendingCounts = Cache::remember($cacheKey, 60, function () use ($user): array {
                $counts = [
                    'ppid_requests' => 0,
                    'ppid_objections' => 0,
                    'letters' => 0,
                    'citizen_letters' => 0,
                ];

                // 1. Keterbukaan Informasi (PPID) - Menunggu verifikasi permohonan & tinjauan keberatan
                if ($user->hasRole(['superadmin', 'kades', 'perangkat'])) {
                    $counts['ppid_requests'] = InformationRequest::where('status', 'submitted')->count();
                    $counts['ppid_objections'] = InformationObjection::where('status', 'submitted')->count();
                }

                // 2. Pelayanan Surat - Menunggu verifikasi / persetujuan / TTE sesuai role
                if ($user->hasRole(['superadmin', 'kades', 'perangkat', 'rt'])) {
                    if ($user->hasRole('rt')) {
                        $query = LetterRequest::where('status', LetterRequest::STATUS_PENDING_RT);
                        if (! empty($user->metadata['rt'])) {
                            $userRt = (string) $user->metadata['rt'];
                            $query->whereHas('resident', function ($q) use ($userRt): void {
                                $q->whereHas('family', fn ($fq) => $fq->where('rt', $userRt));
                            });
                        }
                        $counts['letters'] = $query->count();
                    } elseif ($user->hasRole('kades') && ! $user->hasRole('superadmin')) {
                        // Untuk Kepala Desa: utamakan surat yang menunggu persetujuan akhir & TTE Kades
                        $counts['letters'] = LetterRequest::where('status', LetterRequest::STATUS_PENDING_KADES)->count();
                    } else {
                        // Superadmin / Perangkat / Staf: seluruh surat yang memerlukan penanganan sistem
                        $counts['letters'] = LetterRequest::whereIn('status', [
                            LetterRequest::STATUS_PENDING_RT,
                            LetterRequest::STATUS_PENDING_STAFF,
                            LetterRequest::STATUS_PENDING_KADES,
                        ])->count();
                    }
                }

                // 3. Layanan Mandiri Warga - Surat milik pemohon warga yang sedang diproses
                if ($user->hasRole('warga')) {
                    $counts['citizen_letters'] = LetterRequest::where('user_id', $user->id)
                        ->whereIn('status', [
                            LetterRequest::STATUS_PENDING_RT,
                            LetterRequest::STATUS_PENDING_STAFF,
                            LetterRequest::STATUS_PENDING_KADES,
                        ])
                        ->count();
                }

                return $counts;
            });

            $view->with('pendingCounts', $pendingCounts);
        } catch (\Throwable) {
            $view->with('pendingCounts', [
                'ppid_requests' => 0,
                'ppid_objections' => 0,
                'letters' => 0,
                'citizen_letters' => 0,
            ]);
        }
    }
}

<?php

namespace App\Http\Controllers\Panitia;

use App\Models\Sponsorship;
use App\Models\SponsorshipApplication;
use Illuminate\View\View;

/** Beranda panitia: ringkasan pengajuan, pengajuan yang disetujui, dan sponsorship yang tersedia. */
class DashboardController extends PanitiaController
{
    public function index(): View
    {
        $profile = $this->profile();

        $counts = $profile->applications()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $stats = [
            'total'    => (int) $counts->sum(),
            'pending'  => (int) ($counts[SponsorshipApplication::STATUS_PENDING] ?? 0),
            'diterima' => (int) ($counts[SponsorshipApplication::STATUS_ACCEPTED] ?? 0),
            'ditolak'  => (int) ($counts[SponsorshipApplication::STATUS_REJECTED] ?? 0),
        ];

        // Pengajuan yang sudah di-ACC sponsor (5 terbaru).
        $accepted = $profile->applications()
            ->where('status', SponsorshipApplication::STATUS_ACCEPTED)
            ->with('sponsorship.sponsor')
            ->latest('updated_at')
            ->limit(5)
            ->get();

        // Sponsorship yang masih dibuka (6 terbaru), lengkap dengan penanda "sudah diajukan".
        $sponsorships = Sponsorship::open()
            ->with('sponsor')
            ->withExists(['applications as sudah_diajukan' => fn ($q) => $q->where('panitia_id', $profile->id)])
            ->latest()
            ->limit(6)
            ->get();

        $totalOpen = Sponsorship::open()->count();

        return view('panitia.dashboard', compact('stats', 'accepted', 'sponsorships', 'totalOpen'));
    }
}
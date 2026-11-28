<?php

namespace App\Providers;

use App\Models\SponsorshipApplication;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('layouts.app', function ($view): void {
            $sponsorPendingCount = 0;
            $panitiaAcceptedCount = 0;

            if ($user = Auth::user()) {
                if ($user->role === 'sponsor' && ($profile = $user->sponsorProfile)) {
                    $sponsorPendingCount = SponsorshipApplication::whereHas(
                        'sponsorship',
                        fn ($query) => $query->where('sponsor_id', $profile->id)
                    )->where('status', SponsorshipApplication::STATUS_PENDING)->count();
                }

                if ($user->role === 'panitia' && ($profile = $user->panitiaProfile)) {
                    $panitiaAcceptedCount = $profile->applications()
                        ->where('status', SponsorshipApplication::STATUS_ACCEPTED)
                        ->count();
                }
            }

            $view->with([
                'navSponsorPendingCount' => $sponsorPendingCount,
                'navPanitiaAcceptedCount' => $panitiaAcceptedCount,
            ]);
        });
    }
}

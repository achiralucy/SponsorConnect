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
            $panitiaUpdateCount = 0;

            if ($user = Auth::user()) {
                if ($user->role === 'sponsor' && ($profile = $user->sponsorProfile)) {
                    $sponsorPendingCount = SponsorshipApplication::whereHas(
                        'sponsorship',
                        fn ($query) => $query->where('sponsor_id', $profile->id)
                    )->unseenBySponsor()->count();
                }

                if ($user->role === 'panitia' && ($profile = $user->panitiaProfile)) {
                    $panitiaUpdateCount = $profile->applications()
                        ->unseenByPanitia()
                        ->count();
                }
            }

            $view->with([
                'navSponsorPendingCount' => $sponsorPendingCount,
                'navPanitiaUpdateCount' => $panitiaUpdateCount,
            ]);
        });
    }
}


<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AdminVerificationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SponsorProfileController;
use App\Http\Controllers\SponsorshipController;
use Illuminate\Support\Facades\Route;
<<<<<<< Updated upstream
=======
use App\Http\Controllers\LandingController;
use App\Http\Controllers\FinanceController;
>>>>>>> Stashed changes

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/status-verifikasi', [AuthController::class, 'verificationStatus'])
        ->name('verification.status');

    Route::middleware('verified_account')->group(function () {
        Route::get('/dashboard', function () {
            if (auth()->user()->role === 'sponsor') {
                return redirect()->route('sponsor.sponsorships.index');
            }

            if (auth()->user()->role === 'admin') {
                return redirect()->route('admin.dashboard');
            }

            return view('dashboard');
        })->name('dashboard');

        Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
            Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
            Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
            Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');

            Route::get('/verifications', [AdminVerificationController::class, 'index'])
                ->name('verifications.index');

            Route::post('/verifications/{user}/approve', [AdminVerificationController::class, 'approve'])
                ->name('verifications.approve');

            Route::post('/verifications/{user}/reject', [AdminVerificationController::class, 'reject'])
                ->name('verifications.reject');

            Route::get('/pengajuan/{proposal}/keuangan', [FinanceController::class, 'transactions'])
                ->name('finance.transactions');
            Route::get('/pengajuan/{proposal}/laporan', [FinanceController::class, 'report'])
                ->name('finance.report');
        });

        Route::middleware('role:sponsor')->group(function () {
            Route::get('/sponsor/profile', [SponsorProfileController::class, 'show'])
                ->name('sponsor.profile');

            Route::put('/sponsor/profile', [SponsorProfileController::class, 'update'])
                ->name('sponsor.profile.update');

            Route::resource('sponsor/sponsorships', SponsorshipController::class)
                ->names('sponsor.sponsorships');

            Route::patch('/sponsor/sponsorships/{sponsorship}/close', [SponsorshipController::class, 'close'])
                ->name('sponsor.sponsorships.close');

            Route::get('/pengajuan/{proposal}/keuangan', [FinanceController::class, 'transactions'])
                ->name('applications.finance');
            Route::get('/pengajuan/{proposal}/rab', [FinanceController::class, 'rab'])
                ->name('sponsor.applications.rab');
            Route::get('/pengajuan/{proposal}/laporan', [FinanceController::class, 'report'])
                ->name('applications.report');
        });
    });
});

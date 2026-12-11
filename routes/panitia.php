<?php

use App\Http\Controllers\Panitia\ApplicationController;
use App\Http\Controllers\Panitia\ProfileController;
use App\Http\Controllers\Panitia\SponsorshipBrowseController;
use App\Http\Controllers\FinanceController;
use Illuminate\Support\Facades\Route;

Route::get('/sponsorships', [SponsorshipBrowseController::class, 'index'])->name('sponsorships.index');
Route::get('/sponsorships/{id}', [SponsorshipBrowseController::class, 'show'])->name('sponsorships.show');

Route::get('/sponsorships/{id}/ajukan', [ApplicationController::class, 'create'])->name('sponsorships.apply');
Route::post('/sponsorships/{id}/ajukan', [ApplicationController::class, 'store'])->name('sponsorships.apply.store');

Route::get('/pengajuan', [ApplicationController::class, 'index'])->name('applications.index');
Route::get('/pengajuan/{id}', [ApplicationController::class, 'show'])->name('applications.show');
Route::delete('/pengajuan/{id}', [ApplicationController::class, 'destroy'])->name('applications.destroy');

Route::get('/pengajuan/{proposal}/rab', [FinanceController::class, 'rab'])->name('finance.rab');
Route::get('/pengajuan/{proposal}/transaksi', [FinanceController::class, 'transactions'])->name('finance.transactions');
Route::get('/pengajuan/{proposal}/transaksi/tambah', [FinanceController::class, 'createTransaction'])->name('finance.transactions.create');
Route::post('/pengajuan/{proposal}/transaksi', [FinanceController::class, 'storeTransaction'])->name('finance.transactions.store');
Route::get('/pengajuan/{proposal}/transaksi/{transaction}/edit', [FinanceController::class, 'editTransaction'])->name('finance.transactions.edit');
Route::put('/pengajuan/{proposal}/transaksi/{transaction}', [FinanceController::class, 'updateTransaction'])->name('finance.transactions.update');
Route::delete('/pengajuan/{proposal}/transaksi/{transaction}', [FinanceController::class, 'destroyTransaction'])->name('finance.transactions.destroy');
Route::get('/pengajuan/{proposal}/transaksi/{transaction}/bukti', [FinanceController::class, 'evidence'])->name('finance.transactions.evidence');
Route::get('/pengajuan/{proposal}/laporan', [FinanceController::class, 'report'])->name('finance.report');

Route::get('/profil', [ProfileController::class, 'show'])->name('profile');
Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
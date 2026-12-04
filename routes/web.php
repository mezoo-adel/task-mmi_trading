<?php

use App\Http\Controllers\MinerController;
use Illuminate\Support\Facades\Route;
use Laravel\WorkOS\Http\Middleware\ValidateSessionWithWorkOS;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware([
    'auth',
    ValidateSessionWithWorkOS::class,
])->group(function () {
    Route::get('dashboard', [MinerController::class, 'index'])->name('dashboard');

    Route::post('miners', [MinerController::class, 'store'])->name('miners.store');
    Route::patch('miners/{miner}/pool', [MinerController::class, 'updatePool'])
        ->whereNumber('miner')
        ->middleware('throttle:pool-update')
        ->name('miners.pool.update');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';

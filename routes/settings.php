<?php

use App\Http\Controllers\Settings\AvatarController;
use App\Http\Controllers\Settings\ProfileController;
use Illuminate\Support\Facades\Route;
use Laravel\WorkOS\Http\Middleware\ValidateSessionWithWorkOS;

Route::middleware([
    'auth',
    ValidateSessionWithWorkOS::class,
])->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::post('settings/profile/avatar', [AvatarController::class, 'update'])
        ->middleware('throttle:avatar-upload')
        ->name('profile.avatar.update');
    Route::get('settings/profile/avatar', [AvatarController::class, 'show'])->name('profile.avatar.show');

    Route::inertia('settings/appearance', 'settings/Appearance')->name('appearance.edit');
});

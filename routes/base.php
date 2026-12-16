<?php

use ravensrc\Http\Controllers\Base;
use Illuminate\Support\Facades\Route;
use ravensrc\Http\Middleware\RequireTwoFactorAuthentication;

Route::get('/', [Base\IndexController::class, 'index'])->name('index')->fallback();
Route::get('/account', [Base\IndexController::class, 'index'])
    ->withoutMiddleware(RequireTwoFactorAuthentication::class)
    ->name('account');

Route::get('/locales/locale.json', Base\LocaleController::class)
    ->withoutMiddleware(['auth', RequireTwoFactorAuthentication::class])
    ->where('namespace', '.*');

Route::get('/egg-media/{uuid}', [ravensrc\Services\Eggs\EggMedia::class, 'show'])->whereUuid('uuid')->middleware('auth');
Route::prefix('/profile')->middleware('auth')->group(function () {
    Route::get('/settings', [Base\ProfileController::class, 'settings']);
    Route::patch('/settings', [Base\ProfileController::class, 'update'])->middleware('throttle:6,1');
    Route::get('/devices', [Base\DeviceController::class, 'index']);
    Route::patch('/devices/{id}', [Base\DeviceController::class, 'rename'])->whereUuid('id')->middleware('throttle:12,1');
    Route::delete('/devices/{id}', [Base\DeviceController::class, 'revoke'])->middleware('throttle:6,1');
    Route::get('/avatar/{uuid}', [Base\ProfileController::class, 'avatar']);
    Route::post('/avatar', [Base\ProfileController::class, 'upload'])->middleware('throttle:10,1');
    Route::delete('/avatar', [Base\ProfileController::class, 'remove']);
    Route::get('/inbox', [Base\InboxController::class, 'index']);
    Route::post('/inbox/read', [Base\InboxController::class, 'read']);
    Route::put('/inbox/preferences', [Base\InboxController::class, 'preferences']);
    Route::controller(ravensrc\Http\Controllers\Auth\PasskeyController::class)->prefix('passkeys')->group(function () {
        Route::get('/', 'index');
        Route::post('/options', 'enroll')->middleware('throttle:6,1');
        Route::post('/', 'store')->middleware('throttle:6,1');
        Route::delete('/{id}', 'remove')->middleware('throttle:6,1');
    });
});

Route::get('/{react}', [Base\IndexController::class, 'index'])
    ->where('react', '^(?!(\/)?(api|auth|admin|daemon)).+');

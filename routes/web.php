<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FrontendController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\QueueController;

Route::get('/', [ FrontendController::class, 'index' ])->name('frontend.index');

Route::prefix('api')->group(function () {
    Route::get('/queue-status', [ FrontendController::class, 'getQueueStatus' ])->name('api.queue-status');
    Route::get('/service-categories', [ FrontendController::class, 'getServiceCategories' ])->name('api.service-categories');
    Route::post('/queue/create', [ FrontendController::class, 'createQueue' ])->name('api.queue.create');
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware(\App\Http\Middleware\RedirectIfAdminAuthenticated::class)->group(function () {
        Route::get('/login', [ AuthController::class, 'showLoginForm' ])->name('login');
        Route::post('/login', [ AuthController::class, 'login' ])->name('login.submit');
    });

    Route::middleware(\App\Http\Middleware\AdminAuthenticate::class)->group(function () {
        Route::post('/logout', [ AuthController::class, 'logout' ])->name('logout');
        Route::get('/', [ DashboardController::class, 'index' ])->name('dashboard');
        Route::get('/dashboard', [ DashboardController::class, 'index' ])->name('dashboard.index');

        Route::prefix('queues')->name('queues.')->group(function () {
            Route::get('/', [ QueueController::class, 'index' ])->name('index');
            Route::post('/store', [ QueueController::class, 'store' ])->name('store');
            Route::post('/call-next', [ QueueController::class, 'callNext' ])->name('callNext');
            Route::post('/skip-previous', [ QueueController::class, 'skipToPrevious' ])->name('skipToPrevious');

            Route::post('/{queue}/call', [ QueueController::class, 'call' ])->name('call');
            Route::post('/{queue}/recall', [ QueueController::class, 'recall' ])->name('recall');
            Route::post('/{queue}/serve', [ QueueController::class, 'serve' ])->name('serve');
            Route::post('/{queue}/complete', [ QueueController::class, 'complete' ])->name('complete');
            Route::post('/{queue}/cancel', [ QueueController::class, 'cancel' ])->name('cancel');
            Route::post('/{queue}/no-show', [ QueueController::class, 'noShow' ])->name('noShow');
        });
    });
});


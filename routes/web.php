<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn() => redirect()->route('dashboard'));

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
    Route::view('profile', 'profile')->name('profile');

    // 服务器管理路由
    Route::prefix('servers')->name('servers.')->group(function () {
        Route::get('/', App\Livewire\Servers\Index::class)->name('index');
        Route::get('/create', App\Livewire\Servers\Create::class)->name('create');
        Route::get('/{server}/edit', App\Livewire\Servers\Edit::class)->name('edit');
    });

    // 项目管理路由
    Route::prefix('projects')->name('projects.')->group(function () {
        Route::get('/', App\Livewire\Projects\Index::class)->name('index');
        Route::get('/create', App\Livewire\Projects\Create::class)->name('create');
        Route::get('/{project}/edit', App\Livewire\Projects\Edit::class)->name('edit');
    });

    // 网站管理路由
    Route::prefix('websites')->name('websites.')->group(function () {
        Route::get('/', App\Livewire\Websites\Index::class)->name('index');
        Route::get('/create', App\Livewire\Websites\Create::class)->name('create');
        Route::get('/{website}/deployments', App\Livewire\Websites\DeploymentsIndex::class)->name('deployments');
    });

    // 字典管理路由
    Route::prefix('dicts')->name('dicts.')->group(function () {
        Route::get('/', App\Livewire\Dicts\Index::class)->name('index');
        Route::get('/{dictCategory}', App\Livewire\Dicts\Show::class)->name('show');
    });

    // 部署路由
    Route::prefix('deployments')->name('deployments.')->group(function () {
        Route::get('/{deployment}', App\Livewire\Deployments\Show::class)->name('show');
    });
});

require __DIR__.'/auth.php';

<?php

use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\ConfigurationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OAuthController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RepositoryController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\WebhookController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['auth', 'verified'])->name('dashboard');

// Webhook routes (no authentication required)
Route::prefix('webhooks')->group(function () {
    Route::post('github', [WebhookController::class, 'github'])->name('webhooks.github');
    Route::post('gitlab', [WebhookController::class, 'gitlab'])->name('webhooks.gitlab');
    Route::post('bitbucket', [WebhookController::class, 'bitbucket'])->name('webhooks.bitbucket');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    
    // OAuth routes
    Route::prefix('auth')->group(function () {
        Route::get('{provider}', [OAuthController::class, 'redirect'])->name('oauth.redirect');
        Route::get('{provider}/callback', [OAuthController::class, 'callback'])->name('oauth.callback');
        Route::delete('{provider}/disconnect', [OAuthController::class, 'disconnect'])->name('oauth.disconnect');
    });
    
    // Repository management routes
    Route::resource('repositories', RepositoryController::class);
    Route::post('repositories/auto-connect', [RepositoryController::class, 'autoConnect'])->name('repositories.auto-connect');
    Route::patch('repositories/{repository}/toggle', [RepositoryController::class, 'toggle'])->name('repositories.toggle');
    
    // Configuration routes
    Route::prefix('repositories/{repository}')->group(function () {
        Route::get('configuration', [ConfigurationController::class, 'show'])->name('repositories.configuration');
        Route::patch('configuration', [ConfigurationController::class, 'update'])->name('repositories.configuration.update');
        Route::post('configuration/reset', [ConfigurationController::class, 'reset'])->name('repositories.configuration.reset');
        Route::get('configuration/export', [ConfigurationController::class, 'export'])->name('repositories.configuration.export');
        Route::post('configuration/import', [ConfigurationController::class, 'import'])->name('repositories.configuration.import');
        Route::post('configuration/preview', [ConfigurationController::class, 'preview'])->name('repositories.configuration.preview');
        Route::get('configuration/statistics', [ConfigurationController::class, 'statistics'])->name('repositories.configuration.statistics');
        Route::patch('configuration/rules/{ruleCode}', [ConfigurationController::class, 'updateRule'])->name('repositories.configuration.rule.update');
        
        // Review routes
        Route::get('reviews', [ReviewController::class, 'index'])->name('repositories.reviews.index');
        Route::get('reviews/{review}', [ReviewController::class, 'show'])->name('repositories.reviews.show');
        Route::get('reviews/{review}/download/{format?}', [ReviewController::class, 'downloadReport'])->name('repositories.reviews.download');
        Route::post('reviews/{review}/retry', [ReviewController::class, 'retry'])->name('repositories.reviews.retry');
        Route::get('reviews/statistics', [ReviewController::class, 'statistics'])->name('repositories.reviews.statistics');
        Route::get('reviews/trending', [ReviewController::class, 'trendingIssues'])->name('repositories.reviews.trending');
        
        // Analytics routes
        Route::get('analytics', [AnalyticsController::class, 'show'])->name('repositories.analytics');
    });
    
    // API routes for rule details
    Route::get('api/rules/{ruleCode}', [ConfigurationController::class, 'getRuleDetails'])->name('api.rules.show');
});

require __DIR__.'/auth.php';
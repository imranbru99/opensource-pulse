<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\RepositoryApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:60,1')->group(function (): void {
    Route::get('/health', fn () => response()->json(['status' => 'ok', 'version' => 'v1']))->name('api.v1.health');
    Route::get('/openapi.json', [RepositoryApiController::class, 'openApi'])->name('api.v1.openapi');

    Route::get('/repositories', [RepositoryApiController::class, 'index'])->name('api.v1.repositories.index');
    Route::get('/repositories/{owner}/{repo}', [RepositoryApiController::class, 'show'])->name('api.v1.repositories.show');
    Route::get('/repositories/{owner}/{repo}/metrics', [RepositoryApiController::class, 'metrics'])->name('api.v1.repositories.metrics');
    Route::get('/repositories/{owner}/{repo}/releases', [RepositoryApiController::class, 'releases'])->name('api.v1.repositories.releases');
    Route::get('/repositories/{owner}/{repo}/scores', [RepositoryApiController::class, 'scores'])->name('api.v1.repositories.scores');

    Route::post('/repositories/{owner}/{repo}/sync', [RepositoryApiController::class, 'triggerSync'])
        ->middleware('auth:sanctum')
        ->name('api.v1.repositories.sync');
});

<?php

use App\Modules\Team\Http\Controllers\TeamController;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->group(function (): void {
    Route::get('/team', [TeamController::class, 'index'])->name('team.index');
    Route::get('/team/{slug}', [TeamController::class, 'show'])->name('team.show');
});

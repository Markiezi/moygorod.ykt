<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\InitiativeController;
use App\Http\Controllers\Api\NewsController;
use App\Http\Controllers\Api\ProposalController;
use App\Http\Controllers\Api\VolunteerController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::get('/initiatives', [InitiativeController::class, 'index']);
Route::get('/initiatives/{initiative:slug}', [InitiativeController::class, 'show']);

Route::get('/news', [NewsController::class, 'index']);
Route::get('/news/{article:slug}', [NewsController::class, 'show']);

Route::get('/proposals', [ProposalController::class, 'index']);
Route::post('/volunteers', [VolunteerController::class, 'store']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/initiatives/{initiative:slug}/ballots', [InitiativeController::class, 'vote']);
    Route::post('/proposals', [ProposalController::class, 'store']);
});

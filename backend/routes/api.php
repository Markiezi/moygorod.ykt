<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DistrictController;
use App\Http\Controllers\Api\EmailVerificationController;
use App\Http\Controllers\Api\FundraisingController;
use App\Http\Controllers\Api\GameController;
use App\Http\Controllers\Api\InitiativeController;
use App\Http\Controllers\Api\ModerationController;
use App\Http\Controllers\Api\NewsController;
use App\Http\Controllers\Api\ProposalController;
use App\Http\Controllers\Api\VolunteerController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::post('/login/gosuslugi-demo', [AuthController::class, 'loginWithDemoGosuslugi'])
    ->middleware('throttle:login');
Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:password-reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:password-reset');
Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware(['signed', 'throttle:verification'])
    ->name('verification.verify');

Route::get('/initiatives', [InitiativeController::class, 'index']);
Route::get('/initiatives/{initiative:slug}', [InitiativeController::class, 'show']);
Route::get('/districts', [DistrictController::class, 'index']);
Route::get('/fundraising', [FundraisingController::class, 'show']);

Route::get('/news', [NewsController::class, 'index']);
Route::get('/news/{article:slug}', [NewsController::class, 'show']);

Route::get('/proposals', [ProposalController::class, 'index']);
Route::post('/volunteers', [VolunteerController::class, 'store'])->middleware('throttle:volunteer-submission');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::patch('/me/profile', [AuthController::class, 'updateProfile']);
    Route::get('/me/volunteers', [VolunteerController::class, 'mine']);
    Route::post('/me/volunteers', [VolunteerController::class, 'respond'])->middleware('throttle:volunteer-submission');
    Route::put('/me/demo-card', [FundraisingController::class, 'bindDemoCard'])->middleware('throttle:demo-card-binding');
    Route::post('/fundraising/donations', [FundraisingController::class, 'donate'])
        ->middleware('throttle:fundraising-donation');
    Route::get('/me/district', [DistrictController::class, 'profile']);
    Route::patch('/me/district', [DistrictController::class, 'setProfileDistrict']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/email/verification-notification', [AuthController::class, 'sendVerificationNotification'])
        ->middleware('throttle:verification');
    Route::post('/me/residency-verification', [AuthController::class, 'verifyResidence'])
        ->middleware(['verified', 'throttle:verification']);
    Route::post('/initiatives/{initiative:slug}/ballots', [InitiativeController::class, 'vote'])
        ->middleware(['verified', 'throttle:vote']);
    Route::get('/me/proposals', [ProposalController::class, 'mine']);
    Route::post('/proposals', [ProposalController::class, 'store'])->middleware('throttle:proposal-submission');
    Route::post('/proposals/drafts', [ProposalController::class, 'storeDraft'])->middleware('throttle:proposal-submission');
    Route::patch('/me/proposals/{proposal}', [ProposalController::class, 'update'])->middleware('throttle:proposal-submission');
    Route::post('/me/proposals/{proposal}/submit', [ProposalController::class, 'submit'])->middleware('throttle:proposal-submission');
    Route::post('/games/geoguessr/rounds', [GameController::class, 'start'])
        ->middleware('throttle:game');
    Route::post('/games/geoguessr/guess', [GameController::class, 'guess'])
        ->middleware('throttle:game');
    Route::post('/games/mini-games/claim', [GameController::class, 'claimMiniGameReward'])
        ->middleware('throttle:game');
    Route::post('/games/bonuses/redeem', [GameController::class, 'redeemBonus'])
        ->middleware('throttle:game');

    Route::middleware('can:moderate')->prefix('moderation')->group(function () {
        Route::get('/districts', [DistrictController::class, 'manageIndex']);
        Route::get('/proposals', [ModerationController::class, 'proposals']);
        Route::patch('/proposals/{proposal}/review', [ModerationController::class, 'reviewProposal']);
        Route::get('/volunteers', [ModerationController::class, 'volunteers']);
        Route::patch('/volunteers/{signup}/review', [ModerationController::class, 'reviewVolunteer']);
        Route::get('/initiatives/{initiative:slug}/ballots', [ModerationController::class, 'ballots']);
        Route::post('/districts', [DistrictController::class, 'store']);
        Route::patch('/districts/{district}', [DistrictController::class, 'update']);
    });
});

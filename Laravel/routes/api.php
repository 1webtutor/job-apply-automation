<?php

use App\Http\Controllers\Api\V1\ActivityController;
use App\Http\Controllers\Api\V1\AiProviderController;
use App\Http\Controllers\Api\V1\AnswerController;
use App\Http\Controllers\Api\V1\ApiTokenController;
use App\Http\Controllers\Api\V1\ApplicationController;
use App\Http\Controllers\Api\V1\AutomationController;
use App\Http\Controllers\Api\V1\BillingController;
use App\Http\Controllers\Api\V1\CoverLetterController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\DocumentController;
use App\Http\Controllers\Api\V1\InterviewController;
use App\Http\Controllers\Api\V1\InterviewHelperController;
use App\Http\Controllers\Api\V1\JobController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\PortalController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\BillingWebhookController;
use App\Http\Middleware\RequireStripeWebhookSecret;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/stripe/webhook', [BillingWebhookController::class, 'handleWebhook'])
    ->middleware(RequireStripeWebhookSecret::class)
    ->name('cashier.webhook');

Route::prefix('v1')->name('api.v1.')->middleware(['auth:sanctum', 'verified', 'organization', 'throttle:120,1'])->group(function (): void {
    Route::get('/user', fn (Request $request) => $request->user());
    Route::get('/dashboard', DashboardController::class);

    Route::get('/profile', [ProfileController::class, 'show']);
    Route::put('/profile', [ProfileController::class, 'update']);

    Route::get('/applications', [ApplicationController::class, 'index']);
    Route::post('/applications', [ApplicationController::class, 'store']);
    Route::get('/applications/{application}', [ApplicationController::class, 'show']);
    Route::put('/applications/{application}', [ApplicationController::class, 'update']);
    Route::delete('/applications/{application}', [ApplicationController::class, 'destroy']);

    Route::get('/jobs', [JobController::class, 'index']);
    Route::post('/jobs', [JobController::class, 'store']);
    Route::get('/jobs/{job}', [JobController::class, 'show']);
    Route::put('/jobs/{job}', [JobController::class, 'update']);
    Route::get('/jobs/{job}/match', [JobController::class, 'match']);
    Route::delete('/jobs/{job}', [JobController::class, 'destroy']);

    Route::get('/documents', [DocumentController::class, 'index']);
    Route::post('/documents', [DocumentController::class, 'store']);
    Route::get('/documents/{document}/download', [DocumentController::class, 'download'])
        ->name('documents.download');
    Route::delete('/documents/{document}', [DocumentController::class, 'destroy']);

    Route::get('/answers', [AnswerController::class, 'index']);
    Route::post('/answers/suggest', [AnswerController::class, 'suggest']);
    Route::post('/answers', [AnswerController::class, 'store']);
    Route::put('/answers/{answer}', [AnswerController::class, 'update']);
    Route::patch('/answers/{answer}/review', [AnswerController::class, 'review']);
    Route::delete('/answers/{answer}', [AnswerController::class, 'destroy']);

    Route::get('/cover-letters', [CoverLetterController::class, 'index']);
    Route::post('/cover-letters', [CoverLetterController::class, 'store']);
    Route::put('/cover-letters/{template}', [CoverLetterController::class, 'update']);
    Route::delete('/cover-letters/{template}', [CoverLetterController::class, 'destroy']);

    Route::get('/interviews', [InterviewController::class, 'index']);
    Route::post('/interviews', [InterviewController::class, 'store']);
    Route::delete('/interviews/{interview}', [InterviewController::class, 'destroy']);

    Route::get('/activities', [ActivityController::class, 'index']);
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::patch('/notifications/read-all', [NotificationController::class, 'readAll']);
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'read']);
    Route::get('/portal-adapters', [PortalController::class, 'index']);
    Route::get('/tokens', [ApiTokenController::class, 'index']);
    Route::post('/tokens', [ApiTokenController::class, 'store']);
    Route::delete('/tokens/{token}', [ApiTokenController::class, 'destroy']);
    Route::get('/ai-providers', [AiProviderController::class, 'index']);
    Route::put('/ai-providers/{providerKey}', [AiProviderController::class, 'update']);
    Route::get('/billing/plans', [BillingController::class, 'plans']);
    Route::get('/billing/subscription', [BillingController::class, 'subscription']);
    Route::post('/billing/checkout', [BillingController::class, 'checkout']);
    Route::post('/billing/cancel', [BillingController::class, 'cancel']);

    Route::get('/automation/rules', [AutomationController::class, 'rules']);
    Route::put('/automation/rules', [AutomationController::class, 'updateRules']);
    Route::get('/automation/runs', [AutomationController::class, 'index']);
    Route::post('/automation/runs', [AutomationController::class, 'store']);
    Route::get('/automation/runs/pending', [AutomationController::class, 'claimPending']);
    Route::patch('/automation/runs/{run}', [AutomationController::class, 'update']);
    Route::post('/automation/runs/{run}/approve', [AutomationController::class, 'approve']);
    Route::post('/automation/answers/resolve', [AutomationController::class, 'resolveQuestions']);
    Route::post('/automation/load-external', [AutomationController::class, 'loadExternal']);
    Route::post('/automation/bulk', [AutomationController::class, 'bulkQueue']);
    Route::get('/automation/applied-sites', [AutomationController::class, 'appliedSites']);

    Route::get('/interview-helper/sessions', [InterviewHelperController::class, 'index']);
    Route::post('/interview-helper/sessions', [InterviewHelperController::class, 'store']);
    Route::get('/interview-helper/sessions/{session}', [InterviewHelperController::class, 'show']);
    Route::post('/interview-helper/sessions/{session}/ask', [InterviewHelperController::class, 'ask']);
    Route::post('/interview-helper/sessions/{session}/end', [InterviewHelperController::class, 'end']);
});

<?php

use App\Http\Controllers\Auth\SocialAuthController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicPageController;
use App\Http\Controllers\WorkspaceController;
use App\Services\Dashboard\DashboardService;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');
Route::get('/blog/{slug}', [PublicPageController::class, 'post'])->name('blog.post');
foreach (['features', 'pricing', 'faq', 'blog', 'contact', 'about', 'privacy', 'terms', 'cookies', 'refunds'] as $page) {
    Route::get('/'.$page, [PublicPageController::class, 'show'])
        ->defaults('page', $page)
        ->name('public.'.$page);
}
Route::post('/contact', [PublicPageController::class, 'contact'])
    ->middleware('throttle:5,1')
    ->name('contact.submit');
Route::get('/billing/success', fn () => redirect()->route('dashboard')->with('status', 'Subscription setup completed.'))
    ->middleware(['auth', 'verified'])
    ->name('billing.success');

Route::middleware('guest')->group(function (): void {
    Route::get('/auth/google/redirect', [SocialAuthController::class, 'redirect'])->name('google.redirect');
    Route::get('/auth/google/callback', [SocialAuthController::class, 'callback'])->name('google.callback');
});

Route::middleware(['auth', 'verified', 'organization'])->group(function (): void {
    Route::get('/dashboard', function (DashboardService $dashboard) {
        return view('dashboard', ['stats' => $dashboard->summary()]);
    })->name('dashboard');

    Route::get('/{page}', [WorkspaceController::class, 'index'])
        ->whereIn('page', ['jobs', 'applications', 'automation', 'interview-helper', 'activities', 'resumes', 'answer-library', 'candidate-profile', 'settings', 'logs'])
        ->name('workspace.page');
    Route::post('/automation/rules', [WorkspaceController::class, 'updateAutomationRules'])->name('workspace.automation.rules');
    Route::post('/automation/runs', [WorkspaceController::class, 'queueAutomationRun'])->name('workspace.automation.queue');
    Route::post('/automation/load-external', [WorkspaceController::class, 'loadExternalAutomationForm'])->name('workspace.automation.load_external');
    Route::post('/automation/bulk', [WorkspaceController::class, 'bulkQueueAutomation'])->name('workspace.automation.bulk');
    Route::post('/automation/runs/{run}/approve', [WorkspaceController::class, 'approveAutomationRun'])->name('workspace.automation.approve');
    Route::post('/jobs', [WorkspaceController::class, 'storeJob'])->name('workspace.jobs.store');
    Route::post('/applications', [WorkspaceController::class, 'storeApplication'])->name('workspace.applications.store');
    Route::get('/applications/{application}', [WorkspaceController::class, 'showApplication'])->name('workspace.applications.show');
    Route::patch('/applications/{application}/status', [WorkspaceController::class, 'updateStatus'])
        ->name('workspace.applications.status');
    Route::post('/resumes', [WorkspaceController::class, 'uploadDocument'])->name('workspace.documents.store');
    Route::get('/documents/{document}/download', [WorkspaceController::class, 'download'])
        ->name('workspace.documents.download');
    Route::post('/answer-library', [WorkspaceController::class, 'storeAnswer'])->name('workspace.answers.store');
    Route::patch('/answer-library/{answer}/review', [WorkspaceController::class, 'reviewAnswer'])
        ->name('workspace.answers.review');
    Route::put('/candidate-profile', [WorkspaceController::class, 'updateProfile'])
        ->name('workspace.profile.update');
    Route::post('/api-tokens', [WorkspaceController::class, 'createApiToken'])->name('workspace.tokens.store');
    Route::delete('/api-tokens/{token}', [WorkspaceController::class, 'revokeApiToken'])
        ->name('workspace.tokens.destroy');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

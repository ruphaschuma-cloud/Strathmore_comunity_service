<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LeaderController;
use App\Http\Controllers\MembershipController;
use App\Http\Controllers\MpesaController;
use App\Http\Controllers\Staff\PaymentSettingsController;
use App\Http\Controllers\NoticeController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\Staff\ReminderController;
use App\Http\Controllers\Staff\ReportController;
use App\Http\Controllers\Staff\UserAdminController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\Staff\StaffController;
use App\Http\Middleware\RequireRole;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicController::class, 'landing'])->name('home');
Route::get('/activities', [PublicController::class, 'index'])->name('activities.index');
Route::get('/activities/{activity}', [PublicController::class, 'show'])->name('activities.show');
Route::get('/projects/{project}', [PublicController::class, 'project'])->name('projects.show');

// Safaricom calls this without a browser session, so the web middleware (including CSRF) is skipped.
Route::post('/pay/callback/{token}', [MpesaController::class, 'callback'])->withoutMiddleware('web')->name('pay.callback');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:8,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'form'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/notices/read', [DashboardController::class, 'readNotices'])->name('notices.read');
    Route::get('/notices', [NoticeController::class, 'index'])->name('notices');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
    Route::get('/profile/activities', [ProfileController::class, 'activities'])->name('profile.activities');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');
    Route::get('/membership', [MembershipController::class, 'show'])->name('membership');
    Route::post('/membership', [MembershipController::class, 'submit'])->name('membership.submit');
    Route::post('/membership/pay', [MpesaController::class, 'pay'])->middleware('throttle:6,1')->name('membership.pay');
    Route::get('/membership/pay/{mpesaRequest}/status', [MpesaController::class, 'status'])->name('membership.pay.status');
    Route::post('/activities/{activity}/register', [RegistrationController::class, 'store'])->name('activities.register');
    Route::delete('/activities/{activity}/register', [RegistrationController::class, 'destroy'])->name('activities.unregister');

    Route::middleware(RequireRole::class.':leader')->prefix('leader')->group(function () {
        Route::get('/', [LeaderController::class, 'index'])->name('leader.index');
        Route::get('/{activity}', [LeaderController::class, 'show'])->name('leader.show');
        Route::post('/{activity}', [LeaderController::class, 'save'])->name('leader.save');
        Route::post('/{activity}/announce', [LeaderController::class, 'announce'])->middleware('throttle:20,1')->name('leader.announce');
        Route::delete('/{activity}/announce/{announcement}', [LeaderController::class, 'removeAnnouncement'])->name('leader.announce.remove');
    });

    Route::middleware(RequireRole::class.':staff')->prefix('staff')->name('staff.')->group(function () {
        Route::get('/', [StaffController::class, 'dashboard'])->name('dashboard');
        Route::get('/activities', [StaffController::class, 'activities'])->name('activities');
        Route::get('/activities/new', [StaffController::class, 'createActivity'])->name('activities.create');
        Route::post('/activities', [StaffController::class, 'storeActivity'])->name('activities.store');
        Route::get('/activities/{activity}/edit', [StaffController::class, 'editActivity'])->name('activities.edit');
        Route::put('/activities/{activity}', [StaffController::class, 'updateActivity'])->name('activities.update');
        Route::get('/activities/{activity}/roster', [StaffController::class, 'roster'])->name('activities.roster');
        Route::get('/projects', [StaffController::class, 'projects'])->name('projects');
        Route::post('/projects', [StaffController::class, 'storeProject'])->name('projects.store');
        Route::put('/projects/{project}', [StaffController::class, 'updateProject'])->name('projects.update');
        Route::post('/activities/{activity}/status', [StaffController::class, 'setStatus'])->name('activities.status');
        Route::post('/activities/{activity}/feature', [StaffController::class, 'feature'])->name('activities.feature');
        Route::post('/activities/{activity}/leaders', [StaffController::class, 'addLeader'])->name('activities.leaders.add');
        Route::delete('/activities/{activity}/leaders/{leadership}', [StaffController::class, 'removeLeader'])->name('activities.leaders.remove');
        Route::post('/activities/{activity}/allocate', [StaffController::class, 'allocate'])->name('activities.allocate');
        Route::get('/reviews', [StaffController::class, 'reviews'])->name('reviews');
        Route::post('/reviews/{participation}', [StaffController::class, 'reviewService'])->name('reviews.decide');
        Route::get('/partners', [StaffController::class, 'partners'])->name('partners');
        Route::post('/partners', [StaffController::class, 'storePartner'])->name('partners.store');

        Route::get('/reports', [ReportController::class, 'index'])->name('reports');
        Route::post('/reminders', [ReminderController::class, 'send'])->name('reminders');

        Route::middleware(RequireRole::class.':payments')->group(function () {
            Route::get('/payments', [StaffController::class, 'payments'])->name('payments');
            Route::post('/payments/{payment}', [StaffController::class, 'reviewPayment'])->name('payments.decide');
            Route::get('/payments/{payment}/evidence', [StaffController::class, 'evidence'])->name('payments.evidence');
        });
        Route::middleware(RequireRole::class.':admin')->group(function () {
            Route::get('/users', [UserAdminController::class, 'index'])->name('users');
            Route::get('/users/new', [UserAdminController::class, 'create'])->name('users.create');
            Route::post('/users', [UserAdminController::class, 'store'])->name('users.store');
            Route::get('/users/{user}/edit', [UserAdminController::class, 'edit'])->name('users.edit');
            Route::put('/users/{user}', [UserAdminController::class, 'update'])->name('users.update');
            Route::post('/users/{user}/suspend', [UserAdminController::class, 'suspend'])->name('users.suspend');
            Route::post('/users/{user}/restore', [UserAdminController::class, 'restore'])->name('users.restore');
            Route::get('/periods', [StaffController::class, 'periods'])->name('periods');
            Route::post('/periods', [StaffController::class, 'storePeriod'])->name('periods.store');
            Route::get('/payment-settings', [PaymentSettingsController::class, 'edit'])->name('payment.settings');
            Route::put('/payment-settings', [PaymentSettingsController::class, 'update'])->name('payment.settings.update');
            Route::post('/payment-settings/token', [PaymentSettingsController::class, 'newToken'])->name('payment.settings.token');
        });
    });
});

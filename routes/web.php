<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DonationController as AdminDonationController;
use App\Http\Controllers\Admin\ManualPaymentController;
use App\Http\Controllers\Admin\MemberApplicationController;
use App\Http\Controllers\Admin\NewsPostController as AdminNewsPostController;
use App\Http\Controllers\Admin\OperationsController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\ProgramCategoryController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\UserPasswordResetController;
use App\Http\Controllers\Admin\UserPermissionController;
use App\Http\Controllers\Admin\UserRoleController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DonationController;
use App\Http\Controllers\DonationHistoryController;
use App\Http\Controllers\DonationOutcomeController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InformationController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MemberDashboardController;
use App\Http\Controllers\MemberDonationController;
use App\Http\Controllers\MembershipApplicationController;
use App\Http\Controllers\MembershipStatusController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\PaymentCallbackController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProgramController;
use App\Http\Controllers\ProgramDonationController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\TexonWebhookController;
use App\Http\Middleware\EnsureEligibleAccount;
use App\Http\Middleware\RedirectIfPasswordChangeRequired;
use Illuminate\Support\Facades\Route;

Route::get('locale/{locale}', [LocaleController::class, 'update'])->name('locale.update');

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

// Public routes
Route::get('/', HomeController::class)->name('home');
Route::get('/programs', [ProgramController::class, 'index'])->name('programs.index');
Route::get('/programs/{program:slug}', [ProgramController::class, 'show'])->name('programs.show');
Route::post('/program-donations', [ProgramDonationController::class, 'store'])
    ->middleware('throttle:public-donation')->name('programs.donate');
Route::get('/about', AboutController::class)->name('about');
Route::get('/information/{slug}', InformationController::class)->name('information');
Route::get('/news', [NewsController::class, 'index'])->name('news.index');
Route::get('/news/{newsPost:slug}', [NewsController::class, 'show'])->name('news.show');
Route::get('/contact', [ContactController::class, 'show'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])
    ->middleware('throttle:contact-message')
    ->name('contact.store');
Route::get('/donate', [DonationController::class, 'create'])->name('donations.create');
Route::post('/donate', [DonationController::class, 'store'])
    ->middleware('throttle:public-donation')
    ->name('donations.store');
Route::get('/donate/thank-you/{donation:donation_number}', [DonationController::class, 'success'])->name('donations.success');
Route::post('/donate/quick', [DonationController::class, 'quickStore'])
    ->middleware('throttle:public-donation')
    ->name('donations.quick-store');

Route::get('/donate/outcome/{donation:donation_number}', [DonationOutcomeController::class, 'show'])
    ->middleware('signed')
    ->name('donations.outcome');
Route::post('/donate/outcome/{donation:donation_number}/retry', [DonationOutcomeController::class, 'retry'])
    ->middleware(['signed', 'throttle:public-donation'])
    ->name('donations.retry');
Route::get('/donate/payment/{transaction:merchant_invoice_number}/callback', [PaymentCallbackController::class, 'handle'])
    ->middleware('throttle:60,1')
    ->name('donations.payment.callback');

Route::post('/payments/texon/webhook', TexonWebhookController::class)
    ->withoutMiddleware([EnsureEligibleAccount::class, RedirectIfPasswordChangeRequired::class])
    ->name('payments.webhook');

Route::get('/become-a-member', [MembershipApplicationController::class, 'create'])->name('membership.create');
Route::post('/become-a-member', [MembershipApplicationController::class, 'store'])
    ->middleware('throttle:membership-application')
    ->name('membership.store');
Route::get('/become-a-member/success/{applicationNumber}', [MembershipApplicationController::class, 'success'])->name('membership.success');

Route::get('/membership-status', [MembershipStatusController::class, 'show'])->name('membership.status');
Route::post('/membership-status', [MembershipStatusController::class, 'check'])
    ->middleware('throttle:membership-status')
    ->name('membership.status.check');

// Guest authentication routes
require __DIR__.'/auth.php';

// Authenticated member routes
Route::middleware('auth')->group(function () {
    Route::get('/dashboard/programs', [ProgramController::class, 'index'])->name('dashboard.programs.index');
    Route::get('/dashboard/programs/{program:slug}', [ProgramController::class, 'show'])->name('dashboard.programs.show');
    Route::get('/dashboard', MemberDashboardController::class)->name('dashboard');

    Route::get('/dashboard/donate', [MemberDonationController::class, 'create'])->name('dashboard.donate');
    Route::post('/dashboard/donate', [MemberDonationController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('dashboard.donate.store');

    Route::get('/dashboard/donations', [DonationHistoryController::class, 'index'])->name('dashboard.donations');
    Route::get('/dashboard/donations/statement', [DonationHistoryController::class, 'statement'])->name('dashboard.donations.statement');
    Route::get('/dashboard/donations/{donation:donation_number}', [DonationHistoryController::class, 'show'])->name('dashboard.donations.show');
    Route::post('/dashboard/donations/{donation:donation_number}/retry', [DonationHistoryController::class, 'retry'])
        ->middleware('throttle:10,1')
        ->name('dashboard.donations.retry');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->middleware('throttle:10,1')->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->middleware('throttle:10,1')->name('profile.destroy');
});

// Administration routes
Route::middleware(['auth', 'can:dashboard.view'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('program-categories', ProgramCategoryController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('programs', App\Http\Controllers\Admin\ProgramController::class)->except(['show', 'destroy']);
    Route::post('/programs/{program}/archive', [App\Http\Controllers\Admin\ProgramController::class, 'archive'])->name('programs.archive');
    Route::get('/contact-messages', [OperationsController::class, 'messages'])->name('contact-messages.index');
    Route::get('/contact-messages/{contactMessage}', [OperationsController::class, 'message'])->name('contact-messages.show');
    Route::patch('/contact-messages/{contactMessage}', [OperationsController::class, 'updateMessage'])->name('contact-messages.update');
    Route::get('/settings', [OperationsController::class, 'settings'])->name('settings.edit');
    Route::put('/settings', [OperationsController::class, 'updateSettings'])->name('settings.update');
    Route::get('/audit-logs', [OperationsController::class, 'audit'])->name('audit-logs.index');
    Route::get('/', AdminDashboardController::class)->name('dashboard');

    Route::get('/member-applications', [MemberApplicationController::class, 'index'])
        ->name('member-applications.index');
    Route::get('/member-applications/{memberApplication}', [MemberApplicationController::class, 'show'])
        ->name('member-applications.show');
    Route::post('/member-applications/{memberApplication}/notes', [MemberApplicationController::class, 'addNote'])
        ->name('member-applications.notes.store');
    Route::post('/member-applications/{memberApplication}/approve', [MemberApplicationController::class, 'approve'])
        ->name('member-applications.approve');
    Route::post('/member-applications/{memberApplication}/reject', [MemberApplicationController::class, 'reject'])
        ->name('member-applications.reject');

    Route::get('/users/reset-password', [UserPasswordResetController::class, 'create'])
        ->name('users.reset-password.create');
    Route::post('/users/reset-password', [UserPasswordResetController::class, 'store'])
        ->name('users.reset-password.store');

    Route::get('/donate', [MemberDonationController::class, 'create'])->name('donate');
    Route::post('/donate', [MemberDonationController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('donate.store');

    Route::get('/manual-payments/create', [ManualPaymentController::class, 'create'])->name('manual-payments.create');
    Route::post('/manual-payments', [ManualPaymentController::class, 'store'])
        ->middleware('throttle:60,1')
        ->name('manual-payments.store');
    Route::post('/manual-payments/{donation:donation_number}/cancel', [ManualPaymentController::class, 'cancel'])
        ->name('manual-payments.cancel');

    Route::get('/donations', [AdminDonationController::class, 'index'])->name('donations.index');
    Route::get('/donations/{donation:donation_number}', [AdminDonationController::class, 'show'])->name('donations.show');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [UserController::class, 'show'])->whereNumber('user')->name('users.show');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->whereNumber('user')->name('users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])->whereNumber('user')->name('users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->whereNumber('user')->name('users.destroy');

    Route::get('/users/{user}/roles', [UserRoleController::class, 'edit'])->name('users.roles.edit');
    Route::put('/users/{user}/roles', [UserRoleController::class, 'update'])->name('users.roles.update');

    Route::get('/users/{user}/permissions', [UserPermissionController::class, 'edit'])->name('users.permissions.edit');
    Route::put('/users/{user}/permissions', [UserPermissionController::class, 'update'])->name('users.permissions.update');

    Route::resource('roles', RoleController::class)->except(['show']);
    Route::resource('permissions', PermissionController::class)->only(['index', 'create', 'store', 'edit', 'update']);

    Route::get('/news', [AdminNewsPostController::class, 'index'])->name('news.index');
    Route::get('/news/create', [AdminNewsPostController::class, 'create'])->name('news.create');
    Route::post('/news', [AdminNewsPostController::class, 'store'])->name('news.store');
    Route::get('/news/{newsPost}', [AdminNewsPostController::class, 'show'])->name('news.show');
    Route::get('/news/{newsPost}/edit', [AdminNewsPostController::class, 'edit'])->name('news.edit');
    Route::put('/news/{newsPost}', [AdminNewsPostController::class, 'update'])->name('news.update');
    Route::get('/news/{newsPost}/preview', [AdminNewsPostController::class, 'preview'])->name('news.preview');
    Route::post('/news/{newsPost}/submit', [AdminNewsPostController::class, 'submit'])->name('news.submit');
    Route::post('/news/{newsPost}/approve', [AdminNewsPostController::class, 'approve'])->name('news.approve');
    Route::post('/news/{newsPost}/reject', [AdminNewsPostController::class, 'reject'])->name('news.reject');
    Route::post('/news/{newsPost}/publish', [AdminNewsPostController::class, 'publish'])->name('news.publish');
    Route::post('/news/{newsPost}/archive', [AdminNewsPostController::class, 'archive'])->name('news.archive');
});

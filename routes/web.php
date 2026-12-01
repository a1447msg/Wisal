<?php

use App\Http\Controllers\Admin\ExportController;
use App\Http\Controllers\Admin\LocaleController;
use App\Http\Controllers\Auth\SetPasswordController;
use App\Http\Controllers\Site\FormSubmissionController;
use App\Http\Controllers\Site\ListingController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\PreviewController;
use App\Http\Controllers\Site\PrivateMediaController;
use App\Http\Controllers\Site\RegistrationController;
use App\Http\Controllers\Site\SeoController;
use Illuminate\Support\Facades\Route;

// Language-neutral entry: remembered choice, else Arabic (default).
Route::get('/', function () {
    $locale = request()->cookie('wisal_locale');

    return redirect('/' . (in_array($locale, config('wisal.locales'), true) ? $locale : config('wisal.default_locale')), 302);
});

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

// Admin helpers (outside Filament routing, still authenticated & authorized per request)
Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/admin-locale/{locale}', LocaleController::class)->whereIn('locale', ['ar', 'en'])->name('admin.locale');
    Route::get('/admin-export/registrations', [ExportController::class, 'registrations'])->name('admin.export.registrations');
    Route::get('/admin-export/beneficiaries', [ExportController::class, 'beneficiaries'])->name('admin.export.beneficiaries');
    Route::get('/admin-export/interests', [ExportController::class, 'interests'])->name('admin.export.interests');
    Route::get('/admin-export/report', [ExportController::class, 'report'])->name('admin.export.report');
    Route::get('/preview/page/{page}', [PreviewController::class, 'page'])->middleware('signed')->name('preview.page');
    Route::get('/preview/{type}/{id}', [PreviewController::class, 'offering'])->middleware('signed')->whereIn('type', ['program', 'event', 'post'])->name('preview.offering');
    Route::get('/media/private/{media}', PrivateMediaController::class)->middleware('signed')->name('media.private');
});

// Invitation / set password (single-use, expiring token)
Route::get('/account/set-password/{token}', [SetPasswordController::class, 'show'])->name('password.set');
Route::post('/account/set-password', [SetPasswordController::class, 'store'])->middleware('throttle:10,1')->name('password.set.store');

Route::prefix('{locale}')->whereIn('locale', ['ar', 'en'])->middleware('locale')->group(function () {
    Route::get('/', [PageController::class, 'home'])->name('home');

    Route::get('/programs', [ListingController::class, 'programs'])->name('programs.index');
    Route::get('/programs/{slug}', [ListingController::class, 'program'])->name('programs.show');
    Route::post('/programs/{slug}/register', [RegistrationController::class, 'program'])->middleware('throttle:public-forms')->name('programs.register');

    Route::get('/events', [ListingController::class, 'events'])->name('events.index');
    Route::get('/events/{slug}', [ListingController::class, 'event'])->name('events.show');
    Route::post('/events/{slug}/register', [RegistrationController::class, 'event'])->middleware('throttle:public-forms')->name('events.register');

    Route::get('/news', [ListingController::class, 'news'])->name('news.index');
    Route::get('/news/{slug}', [ListingController::class, 'post'])->name('news.show');

    Route::get('/registration/received', [RegistrationController::class, 'received'])->name('registration.received');

    Route::post('/contact', [FormSubmissionController::class, 'contact'])->middleware('throttle:public-forms')->name('contact.submit');
    Route::post('/interest/{type}', [FormSubmissionController::class, 'interest'])->whereIn('type', ['volunteer', 'partnership'])->middleware('throttle:public-forms')->name('interest.submit');

    Route::get('/{path}', [PageController::class, 'show'])->where('path', '[a-z0-9\-]+(/[a-z0-9\-]+)*')->name('page');
});

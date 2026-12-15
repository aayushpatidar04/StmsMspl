<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Masters;
use App\Http\Controllers\AlertController;
use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EngineerPortalController;
use App\Http\Controllers\EscalationController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\FsrController;
use App\Http\Controllers\PendingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicRequestController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TicketActionController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\WhatsAppWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'request.create'));

/* ----------------------------------------------------------- Public (no login) */
Route::get('/service-request', [PublicRequestController::class, 'create'])->name('request.create');
Route::post('/service-request', [PublicRequestController::class, 'store'])->middleware('throttle:public-request')->name('request.store');
Route::get('/service-request/submitted', [PublicRequestController::class, 'thanks'])->name('request.thanks');
Route::get('/sales-request', [PublicRequestController::class, 'createSales'])->name('sales.request.create');
Route::post('/sales-request', [PublicRequestController::class, 'storeSales'])->middleware('throttle:public-request')->name('sales.request.store');

/* ----------------------------------------------------------- Engineer secure link (no login, OTP verified) */
Route::prefix('e/{token}')->name('engineer.')->middleware('throttle:engineer')->controller(EngineerPortalController::class)->group(function () {
    Route::get('/', 'show')->name('show');
    Route::post('/otp/send', 'sendOtp')->name('otp.send');
    Route::post('/otp/verify', 'verifyOtp')->name('otp.verify');
    Route::post('/accept', 'accept')->name('accept');
    Route::post('/decline', 'decline')->name('decline');
    Route::post('/travel', 'travel')->name('travel');
    Route::post('/start', 'start')->name('start');
    Route::post('/update', 'update')->name('update');
    Route::post('/support', 'support')->name('support');
    Route::post('/end', 'end')->name('end');
    Route::post('/fsr', 'uploadFsr')->name('fsr.upload');
    Route::post('/fsr/{fsr}/remove', 'removeFsr')->name('fsr.remove');
    Route::post('/submit', 'submit')->name('submit');
    Route::get('/file/{kind}/{id}', 'file')->name('file');
});

/* ----------------------------------------------------------- WhatsApp delivery status webhook */
Route::get('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'verify']);
Route::post('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'handle'])->middleware('throttle:300,1');

/* ----------------------------------------------------------- Authentication */
Route::middleware('guest')->group(function () {
Route::get('/login', [LoginController::class, 'show'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:login');
Route::get('/forgot-password', [ForgotPasswordController::class, 'show'])->name('password.request');
Route::post('/forgot-password', [ForgotPasswordController::class, 'send'])->middleware('throttle:6,1')->name('password.email');
Route::get('/reset-password/{token}', [ResetPasswordController::class, 'show'])->name('password.reset');
Route::post('/reset-password', [ResetPasswordController::class, 'reset'])->name('password.update');
});
Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

/* ----------------------------------------------------------- Internal application */
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('can:dashboard.view')->name('dashboard');
    Route::get('/alerts', [AlertController::class, 'index'])->name('alerts.index');
    Route::post('/alerts/read-all', [AlertController::class, 'readAll'])->name('alerts.readAll');
    Route::get('/alerts/{alert}', [AlertController::class, 'open'])->name('alerts.open');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');

    // Tickets
    Route::middleware('can:tickets.view')->group(function () {
        Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
        Route::get('/tickets/export', [TicketController::class, 'export'])->name('tickets.export');
        Route::get('/tickets/create', [TicketController::class, 'create'])->middleware('can:tickets.create')->name('tickets.create');
        Route::post('/tickets', [TicketController::class, 'store'])->middleware('can:tickets.create')->name('tickets.store');
        Route::get('/tickets/duplicates', [TicketController::class, 'duplicates'])->name('tickets.duplicates');
        Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
        Route::get('/tickets/{ticket}/print', [TicketController::class, 'print'])->name('tickets.print');
    });

    Route::prefix('tickets/{ticket}')->name('tickets.')->controller(TicketActionController::class)->group(function () {
        Route::post('/acknowledge', 'acknowledge')->middleware('can:tickets.acknowledge')->name('acknowledge');
        Route::post('/communication', 'communication')->middleware('can:tickets.update')->name('communication');
        Route::post('/attachments', 'attach')->middleware('can:tickets.update')->name('attach');
        Route::put('/details', 'updateDetails')->middleware('can:tickets.update')->name('details');
        Route::post('/assign', 'assign')->middleware('can:tickets.assign')->name('assign');
        Route::post('/link', 'regenerateLink')->middleware('can:tickets.assign')->name('link');
        Route::post('/pending', 'pending')->middleware('can:tickets.update')->name('pending');
        Route::post('/remote-resolve', 'remoteResolve')->middleware('can:tickets.close')->name('remote');
        Route::post('/confirmation', 'confirmation')->middleware('can:tickets.close')->name('confirmation');
        Route::post('/close', 'close')->middleware('can:tickets.close')->name('close');
        Route::post('/reopen', 'reopen')->middleware('can:tickets.reopen')->name('reopen');
        Route::post('/cancel', 'cancel')->middleware('can:tickets.cancel')->name('cancel');
        Route::post('/correct-time', 'correctTime')->middleware('can:tickets.correct_time')->name('correctTime');
    });

    Route::get('/assignments', [AssignmentController::class, 'index'])->middleware('can:tickets.assign')->name('assignments.index');
    Route::get('/pending', [PendingController::class, 'index'])->middleware('can:tickets.view')->name('pending.index');
    Route::get('/escalations', [EscalationController::class, 'index'])->middleware('can:escalations.view')->name('escalations.index');

    Route::get('/fsr', [FsrController::class, 'index'])->middleware('can:tickets.view')->name('fsr.index');
    Route::post('/fsr/visits/{visit}/verify', [FsrController::class, 'verify'])->middleware('can:fsr.verify')->name('fsr.verify');
    Route::post('/fsr/visits/{visit}/reject', [FsrController::class, 'reject'])->middleware('can:fsr.verify')->name('fsr.reject');

    Route::get('/files/attachment/{attachment}', [FileController::class, 'attachment'])->name('files.attachment');
    Route::get('/files/fsr/{fsr}', [FileController::class, 'fsr'])->name('files.fsr');
    Route::get('/files/confirmation/{ticket}', [FileController::class, 'confirmation'])->name('files.confirmation');

    Route::middleware('can:reports.view')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/{report}', [ReportController::class, 'show'])->name('reports.show');
    });

    // Masters
    Route::prefix('masters')->name('masters.')->middleware('can:masters.manage')->group(function () {
        Route::resource('branches', Masters\BranchController::class)->except(['show', 'destroy']);
        Route::resource('engineers', Masters\EngineerController::class)->except(['show', 'destroy']);
        Route::resource('salespersons', Masters\SalespersonController::class)->except(['show', 'destroy']);
        Route::get('lookups/{type}', [Masters\LookupController::class, 'index'])->name('lookups.index');
        Route::post('lookups/{type}', [Masters\LookupController::class, 'store'])->name('lookups.store');
        Route::put('lookups/item/{lookup}', [Masters\LookupController::class, 'update'])->name('lookups.update');
        Route::resource('holidays', Masters\HolidayController::class)->only(['index', 'store', 'destroy']);
        Route::get('sla', [Masters\SlaController::class, 'index'])->name('sla.index');
        Route::post('sla', [Masters\SlaController::class, 'store'])->name('sla.store');
        Route::delete('sla/{sla}', [Masters\SlaController::class, 'destroy'])->name('sla.destroy');
    });

    // Administration
    Route::prefix('admin')->name('admin.')->middleware('can:admin.manage')->group(function () {
        Route::resource('users', Admin\UserController::class)->except(['show', 'destroy']);
        Route::get('settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [Admin\SettingController::class, 'update'])->name('settings.update');
        Route::post('settings/test/{service}', [Admin\SettingController::class, 'test'])->name('settings.test');
        Route::get('permissions', [Admin\PermissionController::class, 'edit'])->name('permissions.edit');
        Route::put('permissions', [Admin\PermissionController::class, 'update'])->name('permissions.update');
        Route::get('templates', [Admin\TemplateController::class, 'index'])->name('templates.index');
        Route::put('templates', [Admin\TemplateController::class, 'update'])->name('templates.update');
        Route::get('notifications', [Admin\NotificationLogController::class, 'index'])->name('notifications.index');
        Route::post('notifications/{log}/retry', [Admin\NotificationLogController::class, 'retry'])->name('notifications.retry');
        Route::resource('schedules', Admin\SalesScheduleController::class)->except(['show']);
        Route::post('schedules/{schedule}/send', [Admin\SalesScheduleController::class, 'sendNow'])->name('schedules.send');
        Route::get('logs/{type}', [Admin\LogController::class, 'index'])->name('logs.index');
        Route::get('backups', [Admin\BackupController::class, 'index'])->name('backups.index');
        Route::post('backups', [Admin\BackupController::class, 'run'])->name('backups.run');
        Route::get('backups/download', [Admin\BackupController::class, 'download'])->name('backups.download');
    });
});

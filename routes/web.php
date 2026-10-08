<?php

use App\Http\Controllers\ContactActivityController;
use App\Http\Controllers\ContactAttachmentController;
use App\Http\Controllers\ContactCategoryController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\ContactStatusController;
use App\Http\Controllers\ContactTagController;
use App\Http\Controllers\ContactTagCategoryController;
use App\Http\Controllers\AcquisitionChannelController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmailCampaignController;
use App\Http\Controllers\EmailImageController;
use App\Http\Controllers\EmailUnsubscribeController;
use App\Http\Controllers\EmailTemplateCategoryController;
use App\Http\Controllers\EmailTemplateController;
use App\Http\Controllers\IndividualEmailController;
use App\Http\Controllers\MailingTrackingController;
use App\Http\Controllers\OnlineUserController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\QuoteController;
use App\Http\Controllers\ResendWebhookController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ProspectContactController;
use App\Http\Controllers\TaskCalendarController;
use App\Http\Controllers\TaskTemplateController;
use App\Http\Controllers\WebsiteLeadWebhookController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('login', [AuthController::class, 'loginForm'])->name('login');
Route::post('login', [AuthController::class, 'login'])->name('login.store');
Route::post('logout', [AuthController::class, 'logout'])->name('logout');
Route::post('resend/webhook', ResendWebhookController::class)->name('resend.webhook');
Route::match(['get', 'post'], 'webhooks/website-lead', WebsiteLeadWebhookController::class)
    ->name('webhooks.website-lead');
Route::get('mailing/desuscribirme/{token}', [EmailUnsubscribeController::class, 'show'])->name('mailing.unsubscribe');
Route::post('mailing/desuscribirme/{token}', [EmailUnsubscribeController::class, 'confirm'])->name('mailing.unsubscribe.confirm');
Route::get('mailing/open/{token}.gif', [MailingTrackingController::class, 'open'])->name('mailing.open');
Route::get('mailing/click/{token}', [MailingTrackingController::class, 'click'])->name('mailing.click');
Route::get('mailing/img/{filename}', [EmailImageController::class, 'show'])->where('filename', '[A-Za-z0-9._-]+')->name('mailing.image');

Route::get('db-check', function () {
    try {
        DB::connection()->getPdo();

        return response('DB OK: conexion MySQL activa.');
    } catch (\Throwable $exception) {
        return response('DB ERROR: '.$exception->getMessage(), 500);
    }
})->name('db-check');

Route::middleware(['auth', 'track.activity'])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('reportes/ventas/pdf', [DashboardController::class, 'exportSalesReportPdf'])->name('dashboard.sales-report.pdf');
    Route::get('online-users', [OnlineUserController::class, 'index'])->name('online-users.index');
    Route::post('online-users/offline', [OnlineUserController::class, 'offline'])->name('online-users.offline');
    Route::post('contacts/import', [ContactController::class, 'import'])->name('contacts.import');
    Route::post('contacts/bulk', [ContactController::class, 'bulk'])->name('contacts.bulk');
    Route::get('contacts/recipients', [ContactController::class, 'listRecipients'])->name('contacts.recipients.list');
    Route::patch('contacts/{contact}/quality', [ContactController::class, 'quality'])->name('contacts.quality');
    Route::get('contacts/{contact}/modal/{type}', [ContactController::class, 'modal'])->name('contacts.modal');
    Route::post('contacts/{contact}/prospect-contacts', [ProspectContactController::class, 'store'])->name('contacts.prospect-contacts.store');
    Route::put('prospect-contacts/{prospectContact}', [ProspectContactController::class, 'update'])->name('prospect-contacts.update');
    Route::delete('prospect-contacts/{prospectContact}', [ProspectContactController::class, 'destroy'])->name('prospect-contacts.destroy');
    Route::post('prospect-contacts/{prospectContact}/tasks', [ProspectContactController::class, 'task'])->name('prospect-contacts.tasks.store');
    Route::resource('contacts', ContactController::class);
    Route::post('contacts/{contact}/activities', ContactActivityController::class)->name('contacts.activities.store');
    Route::patch('contact-activities/{contactActivity}/complete', [ContactActivityController::class, 'toggleComplete'])->name('contact-activities.toggle-complete');
    Route::delete('contact-activities/{contactActivity}', [ContactActivityController::class, 'destroy'])->name('contact-activities.destroy');
    Route::post('contacts/{contact}/attachments', [ContactAttachmentController::class, 'store'])->name('contacts.attachments.store');
    Route::post('email-images', [EmailImageController::class, 'store'])->name('email-images.store');
    Route::post('contacts/{contact}/individual-emails', [IndividualEmailController::class, 'store'])->name('contacts.individual-emails.store');
    Route::get('emails-individuales', [IndividualEmailController::class, 'index'])->name('individual-emails.index');
    Route::get('emails-individuales/{individualEmail}', [IndividualEmailController::class, 'show'])->name('individual-emails.show');
    Route::get('contact-attachments/{attachment}/download', [ContactAttachmentController::class, 'download'])->name('contact-attachments.download');
    Route::delete('contact-attachments/{attachment}', [ContactAttachmentController::class, 'destroy'])->name('contact-attachments.destroy');
    Route::get('tareas/calendario', TaskCalendarController::class)->name('task-calendar.index');
    Route::resource('quotes', QuoteController::class);
    Route::patch('quote-installments/{installment}/toggle', [QuoteController::class, 'toggleInstallment'])->name('quote-installments.toggle');
    Route::resource('email-campaigns', EmailCampaignController::class)->parameters([
        'email-campaigns' => 'emailCampaign',
    ]);
    Route::post('email-campaigns/{emailCampaign}/send', [EmailCampaignController::class, 'send'])->name('email-campaigns.send');
    Route::get('email-campaigns/{emailCampaign}/export', [EmailCampaignController::class, 'export'])->name('email-campaigns.export');
    Route::get('mi-firma', [UserController::class, 'signature'])->name('users.signature');
    Route::put('mi-firma', [UserController::class, 'updateSignature'])->name('users.signature.update');

    Route::middleware('admin')->group(function () {
        Route::resource('users', UserController::class)->except(['create', 'show', 'edit']);
        Route::get('contact-statuses/export', [ContactStatusController::class, 'export'])->name('contact-statuses.export');
        Route::resource('contact-statuses', ContactStatusController::class)->except(['create', 'show', 'edit'])->parameters([
            'contact-statuses' => 'contactStatus',
        ]);
        Route::resource('contact-categories', ContactCategoryController::class)->except(['create', 'show', 'edit'])->parameters([
            'contact-categories' => 'contactCategory',
        ]);
        Route::get('contact-tags/export', [ContactTagController::class, 'export'])->name('contact-tags.export');
        Route::resource('contact-tags', ContactTagController::class)->except(['create', 'show', 'edit'])->parameters([
            'contact-tags' => 'contactTag',
        ]);
        Route::resource('contact-tag-categories', ContactTagCategoryController::class)->except(['create', 'show', 'edit'])->parameters([
            'contact-tag-categories' => 'contactTagCategory',
        ]);
        Route::resource('task-templates', TaskTemplateController::class)->except(['create', 'show', 'edit'])->parameters([
            'task-templates' => 'taskTemplate',
        ]);
        Route::resource('acquisition-channels', AcquisitionChannelController::class)->except(['create', 'show', 'edit'])->parameters([
            'acquisition-channels' => 'acquisitionChannel',
        ]);
        Route::resource('products', ProductController::class)->except(['create', 'show', 'edit']);
        Route::resource('email-template-categories', EmailTemplateCategoryController::class)->except(['create', 'show', 'edit'])->parameters([
            'email-template-categories' => 'emailTemplateCategory',
        ]);
        Route::resource('email-templates', EmailTemplateController::class)->except(['create', 'show', 'edit'])->parameters([
            'email-templates' => 'emailTemplate',
        ]);
    });
});

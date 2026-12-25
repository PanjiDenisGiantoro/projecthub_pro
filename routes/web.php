<?php

use App\Http\Controllers\DeployWebhookController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SuperAdmin\PaymentMethodController;
use App\Http\Controllers\SuperAdmin\PromoController;
use App\Http\Controllers\SuperAdmin\PpnRateController;
use App\Http\Controllers\SuperAdmin\SuperAdminController;
use App\Http\Controllers\Web\ActivityLogWebController;
use App\Http\Controllers\Web\AiAssistantWebController;
use App\Http\Controllers\Web\AjaxController;
use App\Http\Controllers\Web\AnalyticsWebController;
use App\Http\Controllers\Web\ApprovalWebController;
use App\Http\Controllers\Web\AuthWebController;
use App\Http\Controllers\Web\BillingWebController;
use App\Http\Controllers\Web\BoardColumnTemplateWebController;
use App\Http\Controllers\Web\BoardColumnWebController;
use App\Http\Controllers\Web\BudgetWebController;
use App\Http\Controllers\Web\ProjectFinanceWebController;
use App\Http\Controllers\Web\CalendarWebController;
use App\Http\Controllers\Web\CampaignWebController;
use App\Http\Controllers\Web\ChatWebController;
use App\Http\Controllers\Web\ClientPortalWebController;
use App\Http\Controllers\Web\ClientWebController;
use App\Http\Controllers\Web\CompanyWebController;
use App\Http\Controllers\Web\CustomFieldDefinitionWebController;
use App\Http\Controllers\Web\DashboardWebController;
use App\Http\Controllers\Web\DirectMessageWebController;
use App\Http\Controllers\Web\ExportWebController;
use App\Http\Controllers\Web\ForumWebController;
use App\Http\Controllers\Web\GithubWebController;
use App\Http\Controllers\Web\GoogleCalendarController;
use App\Http\Controllers\Web\Hris\AbsensiController;
use App\Http\Controllers\Web\Hris\AttendanceApiController;
use App\Http\Controllers\Web\Hris\BonusController;
use App\Http\Controllers\Web\Hris\EmployeeSalaryController;
use App\Http\Controllers\Web\Hris\KasbonController;
use App\Http\Controllers\Web\Hris\LeaveController;
use App\Http\Controllers\Web\Hris\Master\HrisMasterController;
use App\Http\Controllers\Web\Hris\Master\LeaveTypeController;
use App\Http\Controllers\Web\Hris\Master\OvertimeRuleController;
use App\Http\Controllers\Web\Hris\Master\TaxBracketController;
use App\Http\Controllers\Web\Hris\Master\TaxPtkpController;
use App\Http\Controllers\Web\Hris\Master\TaxTerRateController;
use App\Http\Controllers\Web\Hris\OvertimeController;
use App\Http\Controllers\Web\Hris\PayrollController;
use App\Http\Controllers\Web\Hris\PayrollSettingController;
use App\Http\Controllers\Web\Hris\ReimbursementController;
use App\Http\Controllers\Web\InvoiceWebController;
use App\Http\Controllers\Web\KbArticleWebController;
use App\Http\Controllers\Web\MasterDataWebController;
use App\Http\Controllers\Web\MeetingWebController;
use App\Http\Controllers\Web\MilestoneWebController;
use App\Http\Controllers\Web\OrganizationUnitWebController;
use App\Http\Controllers\Web\PermissionWebController;
use App\Http\Controllers\Web\ProfileWebController;
use App\Http\Controllers\Web\ProjectFileWebController;
use App\Http\Controllers\Web\ProjectTemplateWebController;
use App\Http\Controllers\Web\ProjectWebController;
use App\Http\Controllers\Web\PushSubscriptionController;
use App\Http\Controllers\Web\RecurringTaskWebController;
use App\Http\Controllers\Web\RegisterWebController;
use App\Http\Controllers\Web\TeamCardWebController;
use App\Http\Controllers\Web\ReportWebController;
use App\Http\Controllers\Web\RequestWebController;
use App\Http\Controllers\Web\RiskWebController;
use App\Http\Controllers\Web\RoleWebController;
use App\Http\Controllers\Web\SearchWebController;
use App\Http\Controllers\Web\SprintWebController;
use App\Http\Controllers\Web\StructuralLevelWebController;
use App\Http\Controllers\Web\TaskWebController;
use App\Http\Controllers\Web\TaskMemberWebController;
use App\Http\Controllers\Web\TaskChecklistWebController;
use App\Http\Controllers\Web\TaskAttachmentWebController;
use App\Http\Controllers\Web\LabelWebController;
use App\Http\Controllers\Web\ProjectStatusWebController;
use App\Http\Controllers\Web\TeamNotificationWebController;
use App\Http\Controllers\Web\TicketWebController;
use App\Http\Controllers\Web\UserWebController;
use App\Http\Controllers\Web\VerificationController;
use App\Models\Package;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// ─── Deploy Webhook (tanpa auth & CSRF, dilindungi token) ────────────────────
Route::prefix('deploy')->name('deploy.')->group(function () {
    Route::post('/webhook', [DeployWebhookController::class, 'trigger'])->name('webhook');
    Route::get('/log', [DeployWebhookController::class, 'log'])->name('log');
    Route::get('/status', [DeployWebhookController::class, 'status'])->name('status');
});

// ─── Public ───────────────────────────────────────────────────────────────────
Route::get('/', fn() => view('landing', [
    'pricingTiers' => Package::tiers()->active()->orderBy('sort_order')->with('features')->get(),
    'promos'       => \App\Models\Promo::applicable()->whereNull('company_id')->whereNull('code')->orderBy('end_date')->get(),
]))->name('home');
Route::get('/daftar', [RegisterWebController::class, 'show'])->name('register');
Route::post('/daftar', [RegisterWebController::class, 'store'])->name('register.post');
Route::get('/daftar/cek-promo', [RegisterWebController::class, 'checkPromo'])->middleware('throttle:20,1')->name('register.promo');
Route::get('/privacy-policy', fn() => view('legal.privacy-policy'))->name('legal.privacy');
Route::get('/terms-of-service', fn() => view('legal.terms-of-service'))->name('legal.terms');

// Kartu nama digital tim (data: resources/data/team.json)
Route::get('/team/{slug}', [TeamCardWebController::class, 'show'])->name('team.card');
Route::get('/team/{slug}/vcard', [TeamCardWebController::class, 'vcard'])->name('team.vcard');

// ─── Super Admin ─────────────────────────────────────────────────────────────
Route::middleware(['auth', 'check.active', 'verified', 'superadmin'])->prefix('superadmin')->name('superadmin.')->group(function () {
    Route::get('/', [SuperAdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/companies', [SuperAdminController::class, 'companies'])->name('companies');
    Route::get('/users', [SuperAdminController::class, 'users'])->name('users');
    Route::put('/users/{user}/companies', [SuperAdminController::class, 'updateUserCompanies'])->name('users.companies');
    Route::put('/users/{user}/password', [SuperAdminController::class, 'updateUserPassword'])->name('users.password');
    Route::post('/users/{user}/password/restore', [SuperAdminController::class, 'restoreUserPassword'])->name('users.password.restore');
    Route::get('/companies/{company}/storage', [SuperAdminController::class, 'companyStorage'])->name('companies.storage');
    Route::patch('/companies/{company}/toggle', [SuperAdminController::class, 'toggleCompany'])->name('companies.toggle');
    Route::delete('/companies/{company}', [SuperAdminController::class, 'destroyCompany'])->name('companies.destroy');
    Route::get('/registered-users', [SuperAdminController::class, 'registeredUsers'])->name('registered-users');
    Route::post('/registered-users', [SuperAdminController::class, 'storeRegisteredUser'])->name('registered-users.store');
    Route::patch('/registered-users/{user}/lifetime', [SuperAdminController::class, 'updateLifetime'])->name('registered-users.lifetime');

    Route::get('/packages', [SuperAdminController::class, 'packages'])->name('packages');
    Route::post('/packages', [SuperAdminController::class, 'storePackage'])->name('packages.store');
    Route::put('/packages/{package}', [SuperAdminController::class, 'updatePackage'])->name('packages.update');
    Route::patch('/packages/{package}/toggle', [SuperAdminController::class, 'togglePackage'])->name('packages.toggle');
    Route::delete('/packages/{package}', [SuperAdminController::class, 'destroyPackage'])->name('packages.destroy');

    Route::get('/ppn-rates', [PpnRateController::class, 'index'])->name('ppn-rates');
    Route::post('/ppn-rates', [PpnRateController::class, 'store'])->name('ppn-rates.store');
    Route::put('/ppn-rates/{ppnRate}', [PpnRateController::class, 'update'])->name('ppn-rates.update');
    Route::delete('/ppn-rates/{ppnRate}', [PpnRateController::class, 'destroy'])->name('ppn-rates.destroy');

    Route::get('/promos', [PromoController::class, 'index'])->name('promos');
    Route::post('/promos', [PromoController::class, 'store'])->name('promos.store');
    Route::put('/promos/{promo}', [PromoController::class, 'update'])->name('promos.update');
    Route::patch('/promos/{promo}/toggle', [PromoController::class, 'toggle'])->name('promos.toggle');
    Route::delete('/promos/{promo}', [PromoController::class, 'destroy'])->name('promos.destroy');

    Route::get('/custom-package', [\App\Http\Controllers\SuperAdmin\CustomPackageController::class, 'index'])->name('custom-package');
    Route::put('/custom-package', [\App\Http\Controllers\SuperAdmin\CustomPackageController::class, 'update'])->name('custom-package.update');

    Route::get('/payment-methods', [PaymentMethodController::class, 'index'])->name('payment-methods');
    Route::post('/payment-methods', [PaymentMethodController::class, 'store'])->name('payment-methods.store');
    Route::put('/payment-methods/{paymentMethod}', [PaymentMethodController::class, 'update'])->name('payment-methods.update');
    Route::patch('/payment-methods/{paymentMethod}/toggle', [PaymentMethodController::class, 'toggle'])->name('payment-methods.toggle');
    Route::delete('/payment-methods/{paymentMethod}', [PaymentMethodController::class, 'destroy'])->name('payment-methods.destroy');
});

// ─── Auth ────────────────────────────────────────────────────────────────────
Route::get('/login', [AuthWebController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthWebController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthWebController::class, 'logout'])->name('logout');
Route::get('/akun-kadaluarsa', [AuthWebController::class, 'expired'])->name('account.expired');
Route::get('/login/google', [AuthWebController::class, 'redirectToGoogle'])->name('login.google');
Route::get('/login/google/callback', [AuthWebController::class, 'handleGoogleCallback'])->name('login.google.callback');

// ─── Lupa / Reset Password ───────────────────────────────────────────────────
Route::get('/lupa-password', [\App\Http\Controllers\Web\PasswordResetWebController::class, 'showRequest'])->name('password.request');
Route::post('/lupa-password', [\App\Http\Controllers\Web\PasswordResetWebController::class, 'sendLink'])
    ->middleware('throttle:6,1')->name('password.email');
Route::get('/reset-password/{token}', [\App\Http\Controllers\Web\PasswordResetWebController::class, 'showReset'])->name('password.reset');
Route::post('/reset-password', [\App\Http\Controllers\Web\PasswordResetWebController::class, 'reset'])
    ->middleware('throttle:6,1')->name('password.update');

// ─── Verifikasi Email ──────────────────────────────────────────────────────────
Route::middleware('auth')->group(function () {
    Route::get('/email/verify', [VerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{token}', [VerificationController::class, 'verify'])
        ->middleware(['throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [VerificationController::class, 'resend'])
        ->middleware('throttle:6,1')->name('verification.send');
});

// ─── Perpanjangan Langganan (DOKU) ────────────────────────────────────────────
// Sengaja di luar middleware check.active supaya user yang masa aktifnya sudah
// habis tetap bisa membuka halaman ini (tidak logout paksa / redirect loop).
Route::middleware(['auth'])->prefix('billing')->name('billing.')->group(function () {
    Route::get('/renew', [BillingWebController::class, 'renew'])->name('renew');
    Route::get('/history', [BillingWebController::class, 'history'])->name('history');
    Route::get('/history/{order:order_number}/invoice', [BillingWebController::class, 'invoice'])->name('invoice');
    Route::get('/history/{order:order_number}/pay', [BillingWebController::class, 'pay'])->name('pay');
    Route::get('/checkout/{package}', [BillingWebController::class, 'checkoutForm'])->name('checkout.show');
    Route::post('/checkout/{package}', [BillingWebController::class, 'checkout'])->name('checkout');
    Route::post('/custom', [BillingWebController::class, 'customCheckout'])->name('custom');
    Route::get('/finish/{orderNumber?}', [BillingWebController::class, 'finish'])->name('finish');
    Route::get('/status/{order:order_number}', [BillingWebController::class, 'status'])->name('status');
});
Route::post('/billing/notification', [BillingWebController::class, 'notification'])->name('billing.notification');

// ─── Authenticated ────────────────────────────────────────────────────────────
Route::middleware(['auth', 'check.active', 'verified'])->group(function () {

    Route::get('/dashboard', [DashboardWebController::class, 'index'])->name('dashboard');
    Route::get('/dashboard2', [DashboardWebController::class, 'v2'])->name('dashboard.v2');

    // Package switcher
    Route::post('/switch-package', function (Request $request) {
        $pkg = $request->input('package');
        $valid = ['task_management', 'hris'];
        $allowed = array_intersect($valid, auth()->user()->accessiblePackages());
        if (auth()->user()->hasRole('customer')) {
            $allowed = array_diff($allowed, ['hris']);
        }
        if (is_string($pkg) && in_array($pkg, $allowed)) {
            $request->session()->put('active_package', $pkg);
        }

        return redirect()->route('dashboard');
    })->name('switch.package');

    // Profile
    Route::get('/profile', [ProfileWebController::class, 'index'])->name('profile');
    Route::put('/profile', [ProfileWebController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profile/avatar', [ProfileWebController::class, 'updateAvatar'])->name('profile.avatar');
    Route::delete('/profile/avatar', [ProfileWebController::class, 'removeAvatar'])->name('profile.avatar.remove');
    Route::put('/profile/password', [ProfileWebController::class, 'updatePassword'])->name('profile.password');
    Route::put('/profile/email-notifications', [ProfileWebController::class, 'updateEmailNotifications'])->name('profile.email-notifications');

    // Google Calendar (connect terpisah dari login, scope Calendar events)
    Route::get('/google-calendar/connect', [GoogleCalendarController::class, 'connect'])->name('google-calendar.connect');
    Route::get('/google-calendar/callback', [GoogleCalendarController::class, 'callback'])->name('google-calendar.callback');
    Route::delete('/google-calendar/disconnect', [GoogleCalendarController::class, 'disconnect'])->name('google-calendar.disconnect');

    // Projects — 'create project' (punya route literal /projects/create) harus
    // terdaftar SEBELUM 'access projects' (punya wildcard /projects/{project}),
    // supaya "create" tidak ketangkep duluan sebagai {project}.
    Route::middleware('can:create project')->group(function () {
        Route::get('/projects/create', [ProjectWebController::class, 'create'])->name('projects.create');
        Route::post('/projects', [ProjectWebController::class, 'store'])->name('projects.store');
    });
    Route::middleware('can:access projects')->group(function () {
        Route::get('/projects', [ProjectWebController::class, 'index'])->name('projects.index');
        Route::get('/projects/{project}', [ProjectWebController::class, 'show'])->name('projects.show');
        // Tab detail project: /projects/{id}/overview, /projects/{id}/timesheet, dst. (lihat ProjectWebController::TABS)
        Route::get('/projects/{project}/{tab}', [ProjectWebController::class, 'show'])->name('projects.tab')
            ->where('tab', '(?i)' . implode('|', array_keys(ProjectWebController::TABS)));
    });
    Route::middleware('can:edit project')->group(function () {
        Route::get('/projects/{project}/edit', [ProjectWebController::class, 'edit'])->name('projects.edit');
        Route::match(['put', 'patch'], '/projects/{project}', [ProjectWebController::class, 'update'])->name('projects.update');

        Route::get('/projects/{project}/board-columns', [BoardColumnWebController::class, 'index'])->name('board-columns.index');
        Route::post('/projects/{project}/board-columns', [BoardColumnWebController::class, 'store'])->name('board-columns.store');
        Route::post('/projects/{project}/board-columns/bootstrap-default', [BoardColumnWebController::class, 'bootstrapDefault'])->name('board-columns.bootstrap-default');
        Route::put('/projects/{project}/board-columns/{column}', [BoardColumnWebController::class, 'update'])->name('board-columns.update');
        Route::delete('/projects/{project}/board-columns/{column}', [BoardColumnWebController::class, 'destroy'])->name('board-columns.destroy');
        Route::get('/projects/{project}/board-columns/templates', [BoardColumnWebController::class, 'templates'])->name('board-columns.templates');
        Route::post('/projects/{project}/board-columns/apply-template', [BoardColumnWebController::class, 'applyTemplate'])->name('board-columns.apply-template');
        Route::post('/projects/{project}/board-columns/reorder', [BoardColumnWebController::class, 'reorder'])->name('board-columns.reorder');
    });
    Route::middleware('can:access projects')->group(function () {
        Route::post('/projects/{project}/meeting', [ProjectWebController::class, 'createMeeting'])->name('projects.meeting.create');
    });
    Route::middleware('can:delete project')->group(function () {
        Route::delete('/projects/{project}', [ProjectWebController::class, 'destroy'])->name('projects.destroy'); // ditolak: project hanya bisa diarsipkan
        Route::post('/projects/{project}/archive', [ProjectWebController::class, 'archive'])->name('projects.archive');
        Route::post('/projects/{project}/unarchive', [ProjectWebController::class, 'unarchive'])->name('projects.unarchive');
    });
    Route::middleware('can:manage project members')->group(function () {
        Route::post('/projects/{project}/members', [ProjectWebController::class, 'addMember'])->name('projects.members.add');
        Route::delete('/projects/{project}/members/{user}', [ProjectWebController::class, 'removeMember'])->name('projects.members.remove');
    });

    // Milestones (within project) — hanya anggota/manager/client proyek atau admin/manager
    Route::middleware('can:view,project')->group(function () {
        Route::post('/projects/{project}/milestones', [MilestoneWebController::class, 'store'])->name('milestones.store');
        Route::put('/projects/{project}/milestones/{milestone}', [MilestoneWebController::class, 'update'])->name('milestones.update');
        Route::delete('/projects/{project}/milestones/{milestone}', [MilestoneWebController::class, 'destroy'])->name('milestones.destroy');
        Route::post('/projects/{project}/milestones/{milestone}/assign', [MilestoneWebController::class, 'assignItems'])->name('milestones.assign');
        Route::post('/projects/{project}/milestones/{milestone}/meeting', [MilestoneWebController::class, 'createMeeting'])->name('milestones.meeting.create');

        // Tasks
        Route::get('/projects/{project}/tasks/all', [TaskWebController::class, 'index'])->name('tasks.index');
        Route::get('/projects/{project}/tasks/board', [TaskWebController::class, 'boardTasks'])->name('tasks.board');
        Route::post('/projects/{project}/tasks', [TaskWebController::class, 'store'])->name('tasks.store');
        Route::get('/projects/{project}/tasks/{task}', [TaskWebController::class, 'show'])->name('tasks.show');
        Route::get('/projects/{project}/tasks/{task}/detail', [TaskWebController::class, 'detail'])->name('tasks.detail'); // JSON for modal
        Route::put('/projects/{project}/tasks/{task}', [TaskWebController::class, 'update'])->name('tasks.update');
        Route::delete('/projects/{project}/tasks/{task}', [TaskWebController::class, 'destroy'])->name('tasks.destroy');
        Route::patch('/projects/{project}/tasks/{task}/move', [TaskWebController::class, 'moveStatus'])->name('tasks.move');
        Route::post('/projects/{project}/tasks/{task}/meeting', [TaskWebController::class, 'createMeeting'])->name('tasks.meeting.create');
        Route::post('/projects/{project}/tasks/{task}/comments', [TaskWebController::class, 'addComment'])->name('tasks.comment');
        Route::get('/projects/{project}/tasks/{task}/logs', [TaskWebController::class, 'logs'])->name('tasks.logs');
        Route::post('/projects/{project}/tasks/reorder', [TaskWebController::class, 'reorderCards'])->name('tasks.reorder');

        // Labels
        Route::get('/projects/{project}/labels', [LabelWebController::class, 'index'])->name('labels.index');
        Route::post('/projects/{project}/labels', [LabelWebController::class, 'store'])->name('labels.store');
        Route::put('/projects/{project}/labels/{label}', [LabelWebController::class, 'update'])->name('labels.update');
        Route::delete('/projects/{project}/labels/{label}', [LabelWebController::class, 'destroy'])->name('labels.destroy');
        Route::post('/projects/{project}/tasks/{task}/labels/{label}', [LabelWebController::class, 'attachToTask'])->name('tasks.labels.attach');
        Route::delete('/projects/{project}/tasks/{task}/labels/{label}', [LabelWebController::class, 'detachFromTask'])->name('tasks.labels.detach');

        // Project Task Statuses
        Route::get('/projects/{project}/statuses', [ProjectStatusWebController::class, 'index'])->name('projects.statuses.index');
        Route::post('/projects/{project}/statuses', [ProjectStatusWebController::class, 'store'])->name('projects.statuses.store');
        Route::delete('/projects/{project}/statuses/{status}', [ProjectStatusWebController::class, 'destroy'])->name('projects.statuses.destroy');

        // Task Members (multi-assign)
        Route::post('/projects/{project}/tasks/{task}/members', [TaskMemberWebController::class, 'add'])->name('tasks.members.add');
        Route::delete('/projects/{project}/tasks/{task}/members/{user}', [TaskMemberWebController::class, 'remove'])->name('tasks.members.remove');

        // Checklists
        Route::post('/projects/{project}/tasks/{task}/checklists', [TaskChecklistWebController::class, 'storeGroup'])->name('task-checklists.store');
        Route::put('/projects/{project}/tasks/{task}/checklists/{checklist}', [TaskChecklistWebController::class, 'updateGroup'])->name('task-checklists.update');
        Route::delete('/projects/{project}/tasks/{task}/checklists/{checklist}', [TaskChecklistWebController::class, 'destroyGroup'])->name('task-checklists.destroy');
        Route::post('/projects/{project}/tasks/{task}/checklists/{checklist}/items', [TaskChecklistWebController::class, 'storeItem'])->name('task-checklist-items.store');
        Route::put('/projects/{project}/tasks/{task}/checklists/{checklist}/items/{item}', [TaskChecklistWebController::class, 'updateItem'])->name('task-checklist-items.update');
        Route::delete('/projects/{project}/tasks/{task}/checklists/{checklist}/items/{item}', [TaskChecklistWebController::class, 'destroyItem'])->name('task-checklist-items.destroy');

        // Attachments & Cover
        Route::post('/projects/{project}/tasks/{task}/attachments', [TaskAttachmentWebController::class, 'store'])->name('tasks.attachments.store');
        Route::post('/projects/{project}/tasks/{task}/attachments/chunk', [TaskAttachmentWebController::class, 'storeChunk'])->name('tasks.attachments.chunk');
        Route::get('/projects/{project}/tasks/{task}/attachments/chunk/{uploadId}', [TaskAttachmentWebController::class, 'chunkStatus'])->name('tasks.attachments.chunk-status');
        Route::post('/projects/{project}/tasks/{task}/attachments/complete', [TaskAttachmentWebController::class, 'completeChunks'])->name('tasks.attachments.complete');
        Route::delete('/projects/{project}/tasks/{task}/attachments/{attachment}', [TaskAttachmentWebController::class, 'destroy'])->name('tasks.attachments.destroy');
        Route::post('/projects/{project}/tasks/{task}/cover', [TaskAttachmentWebController::class, 'updateCover'])->name('tasks.cover.update');
    });
    // {task} tanpa {project} di URL — otorisasi dicek manual di controller
    Route::post('/tasks/{task}/time-logs', [TaskWebController::class, 'storeTimeLog'])->name('tasks.timelog.store');


    // Aktivitas Kerja (list lintas proyek: Task / Sprint / Recurring / Ticket)
    Route::get('/tasks', [TaskWebController::class, 'allTasks'])->name('tasks.all');
    Route::get('/sprints', [SprintWebController::class, 'allSprints'])->name('sprints.all');
    Route::get('/recurring', [RecurringTaskWebController::class, 'allRecurring'])->name('recurring.all');
    Route::get('/tickets', [TicketWebController::class, 'allTickets'])->name('tickets.all');
    Route::get('/projects/{project}/tickets/all', [TicketWebController::class, 'index'])->name('tickets.index');
    Route::get('/projects/{project}/tickets/create', [TicketWebController::class, 'create'])->name('tickets.create');
    Route::post('/projects/{project}/tickets', [TicketWebController::class, 'store'])->name('tickets.store');
    // Aturan SLA tiket per proyek (tab Tickets) — hak ubah dicek di controller
    Route::middleware('can:view,project')->group(function () {
        Route::put('/projects/{project}/tickets-sla', [\App\Http\Controllers\Web\TicketSlaWebController::class, 'update'])->name('tickets.sla.update');
        Route::delete('/projects/{project}/tickets-sla', [\App\Http\Controllers\Web\TicketSlaWebController::class, 'reset'])->name('tickets.sla.reset');
    });
    Route::get('/tickets/{ticket}', [TicketWebController::class, 'show'])->name('tickets.show');
    Route::put('/tickets/{ticket}', [TicketWebController::class, 'update'])->name('tickets.update');
    Route::post('/tickets/{ticket}/comments', [TicketWebController::class, 'addComment'])->name('tickets.comment');
    Route::put('/tickets/{ticket}/reopen', [TicketWebController::class, 'reopen'])->name('tickets.reopen');
    Route::post('/tickets/{ticket}/details', [TicketWebController::class, 'updateDetails'])->name('tickets.details');
    Route::delete('/tickets/{ticket}/attachments/{attachment}', [TicketWebController::class, 'deleteAttachment'])->name('tickets.attachments.delete');
    Route::post('/tickets/{ticket}/links', [TicketWebController::class, 'linkTicket'])->name('tickets.links.store');
    Route::delete('/tickets/{ticket}/links/{link}', [TicketWebController::class, 'unlinkTicket'])->name('tickets.links.delete');
    Route::post('/tickets/{ticket}/meeting', [TicketWebController::class, 'createMeeting'])->name('tickets.meeting.create');

    // Approvals
    Route::get('/approvals', [ApprovalWebController::class, 'index'])->name('approvals.index');
    Route::put('/approvals/{approval}/approve', [ApprovalWebController::class, 'approve'])->name('approvals.approve');
    Route::put('/approvals/{approval}/reject', [ApprovalWebController::class, 'reject'])->name('approvals.reject');
    Route::delete('/approvals/{approval}', [ApprovalWebController::class, 'cancel'])->name('approvals.cancel');

    // Role Management (permission-gated, not hardcoded to admin — admin always
    // passes via Gate::before regardless)
    Route::middleware('can:manage permissions')->group(function () {
        Route::resource('roles', RoleWebController::class)->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);
    });

    // Permission Management (permission-gated)
    Route::middleware('can:manage permissions')->group(function () {
        Route::get('/permissions', [PermissionWebController::class, 'index'])->name('permissions.index');
        Route::put('/permissions/{role}', [PermissionWebController::class, 'update'])->name('permissions.update');
        Route::post('/permissions/{role}/reset', [PermissionWebController::class, 'resetRole'])->name('permissions.reset');
    });

    // Activity Log (permission-gated)
    Route::middleware('can:manage permissions')->group(function () {
        Route::get('/activity-log', [ActivityLogWebController::class, 'index'])->name('activity-log.index');
    });

    // Approval Policies
    Route::middleware('can:access approval policies')->group(function () {
        Route::get('/approval-policies', [ApprovalWebController::class, 'policies'])->name('approval-policies.index');
    });
    Route::middleware('can:create approval policy')->group(function () {
        Route::post('/approval-policies', [ApprovalWebController::class, 'storePolicy'])->name('approval-policies.store');
    });
    Route::middleware('can:update approval policy')->group(function () {
        Route::put('/approval-policies/{policy}', [ApprovalWebController::class, 'updatePolicy'])->name('approval-policies.update');
        Route::patch('/approval-policies/{policy}/toggle', [ApprovalWebController::class, 'togglePolicy'])->name('approval-policies.toggle');
    });
    Route::middleware('can:delete approval policy')->group(function () {
        Route::delete('/approval-policies/{policy}', [ApprovalWebController::class, 'destroyPolicy'])->name('approval-policies.destroy');
    });

    // Customer Requests — 'create request' (punya route literal /requests/create)
    // harus terdaftar SEBELUM 'access requests' (punya wildcard /requests/{customerRequest}).
    Route::middleware('can:create request')->group(function () {
        Route::get('/requests/create', [RequestWebController::class, 'create'])->name('requests.create');
        Route::post('/requests', [RequestWebController::class, 'store'])->name('requests.store');
    });
    Route::middleware('can:access requests')->group(function () {
        Route::get('/requests', [RequestWebController::class, 'index'])->name('requests.index');
        Route::get('/requests/{customerRequest}', [RequestWebController::class, 'show'])->name('requests.show');
    });
    Route::middleware('can:approve request')->group(function () {
        Route::put('/requests/{customerRequest}/approve', [RequestWebController::class, 'approve'])->name('requests.approve');
        Route::put('/requests/{customerRequest}/reject', [RequestWebController::class, 'reject'])->name('requests.reject');
        Route::put('/requests/{customerRequest}/complete', [RequestWebController::class, 'complete'])->name('requests.complete');
    });

    // Campaigns & Leads — grup 'create'/'update' (punya route literal /create) harus
    // terdaftar SEBELUM grup 'access' (punya wildcard /{campaign}), supaya /campaigns/create
    // tidak "ketangkep" duluan sebagai {campaign} = "create".
    Route::middleware('can:create campaign')->group(function () {
        Route::resource('campaigns', CampaignWebController::class)->only(['create', 'store']);
        Route::post('/campaigns/{campaign}/leads', [CampaignWebController::class, 'storeLead'])->name('campaigns.leads.store');
    });
    Route::middleware('can:update campaign')->group(function () {
        Route::resource('campaigns', CampaignWebController::class)->only(['edit', 'update']);
        Route::put('/leads/{lead}', [CampaignWebController::class, 'updateLead'])->name('leads.update');
        Route::post('/campaigns/{campaign}/leads/bulk', [CampaignWebController::class, 'bulkUpdateLeads'])->name('campaigns.leads.bulk');
        Route::patch('/campaigns/{campaign}/metrics', [CampaignWebController::class, 'updateMetrics'])->name('campaigns.metrics');
    });
    Route::middleware('can:delete campaign')->group(function () {
        Route::resource('campaigns', CampaignWebController::class)->only(['destroy']);
        Route::delete('/leads/{lead}', [CampaignWebController::class, 'destroyLead'])->name('leads.destroy');
    });
    Route::middleware('can:access campaigns')->group(function () {
        Route::resource('campaigns', CampaignWebController::class)->only(['index', 'show']);
    });

    // Project Finance — laba/rugi & rekonsiliasi semua project, khusus admin (dicek di controller)
    Route::get('/project-finance', [ProjectFinanceWebController::class, 'index'])->name('finance.index');
    Route::get('/project-finance/export', [ProjectFinanceWebController::class, 'export'])->name('finance.export');
    Route::post('/project-finance/invoices/{invoice}/record', [ProjectFinanceWebController::class, 'recordInvoice'])->name('finance.invoices.record');

    // Invoices — sama alasannya, 'create'/'update' (punya /create) duluan sebelum 'access' ({invoice}).
    Route::middleware('can:create invoice')->group(function () {
        Route::resource('invoices', InvoiceWebController::class)->only(['create', 'store']);
    });
    Route::middleware('can:update invoice')->group(function () {
        Route::put('/invoices/{invoice}/send', [InvoiceWebController::class, 'send'])->name('invoices.send');
        Route::put('/invoices/{invoice}/mark-paid', [InvoiceWebController::class, 'markPaid'])->name('invoices.markPaid');
    });
    Route::middleware('can:access invoices')->group(function () {
        Route::resource('invoices', InvoiceWebController::class)->only(['index', 'show']);
        Route::get('/invoices/{invoice}/pdf', [InvoiceWebController::class, 'downloadPdf'])->name('invoices.pdf');
    });

    // Knowledge Base — hanya anggota/manager/client proyek atau admin/manager
    Route::middleware('can:view,project')->group(function () {
        Route::get('/projects/{project}/kb', [KbArticleWebController::class, 'index'])->name('kb.index');
        Route::post('/projects/{project}/kb', [KbArticleWebController::class, 'store'])->name('kb.store');
        Route::get('/projects/{project}/kb/{article}', [KbArticleWebController::class, 'show'])->name('kb.show');
        Route::put('/projects/{project}/kb/{article}', [KbArticleWebController::class, 'update'])->name('kb.update');
        Route::delete('/projects/{project}/kb/{article}', [KbArticleWebController::class, 'destroy'])->name('kb.destroy');
    });
    // {attachment} tanpa {project} di URL — otorisasi dicek manual di controller
    Route::delete('/kb-attachments/{attachment}', [KbArticleWebController::class, 'deleteAttachment'])->name('kb.attachment.destroy');

    // AJAX cascade dropdowns
    Route::prefix('ajax')->name('ajax.')->group(function () {
        Route::get('/companies', [AjaxController::class, 'companies'])->name('companies');
        Route::get('/organization-units', [AjaxController::class, 'organizationUnits'])->name('organization-units');
    });

    // User Management
    Route::middleware('can:access users')->group(function () {
        Route::resource('users', UserWebController::class)->only(['index']);
        Route::get('/admin-team', [UserWebController::class, 'adminTeam'])->name('admin-team.index');
        Route::get('/users-logs', [UserWebController::class, 'logs'])->name('users.logs');
    });
    Route::middleware('can:create user')->group(function () {
        Route::resource('users', UserWebController::class)->only(['create', 'store']);
    });
    Route::middleware('can:update user')->group(function () {
        Route::resource('users', UserWebController::class)->only(['edit', 'update']);
    });
    Route::middleware('can:delete user')->group(function () {
        Route::resource('users', UserWebController::class)->only(['destroy']);
    });
    Route::middleware('can:export user')->group(function () {
        Route::get('/users-export', [UserWebController::class, 'export'])->name('users.export');
    });
    Route::middleware('can:import user')->group(function () {
        Route::get('/users-import/template', [UserWebController::class, 'importTemplate'])->name('users.import.template');
        Route::post('/users-import', [UserWebController::class, 'import'])->name('users.import');
    });

    // Field Kustom Karyawan (per company, admin only — authorize di controller)
    Route::prefix('custom-fields')->name('custom-fields.')->group(function () {
        Route::get('/', [CustomFieldDefinitionWebController::class, 'index'])->name('index');
        Route::post('/', [CustomFieldDefinitionWebController::class, 'store'])->name('store');
        Route::patch('/{customField}/toggle', [CustomFieldDefinitionWebController::class, 'toggle'])->name('toggle');
        Route::delete('/{customField}', [CustomFieldDefinitionWebController::class, 'destroy'])->name('destroy');
    });

    // Client Management
    Route::resource('clients', ClientWebController::class)->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);

    // Master Data
    Route::middleware('can:access master data')->group(function () {
        Route::get('/master', [MasterDataWebController::class, 'index'])->name('master.index');
        Route::resource('companies', CompanyWebController::class)->only(['index']);
        Route::resource('organization-units', OrganizationUnitWebController::class)->only(['index']);
        Route::resource('structural-levels', StructuralLevelWebController::class)->only(['index']);
    });
    Route::middleware('can:create master data')->group(function () {
        Route::resource('companies', CompanyWebController::class)->only(['create', 'store']);
        Route::resource('organization-units', OrganizationUnitWebController::class)->only(['create', 'store']);
        Route::resource('structural-levels', StructuralLevelWebController::class)->only(['create', 'store']);
    });
    Route::middleware('can:update master data')->group(function () {
        Route::resource('companies', CompanyWebController::class)->only(['edit', 'update']);
        Route::resource('organization-units', OrganizationUnitWebController::class)->only(['edit', 'update']);
        Route::resource('structural-levels', StructuralLevelWebController::class)->only(['edit', 'update']);
        Route::post('structural-levels/reset', [StructuralLevelWebController::class, 'resetDefault'])->name('structural-levels.reset');
    });
    Route::middleware('can:delete master data')->group(function () {
        Route::resource('companies', CompanyWebController::class)->only(['destroy']);
        Route::resource('organization-units', OrganizationUnitWebController::class)->only(['destroy']);
        Route::resource('structural-levels', StructuralLevelWebController::class)->only(['destroy']);
    });

    // Timesheet
    Route::get('/projects/{project}/timesheet/all', [ProjectWebController::class, 'timesheet'])->name('projects.timesheet')->middleware('can:view,project');

    // Workload
    Route::get('/workload', [DashboardWebController::class, 'workload'])->name('workload');

    // Calendar
    Route::get('/calendar', [CalendarWebController::class, 'index'])->name('calendar.index');
    Route::get('/calendar/events', [CalendarWebController::class, 'events'])->name('calendar.events');
    Route::post('/calendar/events', [CalendarWebController::class, 'store'])->name('calendar.events.store');
    Route::put('/calendar/events/{id}', [CalendarWebController::class, 'update'])->name('calendar.events.update');
    Route::delete('/calendar/events/{id}', [CalendarWebController::class, 'destroy'])->name('calendar.events.destroy');
    Route::get('/calendar/upcoming', [CalendarWebController::class, 'upcoming'])->name('calendar.upcoming');

    // Meetings (dialihkan ke calendar terpusat)
    Route::get('/meetings', fn() => redirect()->route('calendar.index', ['view' => 'list', 'category' => 'Meeting']))->name('meetings.index');
    Route::get('/meetings/pickables', [MeetingWebController::class, 'pickables'])->name('meetings.pickables');
    Route::post('/meetings/create', [MeetingWebController::class, 'create'])->name('meetings.create');

    // Global Search
    Route::get('/search', [SearchWebController::class, 'index'])->name('search.index');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount'])->name('notifications.unreadCount');
    Route::put('/notifications/mark-all-read', [NotificationController::class, 'markAllRead'])->name('notifications.markAllRead');
    Route::put('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.markRead');

    // Push Subscriptions
    Route::post('/push/subscribe', [PushSubscriptionController::class, 'store'])->name('push.subscribe');
    Route::delete('/push/unsubscribe', [PushSubscriptionController::class, 'destroy'])->name('push.unsubscribe');

    // Analytics
    Route::get('/analytics', [AnalyticsWebController::class, 'index'])->name('analytics.index');

    // Reports
    Route::middleware('can:access reports')->prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportWebController::class, 'index'])->name('index');
        Route::get('/{key}', [ReportWebController::class, 'show'])->name('show');
        Route::get('/{key}/export/{format}', [ReportWebController::class, 'export'])->name('export')->whereIn('format', ['pdf', 'xlsx']);
    });

    // Sprints, File Manager, Budget, Risk Register, Recurring Tasks, Client Portal
    // — hanya anggota/manager/client proyek atau admin/manager
    Route::middleware('can:view,project')->group(function () {
        Route::get('/projects/{project}/sprints/all', [SprintWebController::class, 'index'])->name('sprints.index');
        Route::post('/projects/{project}/sprints', [SprintWebController::class, 'store'])->name('sprints.store');
        Route::get('/projects/{project}/sprints/{sprint}', [SprintWebController::class, 'show'])->name('sprints.show');
        Route::put('/projects/{project}/sprints/{sprint}', [SprintWebController::class, 'update'])->name('sprints.update');
        Route::delete('/projects/{project}/sprints/{sprint}', [SprintWebController::class, 'destroy'])->name('sprints.destroy');
        Route::post('/projects/{project}/sprints/{sprint}/assign', [SprintWebController::class, 'assignTasks'])->name('sprints.assign');
        Route::post('/projects/{project}/sprints/{sprint}/tasks', [SprintWebController::class, 'addTask'])->name('sprints.tasks.add');
        Route::delete('/projects/{project}/sprints/{sprint}/tasks', [SprintWebController::class, 'removeTask'])->name('sprints.tasks.remove');
        Route::post('/projects/{project}/sprints/{sprint}/meeting', [SprintWebController::class, 'createMeeting'])->name('sprints.meeting.create');
        Route::post('/projects/{project}/sprints/{sprint}/standup', [SprintWebController::class, 'createStandup'])->name('sprints.standup.create');

        Route::get('/projects/{project}/files/all', [ProjectFileWebController::class, 'index'])->name('project.files.index');
        Route::post('/projects/{project}/files', [ProjectFileWebController::class, 'store'])->name('project.files.store');
        Route::delete('/projects/{project}/files/{projectFile}', [ProjectFileWebController::class, 'destroy'])->name('project.files.destroy');
        Route::patch('/projects/{project}/files/{projectFile}/folder', [ProjectFileWebController::class, 'moveFolder'])->name('project.files.move');
        Route::post('/projects/{project}/files/folders', [ProjectFileWebController::class, 'storeFolder'])->name('project.files.folders.store');
        Route::post('/projects/{project}/files/link', [ProjectFileWebController::class, 'storeLink'])->name('project.files.link.store');

        Route::get('/projects/{project}/budget', [BudgetWebController::class, 'index'])->name('budget.legacy');
        Route::get('/projects/{project}/budget/all', [BudgetWebController::class, 'index'])->name('budget.index');
        Route::post('/projects/{project}/budget', [BudgetWebController::class, 'store'])->name('budget.store');
        Route::get('/projects/{project}/budget/{budgetEntry}/attachment', [BudgetWebController::class, 'attachment'])->name('budget.attachment');
        Route::put('/projects/{project}/budget/{budgetEntry}', [BudgetWebController::class, 'update'])->name('budget.update');
        Route::delete('/projects/{project}/budget/{budgetEntry}', [BudgetWebController::class, 'destroy'])->name('budget.destroy');
        Route::patch('/projects/{project}/budget/threshold', [BudgetWebController::class, 'updateThreshold'])->name('budget.threshold');

        Route::get('/projects/{project}/risks', [RiskWebController::class, 'index'])->name('risks.index');
        Route::post('/projects/{project}/risks', [RiskWebController::class, 'store'])->name('risks.store');
        Route::put('/projects/{project}/risks/{risk}', [RiskWebController::class, 'update'])->name('risks.update');
        Route::delete('/projects/{project}/risks/{risk}', [RiskWebController::class, 'destroy'])->name('risks.destroy');
        Route::get('/projects/{project}/risks/matrix', [RiskWebController::class, 'matrix'])->name('risks.matrix');

        Route::get('/projects/{project}/recurring/all', [RecurringTaskWebController::class, 'index'])->name('recurring.index');
        Route::post('/projects/{project}/recurring', [RecurringTaskWebController::class, 'store'])->name('recurring.store');
        Route::put('/projects/{project}/recurring/{recurringTask}', [RecurringTaskWebController::class, 'update'])->name('recurring.update');
        Route::delete('/projects/{project}/recurring/{recurringTask}', [RecurringTaskWebController::class, 'destroy'])->name('recurring.destroy');
        Route::post('/projects/{project}/recurring/{recurringTask}/generate', [RecurringTaskWebController::class, 'generateNow'])->name('recurring.generateNow');

        Route::get('/projects/{project}/portal/all', [ClientPortalWebController::class, 'index'])->name('portal.index');
        Route::post('/projects/{project}/portal', [ClientPortalWebController::class, 'store'])->name('portal.store');
        Route::delete('/projects/{project}/portal/{portalToken}', [ClientPortalWebController::class, 'destroy'])->name('portal.destroy');

        Route::get('/projects/{project}/github', [GithubWebController::class, 'index'])->name('github.index');
        Route::post('/projects/{project}/github', [GithubWebController::class, 'store'])->name('github.store');
        Route::post('/projects/{project}/github/refresh', [GithubWebController::class, 'refresh'])->name('github.refresh');
        Route::delete('/projects/{project}/github', [GithubWebController::class, 'destroy'])->name('github.destroy');
        Route::get('/projects/{project}/github/files', [GithubWebController::class, 'files'])->name('github.files');
        Route::get('/projects/{project}/github/files/edit', [GithubWebController::class, 'editFile'])->name('github.files.edit');
        Route::put('/projects/{project}/github/files', [GithubWebController::class, 'updateFile'])->name('github.files.update');

        Route::get('/projects/{project}/team-notifications', [TeamNotificationWebController::class, 'index'])->name('team-notifications.index');
        Route::post('/projects/{project}/team-notifications', [TeamNotificationWebController::class, 'store'])->name('team-notifications.store');
        Route::post('/projects/{project}/team-notifications/test', [TeamNotificationWebController::class, 'test'])->name('team-notifications.test');
        Route::delete('/projects/{project}/team-notifications', [TeamNotificationWebController::class, 'destroy'])->name('team-notifications.destroy');
    });

    // Project Templates
    Route::get('/templates', [ProjectTemplateWebController::class, 'index'])->name('templates.index');
    Route::get('/templates/create', [ProjectTemplateWebController::class, 'create'])->name('templates.create');
    Route::post('/templates', [ProjectTemplateWebController::class, 'store'])->name('templates.store');
    Route::get('/templates/{template}', [ProjectTemplateWebController::class, 'show'])->name('templates.show');
    Route::delete('/templates/{template}', [ProjectTemplateWebController::class, 'destroy'])->name('templates.destroy');
    Route::get('/templates/{template}/apply', [ProjectTemplateWebController::class, 'applyForm'])->name('templates.apply');
    Route::post('/templates/{template}/apply', [ProjectTemplateWebController::class, 'applyToProject'])->name('templates.apply.post');

    // Board Column Templates
    Route::get('/board-column-templates', [BoardColumnTemplateWebController::class, 'index'])->name('board-column-templates.index');
    Route::get('/board-column-templates/create', [BoardColumnTemplateWebController::class, 'create'])->name('board-column-templates.create');
    Route::post('/board-column-templates', [BoardColumnTemplateWebController::class, 'store'])->name('board-column-templates.store');
    Route::get('/board-column-templates/{template}', [BoardColumnTemplateWebController::class, 'show'])->name('board-column-templates.show');
    Route::delete('/board-column-templates/{template}', [BoardColumnTemplateWebController::class, 'destroy'])->name('board-column-templates.destroy');
    Route::get('/board-column-templates/{template}/apply', [BoardColumnTemplateWebController::class, 'applyForm'])->name('board-column-templates.apply');
    Route::post('/board-column-templates/{template}/apply', [BoardColumnTemplateWebController::class, 'applyToProject'])->name('board-column-templates.apply.post');

    // Chat
    Route::get('/chat', [ChatWebController::class, 'index'])->name('chat.index');
    Route::get('/chat/unread', [ChatWebController::class, 'unreadCount'])->name('chat.unread');
    Route::get('/projects/{project}/chat/messages', [ChatWebController::class, 'messages'])->name('chat.messages');
    Route::get('/projects/{project}/chat/members', [ChatWebController::class, 'members'])->name('chat.members');
    Route::post('/projects/{project}/chat', [ChatWebController::class, 'store'])->name('chat.store');
    Route::put('/projects/{project}/chat/{message}', [ChatWebController::class, 'update'])->name('chat.update');
    Route::delete('/projects/{project}/chat/{message}', [ChatWebController::class, 'destroy'])->name('chat.destroy');
    Route::post('/projects/{project}/chat/{message}/react', [ChatWebController::class, 'react'])->name('chat.react');
    Route::post('/projects/{project}/chat/{message}/pin', [ChatWebController::class, 'togglePin'])->name('chat.pin');
    Route::get('/projects/{project}/chat/details', [ChatWebController::class, 'details'])->name('chat.project.details');
    Route::post('/projects/{project}/chat/read', [ChatWebController::class, 'markRead'])->name('chat.markRead');
    Route::get('/projects/{project}/chat', function (\App\Models\Project $project) {
        return redirect()->route('chat.index', ['project' => $project->slug]);
    })->name('projects.chat.redirect');

    // Direct Messages (chat per orang) — digabung ke halaman /chat
    Route::get('/messages/unread', [DirectMessageWebController::class, 'unreadCount'])->name('messages.unread');
    Route::get('/messages/{peer}/thread', [DirectMessageWebController::class, 'messages'])->name('messages.thread');
    Route::get('/messages/{peer}/details', [DirectMessageWebController::class, 'details'])->name('messages.details');
    Route::post('/messages/{peer}', [DirectMessageWebController::class, 'store'])->name('messages.store');
    Route::put('/messages/{peer}/{message}', [DirectMessageWebController::class, 'update'])->name('messages.update');
    Route::delete('/messages/{peer}/{message}', [DirectMessageWebController::class, 'destroy'])->name('messages.destroy');
    Route::post('/messages/{peer}/{message}/pin', [DirectMessageWebController::class, 'togglePin'])->name('messages.pin');
    Route::post('/messages/{peer}/read', [DirectMessageWebController::class, 'markRead'])->name('messages.read');

    // Forum (chat grup) — digabung ke halaman /chat
    Route::post('/forums', [ForumWebController::class, 'store'])->name('forums.store');
    Route::post('/forums/{forum}/members', [ForumWebController::class, 'addMember'])->name('forums.members.add');
    Route::delete('/forums/{forum}/members/{user}', [ForumWebController::class, 'removeMember'])->name('forums.members.remove');
    Route::get('/forums/{forum}/members', [ForumWebController::class, 'members'])->name('forums.members');
    Route::get('/forums/{forum}/details', [ForumWebController::class, 'details'])->name('forums.details');
    Route::get('/forums/{forum}/messages', [ForumWebController::class, 'messages'])->name('forums.messages');
    Route::post('/forums/{forum}/messages', [ForumWebController::class, 'storeMessage'])->name('forums.messages.store');
    Route::put('/forums/{forum}/messages/{message}', [ForumWebController::class, 'update'])->name('forums.messages.update');
    Route::delete('/forums/{forum}/messages/{message}', [ForumWebController::class, 'destroy'])->name('forums.messages.destroy');
    Route::post('/forums/{forum}/messages/{message}/pin', [ForumWebController::class, 'togglePin'])->name('forums.pin');
    Route::post('/forums/{forum}/read', [ForumWebController::class, 'markRead'])->name('forums.read');

    // AI Assistant (widget mengambang)
    Route::post('/ai/chat', [AiAssistantWebController::class, 'chat'])->name('ai.chat');
    Route::post('/ai/execute-action', [AiAssistantWebController::class, 'executeAction'])->name('ai.execute-action');

    // Exports
    Route::get('/projects/{project}/export/timesheet/excel', [ExportWebController::class, 'timesheetExcel'])->name('export.timesheet.excel');
    Route::get('/projects/{project}/export/timesheet/pdf', [ExportWebController::class, 'timesheetPdf'])->name('export.timesheet.pdf');
    Route::get('/projects/{project}/export/timesheet/summary/excel', [ExportWebController::class, 'timesheetSummaryExcel'])->name('export.timesheet.summary.excel');
    Route::get('/projects/{project}/export/timesheet/summary/pdf', [ExportWebController::class, 'timesheetSummaryPdf'])->name('export.timesheet.summary.pdf');
    Route::get('/projects/{project}/export/timesheet/gantt/excel', [ExportWebController::class, 'ganttExcel'])->name('export.timesheet.gantt.excel');
    Route::get('/projects/{project}/export/timesheet/gantt/pdf', [ExportWebController::class, 'ganttPdf'])->name('export.timesheet.gantt.pdf');
    Route::get('/projects/{project}/export/report/pdf', [ExportWebController::class, 'projectReportPdf'])->name('export.report.pdf');
    Route::get('/projects/{project}/export/report/excel', [ExportWebController::class, 'projectReportExcel'])->name('export.report.excel');

    // ─── HRIS ─────────────────────────────────────────────────────────────────
    Route::prefix('hris')->name('hris.')->middleware('package:hris')->group(function () {

        // Absensi
        Route::get('absensi', [AbsensiController::class, 'index'])->name('absensi.index');
        Route::post('absensi/checkin', [AbsensiController::class, 'checkIn'])->name('absensi.checkin');
        Route::post('absensi/checkout', [AbsensiController::class, 'checkOut'])->name('absensi.checkout');
        Route::get('absensi/rekap', [AbsensiController::class, 'rekap'])->name('absensi.rekap');
        Route::get('absensi/kalender', [AbsensiController::class, 'calendar'])->name('absensi.calendar');
        Route::get('absensi/setting', [AbsensiController::class, 'setting'])->name('absensi.setting');
        Route::post('absensi/setting', [AbsensiController::class, 'saveSetting'])->name('absensi.setting.save');
        Route::get('absensi/setting/logs', [AbsensiController::class, 'settingLogs'])->name('absensi.setting.logs');
        Route::post('absensi/shifts', [AbsensiController::class, 'storeShift'])->name('absensi.shifts.store');
        Route::put('absensi/shifts/{shift}', [AbsensiController::class, 'updateShift'])->name('absensi.shifts.update');
        Route::patch('absensi/shifts/{shift}/toggle', [AbsensiController::class, 'toggleShift'])->name('absensi.shifts.toggle');
        Route::delete('absensi/shifts/{shift}', [AbsensiController::class, 'destroyShift'])->name('absensi.shifts.destroy');
        Route::get('absensi/jadwal', [AbsensiController::class, 'schedule'])->name('absensi.schedule');
        Route::get('absensi/jadwal/export', [AbsensiController::class, 'scheduleExport'])->name('absensi.schedule.export');
        Route::get('absensi/jadwal/template', [AbsensiController::class, 'scheduleTemplate'])->name('absensi.schedule.template');
        Route::post('absensi/jadwal/import', [AbsensiController::class, 'scheduleImport'])->name('absensi.schedule.import');
        Route::post('absensi/jadwal/cell', [AbsensiController::class, 'saveScheduleCell'])->name('absensi.schedule.cell');
        Route::post('absensi/jadwal/bulk', [AbsensiController::class, 'bulkSetSchedule'])->name('absensi.schedule.bulk');
        Route::get('absensi/libur', [AbsensiController::class, 'holidays'])->name('absensi.holidays');
        Route::post('absensi/libur', [AbsensiController::class, 'storeHoliday'])->name('absensi.holidays.store');
        Route::delete('absensi/libur/{holiday}', [AbsensiController::class, 'destroyHoliday'])->name('absensi.holidays.destroy');
        Route::post('absensi/libur/import', [AbsensiController::class, 'importHolidays'])->name('absensi.holidays.import');
        Route::get('absensi/face-enrollment', [AbsensiController::class, 'faceEnrollment'])->name('absensi.face-enrollment');
        Route::get('absensi/face-enrollment/logs', [AbsensiController::class, 'faceEnrollmentLogs'])->name('absensi.face-enrollment.logs');
        Route::post('absensi/enroll-face/{employee}', [AbsensiController::class, 'enrollFace'])->name('absensi.enroll-face');
        Route::delete('absensi/delete-face/{employee}', [AbsensiController::class, 'deleteFace'])->name('absensi.delete-face');
        Route::get('absensi/export', [AbsensiController::class, 'export'])->name('absensi.export');
        Route::get('absensi/import/template', [AbsensiController::class, 'importTemplate'])->name('absensi.import.template');
        Route::post('absensi/import', [AbsensiController::class, 'import'])->name('absensi.import');

        // Integrasi API Absensi (tarik data dari mesin fingerprint / HRIS eksternal)
        Route::prefix('absensi/integration')->name('absensi.integration.')->group(function () {
            Route::get('/', [AttendanceApiController::class, 'index'])->name('index');
            Route::post('/', [AttendanceApiController::class, 'store'])->name('store');
            Route::put('/{source}', [AttendanceApiController::class, 'update'])->name('update');
            Route::delete('/{source}', [AttendanceApiController::class, 'destroy'])->name('destroy');
            Route::post('/{source}/test', [AttendanceApiController::class, 'test'])->name('test');
            Route::post('/{source}/sync', [AttendanceApiController::class, 'sync'])->name('sync');
            Route::get('/{source}/logs', [AttendanceApiController::class, 'logs'])->name('logs');
        });

        // Cuti & Izin
        Route::get('leave', [LeaveController::class, 'index'])->name('leave.index');
        Route::get('leave/create', [LeaveController::class, 'create'])->name('leave.create');
        Route::post('leave', [LeaveController::class, 'store'])->name('leave.store');
        Route::put('leave/{leave}', [LeaveController::class, 'update'])->name('leave.update');
        Route::delete('leave/{leave}', [LeaveController::class, 'destroy'])->name('leave.destroy');
        Route::patch('leave/{leave}/approve', [LeaveController::class, 'approve'])->name('leave.approve');
        Route::patch('leave/{leave}/reject', [LeaveController::class, 'reject'])->name('leave.reject');

        // Lembur
        Route::get('overtime', [OvertimeController::class, 'index'])->name('overtime.index');
        Route::get('overtime/create', [OvertimeController::class, 'create'])->name('overtime.create');
        Route::post('overtime', [OvertimeController::class, 'store'])->name('overtime.store');
        Route::put('overtime/{overtime}', [OvertimeController::class, 'update'])->name('overtime.update');
        Route::delete('overtime/{overtime}', [OvertimeController::class, 'destroy'])->name('overtime.destroy');
        Route::patch('overtime/{overtime}/approve', [OvertimeController::class, 'approve'])->name('overtime.approve');
        Route::patch('overtime/{overtime}/reject', [OvertimeController::class, 'reject'])->name('overtime.reject');

        // Reimburse
        Route::get('reimburse', [ReimbursementController::class, 'index'])->name('reimburse.index');
        Route::get('reimburse/create', [ReimbursementController::class, 'create'])->name('reimburse.create');
        Route::post('reimburse', [ReimbursementController::class, 'store'])->name('reimburse.store');
        Route::put('reimburse/{reimburse}', [ReimbursementController::class, 'update'])->name('reimburse.update');
        Route::delete('reimburse/{reimburse}', [ReimbursementController::class, 'destroy'])->name('reimburse.destroy');
        Route::patch('reimburse/{reimburse}/approve', [ReimbursementController::class, 'approve'])->name('reimburse.approve');
        Route::patch('reimburse/{reimburse}/reject', [ReimbursementController::class, 'reject'])->name('reimburse.reject');

        // Gaji Karyawan (EmployeeSalary)
        Route::get('salary/{user}', [EmployeeSalaryController::class, 'index'])->name('salary.index');
        Route::get('salary/{user}/create', [EmployeeSalaryController::class, 'create'])->name('salary.create');
        Route::post('salary/{user}', [EmployeeSalaryController::class, 'store'])->name('salary.store');
        Route::get('salary/{user}/{salary}/edit', [EmployeeSalaryController::class, 'edit'])->name('salary.edit');
        Route::put('salary/{user}/{salary}', [EmployeeSalaryController::class, 'update'])->name('salary.update');
        Route::delete('salary/{user}/{salary}', [EmployeeSalaryController::class, 'destroy'])->name('salary.destroy');

        // Payroll
        Route::get('payroll', [PayrollController::class, 'index'])->name('payroll.index');
        Route::post('payroll/generate', [PayrollController::class, 'generate'])->name('payroll.generate');
        Route::post('payroll/finalize', [PayrollController::class, 'finalizeBulk'])->name('payroll.finalizeBulk');
        Route::get('payroll/setting', [PayrollSettingController::class, 'edit'])->name('payroll.setting');
        Route::post('payroll/setting', [PayrollSettingController::class, 'update'])->name('payroll.setting.save');
        Route::get('payroll/setting/logs', [PayrollSettingController::class, 'logs'])->name('payroll.setting.logs');

        // Bonus / THR
        Route::get('bonus', [BonusController::class, 'index'])->name('bonus.index');
        Route::post('bonus', [BonusController::class, 'store'])->name('bonus.store');
        Route::delete('bonus/{bonus}', [BonusController::class, 'destroy'])->name('bonus.destroy');
        Route::get('bonus/calculate-thr/{user}', [BonusController::class, 'calculateThr'])->name('bonus.calculateThr');

        // Kasbon
        Route::get('kasbon', [KasbonController::class, 'index'])->name('kasbon.index');
        Route::post('kasbon', [KasbonController::class, 'store'])->name('kasbon.store');
        Route::delete('kasbon/{kasbon}', [KasbonController::class, 'destroy'])->name('kasbon.destroy');

        Route::get('payroll/{payroll}', [PayrollController::class, 'show'])->name('payroll.show');
        Route::get('payroll/{payroll}/slip', [PayrollController::class, 'cetakSlip'])->name('payroll.slip');
        Route::patch('payroll/{payroll}/finalize', [PayrollController::class, 'finalize'])->name('payroll.finalize');

        // Master Data HRIS
        Route::prefix('master')->name('master.')->group(function () {
            Route::middleware('can:view hris master')->group(function () {
                Route::get('/', [HrisMasterController::class, 'index'])->name('index');
                Route::get('tax-brackets/{taxBracket}/edit', [TaxBracketController::class, 'edit'])->name('tax-brackets.edit');
                Route::get('tax-ter/{taxTerRate}/edit', [TaxTerRateController::class, 'edit'])->name('tax-ter.edit');
            });

            Route::middleware('can:create hris master')->group(function () {
                Route::post('leave-types', [LeaveTypeController::class, 'store'])->name('leave-types.store');
                Route::post('leave-types/reset', [LeaveTypeController::class, 'resetDefault'])->name('leave-types.reset');
                Route::post('overtime-rules', [OvertimeRuleController::class, 'store'])->name('overtime-rules.store');
                Route::post('overtime-rules/reset', [OvertimeRuleController::class, 'resetDefault'])->name('overtime-rules.reset');
                Route::post('tax-ptkp/reset', [TaxPtkpController::class, 'resetDefault'])->name('tax-ptkp.reset');
                Route::post('tax-brackets', [TaxBracketController::class, 'store'])->name('tax-brackets.store');
                Route::post('tax-brackets/reset', [TaxBracketController::class, 'resetDefault'])->name('tax-brackets.reset');
                Route::post('tax-ter', [TaxTerRateController::class, 'store'])->name('tax-ter.store');
                Route::post('tax-ter/reset', [TaxTerRateController::class, 'resetDefault'])->name('tax-ter.reset');
            });

            Route::middleware('can:update hris master')->group(function () {
                Route::put('leave-types/{leaveType}', [LeaveTypeController::class, 'update'])->name('leave-types.update');
                Route::patch('leave-types/{leaveType}/toggle', [LeaveTypeController::class, 'toggle'])->name('leave-types.toggle');
                Route::put('overtime-rules/{overtimeRule}', [OvertimeRuleController::class, 'update'])->name('overtime-rules.update');
                Route::patch('overtime-rules/{overtimeRule}/toggle', [OvertimeRuleController::class, 'toggle'])->name('overtime-rules.toggle');
                Route::patch('tax-ptkp/{taxPtkp}', [TaxPtkpController::class, 'update'])->name('tax-ptkp.update');
                Route::patch('tax-ptkp/{taxPtkp}/toggle', [TaxPtkpController::class, 'toggle'])->name('tax-ptkp.toggle');
                Route::put('tax-brackets/{taxBracket}', [TaxBracketController::class, 'update'])->name('tax-brackets.update');
                Route::patch('tax-brackets/{taxBracket}/toggle', [TaxBracketController::class, 'toggle'])->name('tax-brackets.toggle');
                Route::put('tax-ter/{taxTerRate}', [TaxTerRateController::class, 'update'])->name('tax-ter.update');
                Route::patch('tax-ter/{taxTerRate}/toggle', [TaxTerRateController::class, 'toggle'])->name('tax-ter.toggle');
            });

            Route::middleware('can:delete hris master')->group(function () {
                Route::delete('leave-types/{leaveType}', [LeaveTypeController::class, 'destroy'])->name('leave-types.destroy');
                Route::delete('overtime-rules/{overtimeRule}', [OvertimeRuleController::class, 'destroy'])->name('overtime-rules.destroy');
                Route::delete('tax-brackets/{taxBracket}', [TaxBracketController::class, 'destroy'])->name('tax-brackets.destroy');
                Route::delete('tax-ter/{taxTerRate}', [TaxTerRateController::class, 'destroy'])->name('tax-ter.destroy');
            });
        });
    });

}); // end Route::middleware(['auth', 'check.active'])

// Client Portal (no auth — token based)
Route::get('/portal/{token}', [ClientPortalWebController::class, 'view'])->name('portal.view');
Route::post('/portal/{token}/comment', [ClientPortalWebController::class, 'comment'])->name('portal.comment');
Route::post('/portal/{token}/milestones/{milestone}/approve', [ClientPortalWebController::class, 'approveMilestone'])->name('portal.milestone.approve');

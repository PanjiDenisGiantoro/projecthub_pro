<?php

namespace Database\Seeders;

use App\Models\BoardColumnTemplate;
use App\Models\BudgetEntry;
use App\Models\BugTicket;
use App\Models\CalendarEvent;
use App\Models\ClientPortalToken;
use App\Models\Company;
use App\Models\Conversation;
use App\Models\CustomerRequest;
use App\Models\DirectMessage;
use App\Models\Forum;
use App\Models\ForumMessage;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\KbArticle;
use App\Models\KbArticleAttachment;
use App\Models\Label;
use App\Models\MessageReaction;
use App\Models\MessageRead;
use App\Models\Milestone;
use App\Models\OrganizationUnit;
use App\Models\Package;
use App\Models\PhNotification;
use App\Models\Project;
use App\Models\ProjectFile;
use App\Models\ProjectFolder;
use App\Models\ProjectMember;
use App\Models\ProjectMessage;
use App\Models\ProjectStatus;
use App\Models\RecurringTaskDefinition;
use App\Models\Risk;
use App\Models\SlaLog;
use App\Models\SlaPolicy;
use App\Models\Sprint;
use App\Models\StructuralLevel;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\TaskChecklist;
use App\Models\TaskChecklistItem;
use App\Models\TaskComment;
use App\Models\TaskDependency;
use App\Models\TicketChecklist;
use App\Models\TicketComment;
use App\Models\TicketHistory;
use App\Models\TicketLink;
use App\Models\TicketWatcher;
use App\Models\TimeLog;
use App\Models\User;
use App\Support\SystemRoles;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

/**
 * Data dummy lengkap untuk demo Flovig — PT Sukses Intijaya (Project: Clothindo Fashion Marketplace).
 *
 * Target akun utama: users.id = 65 / email = rizkiwhyd.101201@gmail.com (PT Sukses Intijaya).
 * Idempotent: aman dijalankan berkali-kali.
 *
 *   php artisan db:seed --class=Database\\Seeders\\ClothindoDemoSeeder
 */
class ClothindoDemoSeeder extends Seeder
{
    private const OWNER_EMAIL = 'rizkiwhyd.101201@gmail.com';
    private const OWNER_ID = 65;
    private const COMPANY_NAME = 'PT Sukses Intijaya';
    private const DEMO_PASSWORD = 'Clothindo2026!';

    private Company $company;
    private User $owner;

    /** @var array<string, User> */
    private array $members = [];

    /** @var array<string, User> */
    private array $clients = [];

    /** @var array<string, Label> */
    private array $labels = [];

    /** @var array<string, Task> */
    private array $tasks = [];

    /** @var array<string, BugTicket> */
    private array $tickets = [];

    public function run(): void
    {
        $this->command->info('');
        $this->command->info('🚀 Seeding Clothindo Fashion Marketplace Demo untuk PT Sukses Intijaya...');

        $this->ensureRolesAndSla();
        $this->setupOwnerAndCompany();
        $this->seedTeamAndClients();

        $project = $this->seedProject();
        $milestones = $this->seedMilestones($project);
        $sprints = $this->seedSprints($project, $milestones);

        $this->seedTasks($project, $milestones, $sprints);
        $this->seedTaskDetails($project);
        $this->seedTimeLogs();
        $this->seedRecurringTasks($project, $milestones);
        $this->seedTickets($project, $milestones);
        $this->seedFiles($project);
        $this->seedKnowledgeBase($project);
        $this->seedChatAndForums($project);
        $this->seedCustomerRequests($project);
        $this->seedPortalBudgetRisksCalendarAndNotifs($project);

        $this->printSummary($project);
    }

    private function ensureRolesAndSla(): void
    {
        foreach (SystemRoles::ALL as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }

        $defaults = [
            ['priority' => 'critical', 'response_minutes' => 30, 'resolution_minutes' => 240, 'escalation_at_percent' => 75],
            ['priority' => 'high', 'response_minutes' => 120, 'resolution_minutes' => 1440, 'escalation_at_percent' => 75],
            ['priority' => 'medium', 'response_minutes' => 240, 'resolution_minutes' => 4320, 'escalation_at_percent' => 75],
            ['priority' => 'low', 'response_minutes' => 1440, 'resolution_minutes' => 10080, 'escalation_at_percent' => 75],
        ];

        foreach ($defaults as $policy) {
            SlaPolicy::firstOrCreate(
                ['project_id' => null, 'priority' => $policy['priority']],
                [...$policy, 'business_hours_only' => false]
            );
        }
    }

    private function setupOwnerAndCompany(): void
    {
        $owner = User::where('email', self::OWNER_EMAIL)->first()
            ?? User::find(self::OWNER_ID);

        if ($owner && $owner->company_id) {
            $company = Company::find($owner->company_id);
            if ($company) {
                $company->update(['name' => self::COMPANY_NAME, 'is_active' => true]);
            }
        }

        if (!isset($company) || !$company) {
            $company = Company::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(self::COMPANY_NAME)])->first();
            if (!$company) {
                $company = Company::create([
                    'name' => self::COMPANY_NAME,
                    'code' => Company::uniqueCodeFor(self::COMPANY_NAME),
                    'email' => 'hello@suksesintijaya.id',
                    'phone' => '+62 21 5550 8899',
                    'website' => 'https://suksesintijaya.id',
                    'address' => 'Jl. Jend. Sudirman Kav. 52-53, Jakarta Selatan',
                    'is_active' => true,
                ]);
            }
        }

        $this->company = $company;

        $rootUnit = OrganizationUnit::firstOrCreate(
            ['company_id' => $this->company->id, 'parent_id' => null, 'name' => 'Kantor Pusat'],
            [...OrganizationUnit::nextCodeForParent(null, $this->company->id), 'is_active' => true]
        );

        if (!$owner) {
            $owner = User::create([
                'name' => 'Rizki Wahyudi',
                'email' => self::OWNER_EMAIL,
                'password' => self::DEMO_PASSWORD,
                'company_id' => $this->company->id,
                'organization_unit_id' => $rootUnit->id,
                'is_active' => true,
                'is_registered' => true,
                'active_until' => null,
                'timezone' => 'Asia/Jakarta',
                'email_verified_at' => now(),
            ]);
        } else {
            $owner->forceFill([
                'company_id' => $this->company->id,
                'organization_unit_id' => $owner->organization_unit_id ?? $rootUnit->id,
                'is_active' => true,
                'is_registered' => true,
                'active_until' => null,
                'email_verified_at' => $owner->email_verified_at ?? now(),
            ])->save();
        }

        $owner->assignRole('admin');

        $packageIds = Package::whereIn('slug', ['task_management', 'pro'])->pluck('id');
        if ($packageIds->isNotEmpty()) {
            $owner->packages()->syncWithoutDetaching($packageIds);
        }

        $this->owner = $owner;
        $this->command->info("  ✓ Owner: {$owner->name} ({$owner->email}, ID #{$owner->id}) | Company: {$this->company->name}");
    }

    private function seedTeamAndClients(): void
    {
        $rootUnit = OrganizationUnit::firstOrCreate(
            ['company_id' => $this->company->id, 'parent_id' => null, 'name' => 'Kantor Pusat'],
            [...OrganizationUnit::nextCodeForParent(null, $this->company->id), 'is_active' => true]
        );

        $unitEng = OrganizationUnit::firstOrCreate(
            ['company_id' => $this->company->id, 'parent_id' => $rootUnit->id, 'name' => 'Product & Engineering'],
            [...OrganizationUnit::nextCodeForParent($rootUnit->id, $this->company->id), 'is_active' => true]
        );
        $unitMobile = OrganizationUnit::firstOrCreate(
            ['company_id' => $this->company->id, 'parent_id' => $rootUnit->id, 'name' => 'Mobile Apps & QA'],
            [...OrganizationUnit::nextCodeForParent($rootUnit->id, $this->company->id), 'is_active' => true]
        );
        $unitDesign = OrganizationUnit::firstOrCreate(
            ['company_id' => $this->company->id, 'parent_id' => $rootUnit->id, 'name' => 'UI/UX & Product Design'],
            [...OrganizationUnit::nextCodeForParent($rootUnit->id, $this->company->id), 'is_active' => true]
        );

        $lvlManager = StructuralLevel::whereNull('company_id')->where('name', 'Manager')->first();
        $lvlSupervisor = StructuralLevel::whereNull('company_id')->where('name', 'Supervisor')->first();
        $lvlStaff = StructuralLevel::whereNull('company_id')->where('name', 'Staff')->first();

        $memberSpecs = [
            'lead' => ['name' => 'Raka Pratama', 'email' => 'raka.pratama@suksesintijaya.id', 'unit' => $unitEng->id, 'level' => $lvlManager?->id, 'hire' => '2023-03-01'],
            'uiux' => ['name' => 'Nadia Kusuma', 'email' => 'nadia.kusuma@suksesintijaya.id', 'unit' => $unitDesign->id, 'level' => $lvlSupervisor?->id, 'hire' => '2024-01-15'],
            'backend' => ['name' => 'Bagas Aditya', 'email' => 'bagas.aditya@suksesintijaya.id', 'unit' => $unitEng->id, 'level' => $lvlSupervisor?->id, 'hire' => '2023-09-10'],
            'frontend' => ['name' => 'Sinta Maharani', 'email' => 'sinta.maharani@suksesintijaya.id', 'unit' => $unitEng->id, 'level' => $lvlStaff?->id, 'hire' => '2024-06-01'],
            'ios' => ['name' => 'Dimas Saputra', 'email' => 'dimas.saputra@suksesintijaya.id', 'unit' => $unitMobile->id, 'level' => $lvlStaff?->id, 'hire' => '2024-04-01'],
            'android' => ['name' => 'Fajar Nugroho', 'email' => 'fajar.nugroho@suksesintijaya.id', 'unit' => $unitMobile->id, 'level' => $lvlStaff?->id, 'hire' => '2024-05-12'],
            'qa' => ['name' => 'Tari Wulandari', 'email' => 'tari.wulandari@suksesintijaya.id', 'unit' => $unitMobile->id, 'level' => $lvlStaff?->id, 'hire' => '2024-08-20'],
        ];

        foreach ($memberSpecs as $key => $spec) {
            $user = User::updateOrCreate(
                ['email' => $spec['email']],
                [
                    'name' => $spec['name'],
                    'password' => self::DEMO_PASSWORD,
                    'company_id' => $this->company->id,
                    'organization_unit_id' => $spec['unit'],
                    'structural_level_id' => $spec['level'],
                    'employment_type' => 'tetap',
                    'hire_date' => $spec['hire'],
                    'is_active' => true,
                    'is_registered' => false,
                    'timezone' => 'Asia/Jakarta',
                    'email_verified_at' => now(),
                ]
            );
            $user->syncRoles(['member']);
            $this->members[$key] = $user;
        }

        $clientSpecs = [
            'owner' => ['name' => 'Hendra Gunawan (Clothindo)', 'email' => 'hendra@clothindo.co.id'],
            'merch' => ['name' => 'Clarissa Tan (Clothindo)', 'email' => 'clarissa@clothindo.co.id'],
        ];

        foreach ($clientSpecs as $key => $spec) {
            $client = User::updateOrCreate(
                ['email' => $spec['email']],
                [
                    'name' => $spec['name'],
                    'password' => self::DEMO_PASSWORD,
                    'company_id' => $this->company->id,
                    'is_active' => true,
                    'is_registered' => false,
                    'timezone' => 'Asia/Jakarta',
                    'email_verified_at' => now(),
                ]
            );
            $client->syncRoles(['client']);
            $this->clients[$key] = $client;
        }

        $this->command->info('  ✓ 7 team members (Lead + 6 Developers/UI-UX/QA) & 2 Clothindo clients created (verified)');
    }

    private function seedProject(): Project
    {
        $lead = $this->members['lead'];
        $primaryClient = $this->clients['owner'];

        $project = Project::withoutGlobalScopes()->updateOrCreate(
            ['company_id' => $this->company->id, 'name' => 'Clothindo Fashion Marketplace (Web, iOS & Android)'],
            [
                'description' => 'Pengembangan platform marketplace fashion khusus brand Clothindo dan kurasi tenant apparel lokal (scope terfokus: katalog varian warna & ukuran, lookbook, flash sale, keranjang, ongkir otomatis, pembayaran QRIS/VA/e-Wallet, serta dashboard admin & order tracking) pada tiga platform: Web Storefront, Aplikasi iOS (SwiftUI), dan Aplikasi Android (Kotlin). Mencakup fase Planning, UI/UX, Development, QA Testing, hingga Release ke Production, App Store, dan Google Play.',
                'client_id' => $primaryClient->id,
                'manager_id' => $lead->id,
                'status' => 'active',
                'start_date' => now()->subDays(45)->toDateString(),
                'end_date' => now()->addDays(45)->toDateString(),
                'budget' => 350000000,
                'budget_alert_threshold' => 80,
                'progress' => 52,
                'github_repo_url' => 'https://github.com/suksesintijaya/clothindo-marketplace',
                'google_meet_enabled' => true,
                'meeting_default_time' => '10:00',
                'meeting_default_duration_minutes' => 60,
            ]
        );

        // Board Columns
        if ($project->boardColumns()->count() === 0) {
            $tpl = BoardColumnTemplate::default();
            if ($tpl) {
                $tpl->applyTo($project);
            } else {
                foreach ([
                    ['name' => 'To Do', 'slug' => 'todo', 'color' => 'gray', 'sort_order' => 0, 'is_done' => false],
                    ['name' => 'In Progress', 'slug' => 'in_progress', 'color' => 'blue', 'sort_order' => 1, 'is_done' => false],
                    ['name' => 'Review', 'slug' => 'review', 'color' => 'purple', 'sort_order' => 2, 'is_done' => false],
                    ['name' => 'Done', 'slug' => 'done', 'color' => 'green', 'sort_order' => 3, 'is_done' => true],
                ] as $col) {
                    $project->boardColumns()->create($col);
                }
            }
        }

        // Project Statuses
        if ($project->statuses()->count() === 0) {
            foreach (ProjectStatus::$defaultStatuses as $idx => $st) {
                ProjectStatus::firstOrCreate(
                    ['project_id' => $project->id, 'name' => $st['name']],
                    ['color' => $st['color'], 'sort_order' => $idx]
                );
            }
        }

        // Project Members (Owner, Lead, Devs, Clients)
        ProjectMember::updateOrCreate(['project_id' => $project->id, 'user_id' => $this->owner->id], ['role' => 'admin', 'max_hours_per_day' => 8]);
        ProjectMember::updateOrCreate(['project_id' => $project->id, 'user_id' => $lead->id], ['role' => 'manager', 'max_hours_per_day' => 8]);

        foreach (['uiux', 'backend', 'frontend', 'ios', 'android', 'qa'] as $devKey) {
            ProjectMember::updateOrCreate(
                ['project_id' => $project->id, 'user_id' => $this->members[$devKey]->id],
                ['role' => 'developer', 'max_hours_per_day' => 8]
            );
        }

        foreach ($this->clients as $client) {
            ProjectMember::updateOrCreate(
                ['project_id' => $project->id, 'user_id' => $client->id],
                ['role' => 'client', 'max_hours_per_day' => 4]
            );
        }

        // Labels
        $labelDefs = [
            'Planning' => 'slate',
            'UI/UX' => 'purple',
            'Web Frontend' => 'blue',
            'Backend/API' => 'green',
            'iOS' => 'indigo',
            'Android' => 'emerald',
            'Payment/Ongkir' => 'orange',
            'Testing/QA' => 'yellow',
            'Release/DevOps' => 'pink',
            'Bug Fix' => 'red',
        ];

        foreach ($labelDefs as $name => $color) {
            $this->labels[$name] = Label::updateOrCreate(
                ['project_id' => $project->id, 'name' => $name],
                ['color' => $color]
            );
        }

        $this->command->info("  ✓ Project created: {$project->name} (slug: {$project->slug})");

        return $project;
    }

    /** @return array<string, Milestone> */
    private function seedMilestones(Project $project): array
    {
        $specs = [
            'ms1' => [
                'title' => 'Phase 1: Discovery, Architecture & UI/UX Design',
                'description' => 'Penyusunan BRD/PRD Clothindo, perancangan ERD database produk & order, kontrak REST API, serta wireframe dan design system Figma untuk Web, iOS, dan Android.',
                'start_date' => now()->subDays(45)->toDateString(),
                'due_date' => now()->subDays(24)->toDateString(),
                'status' => 'completed',
                'assigned_to' => $this->members['uiux']->id,
                'priority' => 'high',
                'release_target' => 'Phase 4 Release (Q4 2026)',
                'client_approved_at' => now()->subDays(23),
            ],
            'ms2' => [
                'title' => 'Phase 2: Backend API & Web Marketplace Core',
                'description' => 'Pembangunan REST API Laravel (Auth, Katalog SKU Varian Size/Warna, Flash Sale, Midtrans Payment, RajaOngkir/Biteship) dan Web Storefront serta Admin Portal Clothindo.',
                'start_date' => now()->subDays(23)->toDateString(),
                'due_date' => now()->addDays(4)->toDateString(),
                'status' => 'in_progress',
                'assigned_to' => $this->members['backend']->id,
                'priority' => 'urgent',
                'release_target' => 'Phase 4 Release (Q4 2026)',
                'client_approved_at' => null,
            ],
            'ms3' => [
                'title' => 'Phase 3: Mobile Apps (iOS SwiftUI & Android Kotlin)',
                'description' => 'Implementasi aplikasi belanja native iOS & Android: lookbook feed, filter size/warna, keranjang, checkout QRIS/e-Wallet, Apple/Google Sign-In, dan push notification promo.',
                'start_date' => now()->subDays(14)->toDateString(),
                'due_date' => now()->addDays(18)->toDateString(),
                'status' => 'in_progress',
                'assigned_to' => $this->members['ios']->id,
                'priority' => 'high',
                'release_target' => 'Beta Release',
                'client_approved_at' => null,
            ],
            'ms4' => [
                'title' => 'Phase 4: QA Testing, Load Test & Client UAT',
                'description' => 'Pengujian end-to-end lintas platform (Web, Safari, iOS TestFlight, Android Play Internal), simulasi callback pembayaran, security audit, dan User Acceptance Test bersama tim Clothindo.',
                'start_date' => now()->subDays(2)->toDateString(),
                'due_date' => now()->addDays(32)->toDateString(),
                'status' => 'in_progress',
                'assigned_to' => $this->members['qa']->id,
                'priority' => 'high',
                'release_target' => 'Beta Release',
                'client_approved_at' => null,
            ],
            'ms5' => [
                'title' => 'Phase 5: Production Release (Web, App Store & Play Store)',
                'description' => 'Deployment server production & CDN aset katalog, submission review Apple App Store Connect, rollout Google Play Store, serta monitoring pasca-rilis.',
                'start_date' => now()->addDays(33)->toDateString(),
                'due_date' => now()->addDays(45)->toDateString(),
                'status' => 'pending',
                'assigned_to' => $this->members['lead']->id,
                'priority' => 'urgent',
                'release_target' => 'GA Release',
                'client_approved_at' => null,
            ],
        ];

        $milestones = [];
        foreach ($specs as $key => $spec) {
            $milestones[$key] = Milestone::updateOrCreate(
                ['project_id' => $project->id, 'title' => $spec['title']],
                $spec
            );
        }

        $this->command->info('  ✓ 5 milestones created (Planning -> Web/API -> iOS/Android -> QA -> Release)');

        return $milestones;
    }

    /**
     * @param array<string, Milestone> $milestones
     * @return array<string, Sprint>
     */
    private function seedSprints(Project $project, array $milestones): array
    {
        $leadId = $this->members['lead']->id;

        $specs = [
            'sp1' => ['milestone' => 'ms1', 'name' => 'Sprint 1 — Discovery, ERD & Wireframe', 'goal' => 'Finalisasi scope Clothindo MVP, ERD database, dan wireframe seluruh alur belanja.', 'start' => now()->subDays(45), 'end' => now()->subDays(35), 'status' => 'completed', 'priority' => 'high', 'lead' => 'lead'],
            'sp2' => ['milestone' => 'ms1', 'name' => 'Sprint 2 — Design System & Prototype Web/Mobile', 'goal' => 'Selesaikan UI Kit Figma, token warna Clothindo, serta prototype interaktif Web, iOS & Android.', 'start' => now()->subDays(34), 'end' => now()->subDays(24), 'status' => 'completed', 'priority' => 'high', 'lead' => 'uiux'],
            'sp3' => ['milestone' => 'ms2', 'name' => 'Sprint 3 — Core API, Auth & Katalog SKU', 'goal' => 'API autentikasi, kategori fashion, varian size/warna, stok gudang, dan endpoint pencarian.', 'start' => now()->subDays(23), 'end' => now()->subDays(10), 'status' => 'completed', 'priority' => 'urgent', 'lead' => 'backend'],
            'sp4' => ['milestone' => 'ms2', 'name' => 'Sprint 4 — Web Storefront, Payment & Ongkir', 'goal' => 'Integrasi Web Storefront dengan Midtrans Snap, hitung ongkir otomatis, dan Seller Portal.', 'start' => now()->subDays(9), 'end' => now()->addDays(4), 'status' => 'active', 'priority' => 'urgent', 'lead' => 'frontend'],
            'sp5' => ['milestone' => 'ms3', 'name' => 'Sprint 5 — iOS App Core (SwiftUI & TestFlight)', 'goal' => 'Bangun katalog, detail produk size picker, keranjang, checkout, dan push notification APNs.', 'start' => now()->subDays(12), 'end' => now()->addDays(6), 'status' => 'active', 'priority' => 'high', 'lead' => 'ios'],
            'sp6' => ['milestone' => 'ms3', 'name' => 'Sprint 6 — Android App Core (Compose & Internal)', 'goal' => 'Bangun UI Jetpack Compose, integrasi QRIS/GoPay, tracking resi, dan FCM notification.', 'start' => now()->subDays(7), 'end' => now()->addDays(12), 'status' => 'active', 'priority' => 'high', 'lead' => 'android'],
            'sp7' => ['milestone' => 'ms4', 'name' => 'Sprint 7 — E2E QA, Load Test & Client UAT', 'goal' => 'Regression test lintas Web/iOS/Android, validasi webhook pembayaran, dan UAT sign-off client.', 'start' => now()->addDays(5), 'end' => now()->addDays(25), 'status' => 'planned', 'priority' => 'high', 'lead' => 'qa'],
            'sp8' => ['milestone' => 'ms5', 'name' => 'Sprint 8 — Production Go-Live & Store Submission', 'goal' => 'Deploy production Web, submit review Apple App Store & Google Play Store, dan monitoring.', 'start' => now()->addDays(26), 'end' => now()->addDays(45), 'status' => 'planned', 'priority' => 'urgent', 'lead' => 'lead'],
        ];

        $sprints = [];
        foreach ($specs as $key => $sp) {
            $sprints[$key] = Sprint::updateOrCreate(
                ['project_id' => $project->id, 'name' => $sp['name']],
                [
                    'milestone_id' => $milestones[$sp['milestone']]->id,
                    'goal' => $sp['goal'],
                    'start_date' => $sp['start']->toDateString(),
                    'end_date' => $sp['end']->toDateString(),
                    'status' => $sp['status'],
                    'priority' => $sp['priority'],
                    'assigned_to' => $this->members[$sp['lead']]->id,
                    'created_by' => $leadId,
                ]
            );
        }

        $this->command->info('  ✓ 8 sprints created across all 5 phases');

        return $sprints;
    }

    /**
     * @param array<string, Milestone> $milestones
     * @param array<string, Sprint> $sprints
     */
    private function seedTasks(Project $project, array $milestones, array $sprints): void
    {
        $colMap = $project->boardColumns()->get()->keyBy('slug');
        $leadId = $this->members['lead']->id;

        $lid = fn(array $names) => collect($names)->map(fn($n) => $this->labels[$n]->id)->all();

        $taskSpecs = [
            // Sprint 1 — Discovery & Planning
            [
                'title' => 'Finalisasi BRD & Scope MVP Clothindo Marketplace',
                'desc' => "Menyusun ruang lingkup fitur Clothindo versi 1.0 bersama owner brand (Hendra & Clarissa):\n- Katalog fashion & varian ukuran (XS-XXL) + warna\n- Flash sale & kode voucher\n- Checkout Midtrans + kurir JNE/J&T/SiCepat\n- Portal admin & laporan penjualan",
                'ms' => 'ms1',
                'sp' => 'sp1',
                'status' => 'done',
                'priority' => 'high',
                'assignee' => 'lead',
                'co' => ['uiux'],
                'pts' => 5,
                'hrs' => 10,
                'start' => -45,
                'due' => -40,
                'labels' => ['Planning'],
            ],
            [
                'title' => 'Perancangan ERD Database Produk, SKU Varian & Order',
                'desc' => "Desain skema MySQL untuk produk fashion, SKU per kombinasi warna+ukuran, manajemen stok gudang, keranjang, checkout multi-kurir, dan log pembayaran.",
                'ms' => 'ms1',
                'sp' => 'sp1',
                'status' => 'done',
                'priority' => 'urgent',
                'assignee' => 'backend',
                'co' => ['lead'],
                'pts' => 8,
                'hrs' => 12,
                'start' => -43,
                'due' => -37,
                'labels' => ['Planning', 'Backend/API'],
            ],
            [
                'title' => 'Wireframe Alur Belanja Web, iOS & Android',
                'desc' => "Pembuatan wireframe low-fidelity untuk halaman Home, Lookbook, Filter Ukuran/Warna, Product Detail, Size Guide Modal, Cart, Checkout, dan Order Tracking.",
                'ms' => 'ms1',
                'sp' => 'sp1',
                'status' => 'done',
                'priority' => 'high',
                'assignee' => 'uiux',
                'co' => ['frontend'],
                'pts' => 5,
                'hrs' => 14,
                'start' => -41,
                'due' => -35,
                'labels' => ['Planning', 'UI/UX'],
            ],

            // Sprint 2 — UI/UX Design
            [
                'title' => 'Design System & UI Kit Clothindo di Figma',
                'desc' => "Komponen reusable (typography editorial fashion, palette monochrome + terracotta accent, button, badge size, product card, bottom sheet mobile).",
                'ms' => 'ms1',
                'sp' => 'sp2',
                'status' => 'done',
                'priority' => 'high',
                'assignee' => 'uiux',
                'co' => ['ios', 'android'],
                'pts' => 8,
                'hrs' => 16,
                'start' => -34,
                'due' => -28,
                'labels' => ['UI/UX'],
            ],
            [
                'title' => 'Hi-Fi Prototype Web Storefront & Admin Dashboard',
                'desc' => "Mockup high-fidelity desktop & mobile web beserta state kosong, loading skeleton, dan flow checkout 3 langkah.",
                'ms' => 'ms1',
                'sp' => 'sp2',
                'status' => 'done',
                'priority' => 'medium',
                'assignee' => 'uiux',
                'co' => ['frontend'],
                'pts' => 5,
                'hrs' => 12,
                'start' => -31,
                'due' => -25,
                'labels' => ['UI/UX', 'Web Frontend'],
            ],
            [
                'title' => 'Hi-Fi Mobile Screens (iOS Human Interface & Material 3)',
                'desc' => "Adaptasi desain native untuk iOS (bottom sheet size selector, Apple Pay sheet) dan Android (Material 3 navigation bar & bottom sheet).",
                'ms' => 'ms1',
                'sp' => 'sp2',
                'status' => 'done',
                'priority' => 'high',
                'assignee' => 'uiux',
                'co' => ['ios', 'android'],
                'pts' => 8,
                'hrs' => 16,
                'start' => -30,
                'due' => -24,
                'labels' => ['UI/UX', 'iOS', 'Android'],
            ],

            // Sprint 3 — Core Backend API
            [
                'title' => 'Setup Repository, Docker, CI/CD & API Documentation (OpenAPI)',
                'desc' => "Setup monorepo/multi-repo GitHub, staging server, auto-lint + test workflow, dan dokumentasi Swagger/Postman untuk tim Web, iOS, dan Android.",
                'ms' => 'ms2',
                'sp' => 'sp3',
                'status' => 'done',
                'priority' => 'urgent',
                'assignee' => 'backend',
                'co' => ['lead'],
                'pts' => 5,
                'hrs' => 10,
                'start' => -23,
                'due' => -19,
                'labels' => ['Backend/API', 'Release/DevOps'],
            ],
            [
                'title' => 'API Autentikasi (Sanctum Token, OTP WhatsApp & Social Login)',
                'desc' => "Implementasi endpoint login, register, refresh token, OTP verifikasi nomor HP, dan verifikasi token Google & Apple Sign-In.",
                'ms' => 'ms2',
                'sp' => 'sp3',
                'status' => 'done',
                'priority' => 'urgent',
                'assignee' => 'backend',
                'co' => ['ios', 'android'],
                'pts' => 8,
                'hrs' => 14,
                'start' => -21,
                'due' => -15,
                'labels' => ['Backend/API'],
            ],
            [
                'title' => 'API Katalog Produk Fashion, Filter Ukuran/Warna & Stok Realtime',
                'desc' => "Endpoint listing produk dengan cursor pagination, filter kategori/ukuran/warna/harga, detail SKU, serta locking stok saat checkout agar tidak oversell.",
                'ms' => 'ms2',
                'sp' => 'sp3',
                'status' => 'done',
                'priority' => 'high',
                'assignee' => 'backend',
                'co' => [],
                'pts' => 8,
                'hrs' => 16,
                'start' => -18,
                'due' => -11,
                'labels' => ['Backend/API'],
            ],
            [
                'title' => 'Modul Promo Flash Sale, Voucher Diskon & Wishlist API',
                'desc' => "Manajemen jadwal flash sale dengan kuota per SKU, validasi kode voucher minimum belanja, dan sync wishlist lintas perangkat.",
                'ms' => 'ms2',
                'sp' => 'sp3',
                'status' => 'done',
                'priority' => 'medium',
                'assignee' => 'backend',
                'co' => ['frontend'],
                'pts' => 5,
                'hrs' => 12,
                'start' => -16,
                'due' => -10,
                'labels' => ['Backend/API'],
            ],

            // Sprint 4 — Web Storefront & Payment/Ongkir
            [
                'title' => 'Integrasi Payment Gateway Midtrans (QRIS, VA, Kartu & e-Wallet)',
                'desc' => "Implementasi Snap/Core API Midtrans beserta webhook signature verification, auto-update status pesanan, dan expire timer pembayaran.",
                'ms' => 'ms2',
                'sp' => 'sp4',
                'status' => 'done',
                'priority' => 'urgent',
                'assignee' => 'backend',
                'co' => ['qa'],
                'pts' => 8,
                'hrs' => 16,
                'start' => -10,
                'due' => -3,
                'labels' => ['Backend/API', 'Payment/Ongkir'],
            ],
            [
                'title' => 'Integrasi Ongkos Kirim & Live Tracking Resi (Biteship/RajaOngkir)',
                'desc' => "Kalkulasi ongkir otomatis dari gudang Bandung/Jakarta ke kecamatan tujuan, pilihan kurir reguler/instant, serta tracking status resi.",
                'ms' => 'ms2',
                'sp' => 'sp4',
                'status' => 'review',
                'priority' => 'high',
                'assignee' => 'backend',
                'co' => ['frontend'],
                'pts' => 5,
                'hrs' => 12,
                'start' => -7,
                'due' => 1,
                'labels' => ['Backend/API', 'Payment/Ongkir'],
            ],
            [
                'title' => 'Web Storefront: Homepage Lookbook, Katalog & Filter Multi-Atribut',
                'desc' => "Halaman utama Clothindo dengan banner koleksi musiman, section Flash Sale countdown, katalog responsif, dan filter cepat ukuran/warna.",
                'ms' => 'ms2',
                'sp' => 'sp4',
                'status' => 'done',
                'priority' => 'high',
                'assignee' => 'frontend',
                'co' => ['uiux'],
                'pts' => 8,
                'hrs' => 16,
                'start' => -9,
                'due' => -2,
                'labels' => ['Web Frontend'],
            ],
            [
                'title' => 'Web Storefront: Halaman Detail Produk, Size Guide & Keranjang',
                'desc' => "Galeri foto zoom, pemilih varian warna & size dengan stok real-time, popup panduan ukuran, dan drawer keranjang belanja.",
                'ms' => 'ms2',
                'sp' => 'sp4',
                'status' => 'in_progress',
                'priority' => 'high',
                'assignee' => 'frontend',
                'co' => [],
                'pts' => 8,
                'hrs' => 14,
                'start' => -4,
                'due' => 3,
                'labels' => ['Web Frontend'],
            ],
            [
                'title' => 'Web Admin & Merchandising Portal (Produk, Order, Cetak Resi)',
                'desc' => "Dashboard admin Clothindo untuk kelola stok varian SKU, proses pesanan masuk, cetak label pengiriman, dan export laporan penjualan.",
                'ms' => 'ms2',
                'sp' => 'sp4',
                'status' => 'in_progress',
                'priority' => 'medium',
                'assignee' => 'frontend',
                'co' => ['backend'],
                'pts' => 8,
                'hrs' => 18,
                'start' => -2,
                'due' => 4,
                'labels' => ['Web Frontend', 'Backend/API'],
            ],

            // Sprint 5 — iOS App (SwiftUI)
            [
                'title' => '[iOS] Setup Project SwiftUI, Networking Layer & Keychain Auth',
                'desc' => "Arsitektur MVVM + async/await URLSession client, interceptor refresh token, dan penyimpanan sesi aman di iOS Keychain.",
                'ms' => 'ms3',
                'sp' => 'sp5',
                'status' => 'done',
                'priority' => 'high',
                'assignee' => 'ios',
                'co' => [],
                'pts' => 5,
                'hrs' => 10,
                'start' => -12,
                'due' => -6,
                'labels' => ['iOS'],
            ],
            [
                'title' => '[iOS] Home Feed, Lookbook Carousel & Pencarian Katalog',
                'desc' => "Implementasi beranda Clothindo iOS dengan banner promo, flash sale timer, kategori pria/wanita/unisex, dan pencarian instan.",
                'ms' => 'ms3',
                'sp' => 'sp5',
                'status' => 'review',
                'priority' => 'high',
                'assignee' => 'ios',
                'co' => ['uiux'],
                'pts' => 8,
                'hrs' => 14,
                'start' => -6,
                'due' => 1,
                'labels' => ['iOS', 'UI/UX'],
            ],
            [
                'title' => '[iOS] Product Detail, Size Picker Sheet & Wishlist Sync',
                'desc' => "Tampilan gallery swipe, bottom sheet pemilihan warna & ukuran, tabel size chart, dan tombol wishlist sinkron ke API.",
                'ms' => 'ms3',
                'sp' => 'sp5',
                'status' => 'in_progress',
                'priority' => 'urgent',
                'assignee' => 'ios',
                'co' => ['backend'],
                'pts' => 8,
                'hrs' => 16,
                'start' => -3,
                'due' => 4,
                'labels' => ['iOS'],
            ],
            [
                'title' => '[iOS] Checkout Flow, Apple Sign-In & APNs Push Notification',
                'desc' => "Integrasi alamat pengiriman, pilih kurir, halaman pembayaran QRIS/VA Midtrans WebView/SDK, serta deep link notifikasi status order.",
                'ms' => 'ms3',
                'sp' => 'sp5',
                'status' => 'todo',
                'priority' => 'high',
                'assignee' => 'ios',
                'co' => ['backend'],
                'pts' => 8,
                'hrs' => 16,
                'start' => 1,
                'due' => 6,
                'labels' => ['iOS', 'Payment/Ongkir'],
            ],

            // Sprint 6 — Android App (Kotlin / Jetpack Compose)
            [
                'title' => '[Android] Setup Jetpack Compose, Hilt DI & Retrofit API Client',
                'desc' => "Setup Clean Architecture Android (Kotlin, Hilt, Retrofit, EncryptedSharedPreferences) dengan modularisasi feature cart & catalog.",
                'ms' => 'ms3',
                'sp' => 'sp6',
                'status' => 'done',
                'priority' => 'high',
                'assignee' => 'android',
                'co' => [],
                'pts' => 5,
                'hrs' => 10,
                'start' => -7,
                'due' => -2,
                'labels' => ['Android'],
            ],
            [
                'title' => '[Android] Katalog Fashion, Filter Drawer & Detail Produk',
                'desc' => "LazyVerticalGrid katalog produk, bottom sheet filter ukuran/warna/harga, dan halaman detail dengan zoomable image viewer.",
                'ms' => 'ms3',
                'sp' => 'sp6',
                'status' => 'in_progress',
                'priority' => 'high',
                'assignee' => 'android',
                'co' => ['uiux'],
                'pts' => 8,
                'hrs' => 16,
                'start' => -2,
                'due' => 5,
                'labels' => ['Android', 'UI/UX'],
            ],
            [
                'title' => '[Android] Keranjang, Voucher & Checkout Pembayaran QRIS/GoPay',
                'desc' => "Halaman keranjang dengan apply kode voucher, pemilihan kurir ongkir, dan alur pembayaran deeplink e-Wallet / QRIS download.",
                'ms' => 'ms3',
                'sp' => 'sp6',
                'status' => 'in_progress',
                'priority' => 'urgent',
                'assignee' => 'android',
                'co' => ['backend'],
                'pts' => 8,
                'hrs' => 16,
                'start' => 0,
                'due' => 9,
                'labels' => ['Android', 'Payment/Ongkir'],
            ],
            [
                'title' => '[Android] Firebase Cloud Messaging (FCM) & Live Tracking Order',
                'desc' => "Notifikasi push promo flash sale dan perubahan status pengiriman (dikemas, dikirim, tiba) dengan deep link ke halaman lacak resi.",
                'ms' => 'ms3',
                'sp' => 'sp6',
                'status' => 'todo',
                'priority' => 'medium',
                'assignee' => 'android',
                'co' => [],
                'pts' => 5,
                'hrs' => 12,
                'start' => 4,
                'due' => 12,
                'labels' => ['Android'],
            ],

            // Sprint 7 — QA Testing & UAT
            [
                'title' => 'Penyusunan Test Case Matrix (Web, iOS & Android)',
                'desc' => "Dokumen skenario positif & negatif untuk registrasi, filter produk, checkout, pembatalan otomatis, refund, dan tracking resi.",
                'ms' => 'ms4',
                'sp' => 'sp7',
                'status' => 'done',
                'priority' => 'high',
                'assignee' => 'qa',
                'co' => ['lead'],
                'pts' => 5,
                'hrs' => 10,
                'start' => -2,
                'due' => 2,
                'labels' => ['Testing/QA'],
            ],
            [
                'title' => 'Pengujian Integrasi Pembayaran Sandbox & Webhook Idempotency',
                'desc' => "Verifikasi callback sukses, pending, expired, serta simulasi double-webhook Midtrans untuk memastikan order tidak terproses ganda.",
                'ms' => 'ms4',
                'sp' => 'sp7',
                'status' => 'in_progress',
                'priority' => 'urgent',
                'assignee' => 'qa',
                'co' => ['backend'],
                'pts' => 8,
                'hrs' => 12,
                'start' => 1,
                'due' => 10,
                'labels' => ['Testing/QA', 'Payment/Ongkir'],
            ],
            [
                'title' => 'Load Testing API Flash Sale (k6 — 1.000 Concurrent Users)',
                'desc' => "Simulasi flash sale dengan 1.000 user bersamaan untuk mengukur response time endpoint katalog & checkout serta validasi locking stok.",
                'ms' => 'ms4',
                'sp' => 'sp7',
                'status' => 'todo',
                'priority' => 'high',
                'assignee' => 'backend',
                'co' => ['qa'],
                'pts' => 5,
                'hrs' => 10,
                'start' => 8,
                'due' => 16,
                'labels' => ['Testing/QA', 'Backend/API'],
            ],
            [
                'title' => 'Cross-Device Regression Test (TestFlight iOS & Play Internal)',
                'desc' => "Pengujian pada iPhone SE/14/15 Pro, iPad, serta Android 11–15 berbagai resolusi layar sebelum sesi UAT bersama klien.",
                'ms' => 'ms4',
                'sp' => 'sp7',
                'status' => 'todo',
                'priority' => 'high',
                'assignee' => 'qa',
                'co' => ['ios', 'android'],
                'pts' => 8,
                'hrs' => 16,
                'start' => 12,
                'due' => 20,
                'labels' => ['Testing/QA', 'iOS', 'Android'],
            ],
            [
                'title' => 'Sesi UAT & Sign-Off Berita Acara Serah Terima dengan Clothindo',
                'desc' => "Demo langsung seluruh flow Web, iOS, dan Android kepada Pak Hendra & Ibu Clarissa untuk approval rilis production.",
                'ms' => 'ms4',
                'sp' => 'sp7',
                'status' => 'todo',
                'priority' => 'urgent',
                'assignee' => 'lead',
                'co' => ['qa', 'uiux'],
                'pts' => 5,
                'hrs' => 8,
                'start' => 20,
                'due' => 25,
                'labels' => ['Testing/QA', 'Planning'],
            ],

            // Sprint 8 — Release & Go-Live
            [
                'title' => 'Setup Production Server, SSL, Redis Cache & CDN Gambar Katalog',
                'desc' => "Konfigurasi production cluster, CDN S3/Cloudflare untuk foto lookbook resolusi tinggi, automated daily DB backup, dan Sentry alerting.",
                'ms' => 'ms5',
                'sp' => 'sp8',
                'status' => 'todo',
                'priority' => 'urgent',
                'assignee' => 'backend',
                'co' => ['lead'],
                'pts' => 8,
                'hrs' => 14,
                'start' => 26,
                'due' => 33,
                'labels' => ['Release/DevOps'],
            ],
            [
                'title' => 'Submission & Review Apple App Store Connect (iOS v1.0)',
                'desc' => "Persiapan screenshot iPhone/iPad, Privacy Nutrition Label, demo account reviewer Apple, dan pengajuan App Store Review.",
                'ms' => 'ms5',
                'sp' => 'sp8',
                'status' => 'todo',
                'priority' => 'urgent',
                'assignee' => 'ios',
                'co' => ['lead', 'uiux'],
                'pts' => 5,
                'hrs' => 10,
                'start' => 30,
                'due' => 40,
                'labels' => ['iOS', 'Release/DevOps'],
            ],
            [
                'title' => 'Rollout Google Play Store Production & Data Safety Form (Android v1.0)',
                'desc' => "Upload signed AAB, pengisian Data Safety & store listing Play Console, serta staged rollout 20% -> 100%.",
                'ms' => 'ms5',
                'sp' => 'sp8',
                'status' => 'todo',
                'priority' => 'high',
                'assignee' => 'android',
                'co' => ['lead'],
                'pts' => 5,
                'hrs' => 10,
                'start' => 30,
                'due' => 40,
                'labels' => ['Android', 'Release/DevOps'],
            ],
            [
                'title' => 'Go-Live Web Storefront, Handover Panduan Admin & Hypercare Monitoring',
                'desc' => "Switch DNS shop.clothindo.co.id ke production, training tim admin Clothindo, dan pemantauan traffic serta log transaksi 7 hari pertama.",
                'ms' => 'ms5',
                'sp' => 'sp8',
                'status' => 'todo',
                'priority' => 'high',
                'assignee' => 'lead',
                'co' => ['frontend', 'backend', 'qa'],
                'pts' => 5,
                'hrs' => 12,
                'start' => 40,
                'due' => 45,
                'labels' => ['Release/DevOps', 'Web Frontend'],
            ],

            // Standalone Task (Milestone only, tanpa Sprint — sesuai struktur Flovig)
            [
                'title' => 'Migrasi Data Awal 250 SKU Produk & Lookbook dari Tim Clothindo',
                'desc' => "Import CSV produk awal Clothindo (kaos, jaket denim, kemeja linen, celana chino) beserta foto studio dan stok per ukuran ke staging & production.",
                'ms' => 'ms2',
                'sp' => null,
                'status' => 'review',
                'priority' => 'medium',
                'assignee' => 'frontend',
                'co' => ['backend'],
                'pts' => 5,
                'hrs' => 8,
                'start' => -5,
                'due' => 5,
                'labels' => ['Web Frontend', 'Backend/API'],
            ],
        ];

        foreach ($taskSpecs as $idx => $spec) {
            $status = $spec['status'];
            $boardCol = $colMap[$status] ?? $colMap['todo'];
            $isDone = $status === 'done';

            $task = Task::updateOrCreate(
                ['project_id' => $project->id, 'title' => $spec['title']],
                [
                    'milestone_id' => $milestones[$spec['ms']]->id,
                    'sprint_id' => $spec['sp'] ? $sprints[$spec['sp']]->id : null,
                    'description' => $spec['desc'],
                    'assigned_to' => $this->members[$spec['assignee']]->id,
                    'created_by' => $leadId,
                    'status' => $status,
                    'completed_at' => $isDone ? now()->subDays(max(1, abs($spec['due']))) : null,
                    'board_column_id' => $boardCol?->id,
                    'priority' => $spec['priority'],
                    'start_date' => now()->addDays($spec['start'])->toDateString(),
                    'due_date' => now()->addDays($spec['due'])->toDateString(),
                    'estimated_hours' => $spec['hrs'],
                    'story_points' => $spec['pts'],
                    'sort_order' => $idx + 1,
                ]
            );

            // Multi-assignee (primary + co-assignees)
            $memberIds = collect([$this->members[$spec['assignee']]->id])
                ->merge(collect($spec['co'])->map(fn($k) => $this->members[$k]->id))
                ->unique()
                ->values()
                ->all();
            $task->members()->sync($memberIds);

            // Labels
            $task->labels()->sync($lid($spec['labels']));

            $this->tasks[$spec['title']] = $task;
        }

        $this->command->info('  ✓ ' . count($this->tasks) . ' tasks created & assigned across all members');
    }

    private function seedTaskDetails(Project $project): void
    {
        // 1. Checklists (Definition of Done)
        $checklists = [
            'Integrasi Payment Gateway Midtrans (QRIS, VA, Kartu & e-Wallet)' => [
                'Definition of Done' => [
                    ['title' => 'Generate Snap Token & QRIS via Core API', 'done' => true, 'by' => 'backend'],
                    ['title' => 'Verifikasi Signature Key webhook Midtrans', 'done' => true, 'by' => 'backend'],
                    ['title' => 'Auto-release stok jika payment expired', 'done' => true, 'by' => 'backend'],
                    ['title' => 'Unit & feature test skenario settlement/expire', 'done' => true, 'by' => 'qa'],
                ],
            ],
            '[iOS] Product Detail, Size Picker Sheet & Wishlist Sync' => [
                'iOS Implementation Checklist' => [
                    ['title' => 'Swipeable product photo carousel + pinch zoom', 'done' => true, 'by' => 'ios'],
                    ['title' => 'Size selector bottom sheet (S, M, L, XL, XXL)', 'done' => true, 'by' => 'ios'],
                    ['title' => 'Disable tombol beli saat varian stok = 0', 'done' => false, 'by' => null],
                    ['title' => 'Sync tombol wishlist dengan state global app', 'done' => false, 'by' => null],
                ],
            ],
            '[Android] Keranjang, Voucher & Checkout Pembayaran QRIS/GoPay' => [
                'Android Checkout Checklist' => [
                    ['title' => 'Update quantity item keranjang dengan debounce', 'done' => true, 'by' => 'android'],
                    ['title' => 'Input & validasi kode voucher promo Clothindo', 'done' => true, 'by' => 'android'],
                    ['title' => 'Simpan QRIS image ke galeri perangkat', 'done' => false, 'by' => null],
                    ['title' => 'Handle deeplink return dari aplikasi GoPay/ShopeePay', 'done' => false, 'by' => null],
                ],
            ],
            'Web Storefront: Halaman Detail Produk, Size Guide & Keranjang' => [
                'Frontend Checklist' => [
                    ['title' => 'Hover preview varian warna di kartu produk', 'done' => true, 'by' => 'frontend'],
                    ['title' => 'Modal Size Chart (cm) responsif mobile & desktop', 'done' => true, 'by' => 'frontend'],
                    ['title' => 'Slide-over cart drawer dengan estimasi subtotal', 'done' => false, 'by' => null],
                ],
            ],
        ];

        foreach ($checklists as $taskTitle => $groups) {
            $task = $this->tasks[$taskTitle] ?? null;
            if (!$task) {
                continue;
            }
            $gOrder = 0;
            foreach ($groups as $groupTitle => $items) {
                $cl = TaskChecklist::updateOrCreate(
                    ['task_id' => $task->id, 'title' => $groupTitle],
                    ['sort_order' => $gOrder++]
                );
                $iOrder = 0;
                foreach ($items as $item) {
                    TaskChecklistItem::updateOrCreate(
                        ['checklist_id' => $cl->id, 'title' => $item['title']],
                        [
                            'is_done' => $item['done'],
                            'sort_order' => $iOrder++,
                            'completed_at' => $item['done'] ? now()->subDays(rand(1, 5)) : null,
                            'completed_by' => $item['done'] && $item['by'] ? $this->members[$item['by']]->id : null,
                        ]
                    );
                }
            }
        }

        // 2. Task Link Attachments
        $attMap = [
            'Design System & UI Kit Clothindo di Figma' => [
                ['name' => 'Figma — Clothindo Design System & Tokens', 'url' => 'https://www.figma.com/file/clothindo-design-system-v1'],
            ],
            'Hi-Fi Mobile Screens (iOS Human Interface & Material 3)' => [
                ['name' => 'Figma — Clothindo iOS & Android Screens', 'url' => 'https://www.figma.com/file/clothindo-mobile-apps'],
            ],
            'Setup Repository, Docker, CI/CD & API Documentation (OpenAPI)' => [
                ['name' => 'Swagger API Staging Docs', 'url' => 'https://api-staging.clothindo.co.id/docs'],
                ['name' => 'GitHub Repository Clothindo', 'url' => 'https://github.com/suksesintijaya/clothindo-marketplace'],
            ],
            'Integrasi Payment Gateway Midtrans (QRIS, VA, Kartu & e-Wallet)' => [
                ['name' => 'Midtrans Snap Sandbox Reference', 'url' => 'https://docs.midtrans.com/docs/snap-integration-guide'],
            ],
            '[iOS] Home Feed, Lookbook Carousel & Pencarian Katalog' => [
                ['name' => 'TestFlight Build #42 (Internal QA)', 'url' => 'https://testflight.apple.com/join/clothindo-demo'],
            ],
        ];

        foreach ($attMap as $taskTitle => $items) {
            $task = $this->tasks[$taskTitle] ?? null;
            if (!$task) {
                continue;
            }
            foreach ($items as $item) {
                TaskAttachment::updateOrCreate(
                    ['task_id' => $task->id, 'url' => $item['url']],
                    [
                        'type' => 'link',
                        'file_name' => $item['name'],
                        'created_by' => $task->assigned_to,
                    ]
                );
            }
        }

        // 3. Task Comments
        $comments = [
            'Integrasi Payment Gateway Midtrans (QRIS, VA, Kartu & e-Wallet)' => [
                ['by' => 'backend', 'body' => 'Webhook Midtrans sudah lolos test idempotency dan signature check. Status `settlement` langsung trigger pengurangan stok permanen & email invoice.'],
                ['by' => 'qa', 'body' => 'Confirmed! Sudah saya uji dengan simulasi VA BCA, QRIS, dan GoPay di sandbox. Semua status terupdate < 2 detik.'],
            ],
            'Web Storefront: Halaman Detail Produk, Size Guide & Keranjang' => [
                ['by' => 'frontend', 'body' => 'Popup Size Guide sudah mengikuti tabel ukuran resmi Clothindo (S–XXL). Tinggal polish animasi cart drawer di mobile Safari.'],
                ['by' => 'uiux', 'body' => 'Mantap @Sinta! Tolong pastikan kontras badge "Stok Tinggal 2" pakai warna amber agar tetap terbaca jelas.'],
            ],
            '[iOS] Product Detail, Size Picker Sheet & Wishlist Sync' => [
                ['by' => 'ios', 'body' => 'Bottom sheet pemilih ukuran sudah smooth di iPhone 15 & iPhone SE. Lagi beresin edge case stok habis saat switch warna.'],
                ['by' => 'lead', 'body' => 'Targetkan build TestFlight baru malam ini ya @Dimas supaya besok pagi bisa dicek Tari dan tim Clothindo.'],
            ],
            '[Android] Keranjang, Voucher & Checkout Pembayaran QRIS/GoPay' => [
                ['by' => 'android', 'body' => 'Validasi voucher `CLOTHINDO20` sudah berjalan di Compose UI. Sedang testing intent deeplink kembali dari aplikasi GoPay ke app kita.'],
            ],
        ];

        foreach ($comments as $taskTitle => $entries) {
            $task = $this->tasks[$taskTitle] ?? null;
            if (!$task) {
                continue;
            }
            foreach ($entries as $entry) {
                TaskComment::updateOrCreate(
                    ['task_id' => $task->id, 'user_id' => $this->members[$entry['by']]->id, 'body' => $entry['body']],
                    []
                );
            }
        }

        // 4. Task Dependencies
        $deps = [
            ['task' => 'Web Storefront: Halaman Detail Produk, Size Guide & Keranjang', 'depends_on' => 'API Katalog Produk Fashion, Filter Ukuran/Warna & Stok Realtime'],
            ['task' => '[iOS] Product Detail, Size Picker Sheet & Wishlist Sync', 'depends_on' => 'API Katalog Produk Fashion, Filter Ukuran/Warna & Stok Realtime'],
            ['task' => '[Android] Keranjang, Voucher & Checkout Pembayaran QRIS/GoPay', 'depends_on' => 'Integrasi Payment Gateway Midtrans (QRIS, VA, Kartu & e-Wallet)'],
            ['task' => 'Sesi UAT & Sign-Off Berita Acara Serah Terima dengan Clothindo', 'depends_on' => 'Cross-Device Regression Test (TestFlight iOS & Play Internal)'],
        ];

        foreach ($deps as $dep) {
            $t = $this->tasks[$dep['task']] ?? null;
            $d = $this->tasks[$dep['depends_on']] ?? null;
            if ($t && $d) {
                TaskDependency::firstOrCreate(
                    ['task_id' => $t->id, 'depends_on_task_id' => $d->id],
                    ['type' => 'finish_to_start']
                );
            }
        }

        $this->command->info('  ✓ Task checklists, attachments, comments & dependencies seeded');
    }

    private function seedTimeLogs(): void
    {
        $logSpecs = [
            ['task' => 'Finalisasi BRD & Scope MVP Clothindo Marketplace', 'user' => 'lead', 'days_ago' => 38, 'hour' => 9, 'mins' => 240, 'note' => 'Workshop requirement & scoping MVP bersama owner Clothindo.'],
            ['task' => 'Perancangan ERD Database Produk, SKU Varian & Order', 'user' => 'backend', 'days_ago' => 36, 'hour' => 10, 'mins' => 300, 'note' => 'Desain relasi produk-varian-stok dan optimasi indeks query.'],
            ['task' => 'Design System & UI Kit Clothindo di Figma', 'user' => 'uiux', 'days_ago' => 29, 'hour' => 9, 'mins' => 360, 'note' => 'Pembuatan komponen typography, color token, dan card fashion.'],
            ['task' => 'API Katalog Produk Fashion, Filter Ukuran/Warna & Stok Realtime', 'user' => 'backend', 'days_ago' => 14, 'hour' => 13, 'mins' => 330, 'note' => 'Implementasi filter multi-atribut & pessimistic stock lock.'],
            ['task' => 'Integrasi Payment Gateway Midtrans (QRIS, VA, Kartu & e-Wallet)', 'user' => 'backend', 'days_ago' => 5, 'hour' => 9, 'mins' => 270, 'note' => 'Integrasi Snap & callback handler webhook Midtrans.'],
            ['task' => 'Web Storefront: Homepage Lookbook, Katalog & Filter Multi-Atribut', 'user' => 'frontend', 'days_ago' => 4, 'hour' => 10, 'mins' => 240, 'note' => 'Build responsive grid lookbook & flash sale countdown timer.'],
            ['task' => 'Web Storefront: Halaman Detail Produk, Size Guide & Keranjang', 'user' => 'frontend', 'days_ago' => 1, 'hour' => 9, 'mins' => 210, 'note' => 'Integrasi popup size chart dan slide-over cart drawer.'],
            ['task' => '[iOS] Home Feed, Lookbook Carousel & Pencarian Katalog', 'user' => 'ios', 'days_ago' => 3, 'hour' => 10, 'mins' => 270, 'note' => 'Implementasi SwiftUI LazyVGrid & shimmer loading state.'],
            ['task' => '[iOS] Product Detail, Size Picker Sheet & Wishlist Sync', 'user' => 'ios', 'days_ago' => 1, 'hour' => 13, 'mins' => 195, 'note' => 'Build bottom sheet size picker & sinkronisasi wishlist API.'],
            ['task' => '[Android] Katalog Fashion, Filter Drawer & Detail Produk', 'user' => 'android', 'days_ago' => 2, 'hour' => 9, 'mins' => 240, 'note' => 'Compose filter sheet & image zoom gallery.'],
            ['task' => '[Android] Keranjang, Voucher & Checkout Pembayaran QRIS/GoPay', 'user' => 'android', 'days_ago' => 0, 'hour' => 8, 'mins' => 150, 'note' => 'Implementasi apply kode voucher & checkout summary.'],
            ['task' => 'Pengujian Integrasi Pembayaran Sandbox & Webhook Idempotency', 'user' => 'qa', 'days_ago' => 1, 'hour' => 14, 'mins' => 180, 'note' => 'Test skenario settlement, pending, dan expired di Midtrans sandbox.'],
        ];

        foreach ($logSpecs as $spec) {
            $task = $this->tasks[$spec['task']] ?? null;
            $user = $this->members[$spec['user']] ?? null;
            if (!$task || !$user) {
                continue;
            }
            $start = now()->subDays($spec['days_ago'])->setTime($spec['hour'], 0, 0);
            TimeLog::updateOrCreate(
                ['task_id' => $task->id, 'user_id' => $user->id, 'started_at' => $start],
                [
                    'ended_at' => $start->copy()->addMinutes($spec['mins']),
                    'minutes' => $spec['mins'],
                    'notes' => $spec['note'],
                    'is_running' => false,
                ]
            );
        }

        $this->command->info('  ✓ 12 time log entries seeded for Timesheet tab');
    }

    /** @param array<string, Milestone> $milestones */
    private function seedRecurringTasks(Project $project, array $milestones): void
    {
        $lead = $this->members['lead'];

        $defs = [
            [
                'title' => 'Weekly Sprint Sync & Demo Progress ke Tim Clothindo',
                'description' => 'Rapat mingguan setiap Jumat pukul 14:00 WIB untuk review demo Web, iOS, dan Android bersama Pak Hendra & Ibu Clarissa.',
                'milestone_id' => $milestones['ms2']->id,
                'assigned_to' => $lead->id,
                'frequency' => 'weekly',
                'day_of_week' => 5,
                'priority' => 'high',
                'estimated_hours' => 2,
                'due_offset_days' => 1,
            ],
            [
                'title' => 'Daily Monitoring Crashlytics Mobile & Error Log API Staging',
                'description' => 'Pengecekan harian error rate API, Firebase Crashlytics Android, dan Xcode Organizer iOS.',
                'milestone_id' => $milestones['ms4']->id,
                'assigned_to' => $this->members['qa']->id,
                'frequency' => 'daily',
                'day_of_week' => null,
                'priority' => 'medium',
                'estimated_hours' => 1,
                'due_offset_days' => 0,
            ],
            [
                'title' => 'Biweekly Release Build (TestFlight iOS & Play Internal Android)',
                'description' => 'Upload build terbaru ke TestFlight dan Play Console Internal Testing untuk tim QA & Client.',
                'milestone_id' => $milestones['ms3']->id,
                'assigned_to' => $this->members['ios']->id,
                'frequency' => 'biweekly',
                'day_of_week' => 3,
                'priority' => 'high',
                'estimated_hours' => 3,
                'due_offset_days' => 2,
            ],
        ];

        foreach ($defs as $def) {
            RecurringTaskDefinition::updateOrCreate(
                ['project_id' => $project->id, 'title' => $def['title']],
                [
                    ...$def,
                    'is_active' => true,
                    'last_generated_at' => now()->subDays(3)->toDateString(),
                    'created_by' => $lead->id,
                ]
            );
        }

        $this->command->info('  ✓ 3 recurring task definitions seeded');
    }

    /** @param array<string, Milestone> $milestones */
    private function seedTickets(Project $project, array $milestones): void
    {
        $slaByPriority = SlaPolicy::whereNull('project_id')->get()->keyBy('priority');

        $ticketSpecs = [
            [
                'key' => 't1',
                'title' => '[iOS] App crash saat memilih ukuran XL pada produk Jacket Denim Wash',
                'desc' => 'Saat membuka produk Clothindo Jacket Denim Wash di iOS 18 dan tap chip ukuran XL yang stoknya 0, sheet langsung force close.',
                'type' => 'bug',
                'err' => 'frontend',
                'priority' => 'critical',
                'status' => 'in_progress',
                'ms' => 'ms3',
                'reporter' => 'merch',
                'assignee' => 'ios',
                'co' => ['qa'],
                'solution' => null,
                'created_ago' => 2,
                'comments' => [
                    ['user' => 'qa', 'body' => 'Sudah direproduksi di iPhone 15 Pro (TestFlight #42). Crash log menunjukkan nil unwrap pada `variant.discountPrice`.'],
                    ['user' => 'ios', 'body' => 'Root cause ketemu! Sedang tambah guard optional handling dan disable state untuk SKU stok 0.'],
                ],
                'checklists' => [
                    ['body' => 'Reproduce di simulator & device iOS 18', 'done' => true],
                    ['body' => 'Fix nil unwrap di SizePickerViewModel.swift', 'done' => true],
                    ['body' => 'Verifikasi QA di TestFlight build #43', 'done' => false],
                ],
            ],
            [
                'key' => 't2',
                'title' => '[Web] Harga diskon Flash Sale belum sinkron di ringkasan Keranjang',
                'desc' => 'Di halaman detail produk harga tampil Rp 179.000 (diskon flash sale), namun saat masuk ke keranjang masih menampilkan harga normal Rp 249.000.',
                'type' => 'bug',
                'err' => 'frontend',
                'priority' => 'high',
                'status' => 'pending_review',
                'ms' => 'ms2',
                'reporter' => 'owner',
                'assignee' => 'frontend',
                'co' => ['backend'],
                'solution' => 'Sinkronisasi state harga promo dari endpoint `/api/v1/cart` dan clear cache local storage saat event flash sale aktif.',
                'created_ago' => 3,
                'comments' => [
                    ['user' => 'frontend', 'body' => 'Sudah diperbaiki di PR #118, keranjang sekarang selalu baca `effective_price` dari server. Mohon review @Tari.'],
                ],
                'checklists' => [
                    ['body' => 'Update kalkulasi effective_price di cart store', 'done' => true],
                    ['body' => 'Regression test checkout flash sale', 'done' => false],
                ],
            ],
            [
                'key' => 't3',
                'title' => '[Android] Deep link push notification promo mengarah ke Home bukan Detail Produk',
                'desc' => 'Ketika user klik notifikasi promo FCM di Android 14, aplikasi terbuka ke tab Home dan tidak langsung menuju produk yang dipromosikan.',
                'type' => 'issue',
                'err' => 'integration',
                'priority' => 'high',
                'status' => 'assigned',
                'ms' => 'ms3',
                'reporter' => 'merch',
                'assignee' => 'android',
                'co' => [],
                'solution' => null,
                'created_ago' => 1,
                'comments' => [
                    ['user' => 'android', 'body' => 'Payload `product_slug` dari FCM perlu diparsing di `MainActivity.onNewIntent`. Lagi dikerjakan hari ini.'],
                ],
                'checklists' => [
                    ['body' => 'Parsing intent extras saat cold start & warm start', 'done' => false],
                    ['body' => 'Test deeplink via Firebase Console', 'done' => false],
                ],
            ],
            [
                'key' => 't4',
                'title' => '[Backend] Webhook Midtrans timeout saat simulasi 100 checkout bersamaan',
                'desc' => 'Saat load test checkout, beberapa callback notification Midtrans mengalami timeout > 5 detik karena proses generate invoice PDF dijalankan sinkron.',
                'type' => 'performance',
                'err' => 'backend',
                'priority' => 'critical',
                'status' => 'resolved',
                'ms' => 'ms2',
                'reporter' => 'qa',
                'assignee' => 'backend',
                'co' => ['lead'],
                'solution' => 'Pindahkan generasi PDF invoice & pengiriman email konfirmasi ke Laravel Queue (Redis worker) sehingga webhook merespons 200 OK dalam < 80ms.',
                'created_ago' => 6,
                'comments' => [
                    ['user' => 'backend', 'body' => 'Invoice PDF & notifikasi email sudah dipindah ke async queue job. Latency webhook turun dari 5.2s menjadi 65ms.'],
                    ['user' => 'qa', 'body' => 'Verified di staging load test 200 concurrent orders, 100% callback sukses tanpa retry!'],
                ],
                'checklists' => [
                    ['body' => 'Dispatch GenerateInvoiceJob ke Redis queue', 'done' => true],
                    ['body' => 'Re-test 200 concurrent Midtrans callbacks', 'done' => true],
                ],
            ],
            [
                'key' => 't5',
                'title' => '[Web] Gambar Lookbook kurang tajam & tidak lazy-load di Safari Mobile',
                'desc' => 'Beberapa banner lookbook pada resolusi Retina terlihat agak blur dan memuat seluruh gambar sekaligus saat awal buka halaman.',
                'type' => 'enhancement',
                'err' => 'frontend',
                'priority' => 'medium',
                'status' => 'open',
                'ms' => 'ms2',
                'reporter' => 'owner',
                'assignee' => 'frontend',
                'co' => ['uiux'],
                'solution' => null,
                'created_ago' => 1,
                'comments' => [],
                'checklists' => [],
            ],
            [
                'key' => 't6',
                'title' => '[Security] Tambahkan rate-limit ketat pada endpoint OTP & Redeem Voucher',
                'desc' => 'Perlu pembatasan maksimal 5 percobaan per menit per IP/User pada endpoint verifikasi OTP dan redeem kode voucher untuk mencegah brute-force.',
                'type' => 'security',
                'err' => 'api',
                'priority' => 'high',
                'status' => 'in_progress',
                'ms' => 'ms4',
                'reporter' => 'lead',
                'assignee' => 'backend',
                'co' => ['qa'],
                'solution' => null,
                'created_ago' => 2,
                'comments' => [
                    ['user' => 'backend', 'body' => 'Sudah pasang custom RateLimiter Laravel `otp-verify` & `voucher-redeem` (5 req/menit), tinggal tulis feature test-nya.'],
                ],
                'checklists' => [],
            ],
            [
                'key' => 't7',
                'title' => '[Backend] Query filter multi-atribut (Warna + Ukuran + Harga) lambat > 1.8s',
                'desc' => 'Saat memilih 3 filter sekaligus pada halaman kategori Pria, query Eloquent memakan waktu 1.8 detik di staging.',
                'type' => 'performance',
                'err' => 'database',
                'priority' => 'medium',
                'status' => 'closed',
                'ms' => 'ms2',
                'reporter' => 'qa',
                'assignee' => 'backend',
                'co' => [],
                'solution' => 'Menambahkan composite index `(product_id, color_code, size_code, stock)` pada tabel `product_variants` dan eager load gambar utama.',
                'created_ago' => 8,
                'comments' => [
                    ['user' => 'backend', 'body' => 'Composite index applied. Execution time turun dari 1.84s menjadi 42ms.'],
                ],
                'checklists' => [],
            ],
            [
                'key' => 't8',
                'title' => '[Cross-Platform] Sinkronisasi badge jumlah Keranjang antara Web, iOS & Android',
                'desc' => 'Jika user menambah item di Web lalu membuka aplikasi iOS/Android dengan akun yang sama, badge keranjang butuh pull-to-refresh agar terupdate.',
                'type' => 'enhancement',
                'err' => 'api',
                'priority' => 'low',
                'status' => 'open',
                'ms' => 'ms3',
                'reporter' => 'merch',
                'assignee' => 'ios',
                'co' => ['android'],
                'solution' => null,
                'created_ago' => 0,
                'comments' => [],
                'checklists' => [],
            ],
        ];

        foreach ($ticketSpecs as $spec) {
            $sla = $slaByPriority->get($spec['priority']);
            $createdAt = now()->subDays($spec['created_ago']);
            $isResolved = in_array($spec['status'], ['resolved', 'closed'], true);

            $ticket = BugTicket::updateOrCreate(
                ['project_id' => $project->id, 'title' => $spec['title']],
                [
                    'milestone_id' => $milestones[$spec['ms']]->id,
                    'reporter_id' => $this->clients[$spec['reporter']]->id ?? $this->members[$spec['reporter']]->id,
                    'assignee_id' => $this->members[$spec['assignee']]->id,
                    'description' => $spec['desc'],
                    'type' => $spec['type'],
                    'error_category' => $spec['err'],
                    'solution' => $spec['solution'],
                    'priority' => $spec['priority'],
                    'status' => $spec['status'],
                    'sla_policy_id' => $sla?->id,
                    'sla_due_at' => $sla ? $createdAt->copy()->addMinutes($sla->resolution_minutes) : null,
                    'sla_breached' => false,
                    'resolved_at' => $isResolved ? $createdAt->copy()->addHours(3) : null,
                    'closed_at' => $spec['status'] === 'closed' ? $createdAt->copy()->addHours(6) : null,
                ]
            );

            // Multi-assignee
            $assigneeIds = collect([$this->members[$spec['assignee']]->id])
                ->merge(collect($spec['co'])->map(fn($k) => $this->members[$k]->id))
                ->unique()
                ->values()
                ->all();
            $ticket->assignees()->sync($assigneeIds);

            // Watchers
            TicketWatcher::firstOrCreate(['ticket_id' => $ticket->id, 'user_id' => $this->members['lead']->id]);
            TicketWatcher::firstOrCreate(['ticket_id' => $ticket->id, 'user_id' => $this->owner->id]);

            // Comments
            foreach ($spec['comments'] as $c) {
                TicketComment::updateOrCreate(
                    ['ticket_id' => $ticket->id, 'user_id' => $this->members[$c['user']]->id, 'body' => $c['body']],
                    []
                );
            }

            // Checklists
            foreach ($spec['checklists'] as $idx => $cl) {
                TicketChecklist::updateOrCreate(
                    ['ticket_id' => $ticket->id, 'body' => $cl['body']],
                    [
                        'is_done' => $cl['done'],
                        'sort_order' => $idx + 1,
                        'created_by' => $this->members[$spec['assignee']]->id,
                    ]
                );
            }

            // History
            TicketHistory::firstOrCreate(
                ['ticket_id' => $ticket->id, 'field_changed' => 'status', 'new_value' => $spec['status']],
                [
                    'actor_id' => $this->members[$spec['assignee']]->id,
                    'old_value' => 'open',
                    'description' => "Status ticket diperbarui ke {$spec['status']}.",
                ]
            );

            $this->tickets[$spec['key']] = $ticket;
        }

        // Link related tickets & SLA log sample
        if (isset($this->tickets['t1'], $this->tickets['t8'])) {
            TicketLink::firstOrCreate(
                ['source_ticket_id' => $this->tickets['t1']->id, 'target_ticket_id' => $this->tickets['t8']->id, 'link_type' => 'relates_to'],
                ['created_by' => $this->members['qa']->id]
            );
        }
        if (isset($this->tickets['t4'])) {
            SlaLog::firstOrCreate(
                ['ticket_id' => $this->tickets['t4']->id, 'event_type' => 'warning'],
                ['actor_id' => $this->members['backend']->id, 'notes' => 'Mendekati batas SLA 75%, tim backend segera deploy hotfix queue.']
            );
        }

        $this->command->info('  ✓ 8 bug/enhancement tickets seeded with comments, checklists, watchers & SLA');
    }

    private function seedFiles(Project $project): void
    {
        $folders = [
            '01-Planning & Brief',
            '02-UI-UX Design',
            '03-API & Architecture',
            '04-Mobile Builds (iOS & Android)',
            '05-QA & UAT Reports',
            '06-Release & Handover',
        ];

        foreach ($folders as $path) {
            ProjectFolder::firstOrCreate(
                ['project_id' => $project->id, 'path' => $path],
                ['created_by' => $this->members['lead']->id]
            );
        }

        $dir = "project-files/{$project->id}";

        $realFiles = [
            [
                'folder' => '01-Planning & Brief',
                'name' => 'Clothindo_BRD_Scope_MVP_v1.2.md',
                'mime' => 'text/markdown',
                'by' => 'lead',
                'desc' => 'Business Requirement Document resmi proyek Clothindo Fashion Marketplace (Web, iOS & Android).',
                'content' => "# BRD — Clothindo Fashion Marketplace\n\n## Tujuan\nMembangun kanal penjualan digital resmi brand Clothindo (Web Storefront, iOS, Android) dengan pengalaman belanja cepat, manajemen varian ukuran/warna akurat, serta pembayaran & ongkir terintegrasi.\n\n## Scope MVP\n1. Katalog Fashion & Lookbook\n2. Varian Warna & Ukuran (XS–XXL) + Size Chart\n3. Flash Sale & Kode Voucher\n4. Checkout Midtrans (QRIS, VA, Kartu, e-Wallet) & Ongkir Otomatis\n5. Push Notification Status Pesanan (APNs & FCM)\n",
            ],
            [
                'folder' => '02-UI-UX Design',
                'name' => 'Clothindo_Brand_Palette.svg',
                'mime' => 'image/svg+xml',
                'by' => 'uiux',
                'desc' => 'Palet warna utama Clothindo (Obsidian, Warm Alabaster, Terracotta Accent, Sage).',
                'content' => '<svg xmlns="http://www.w3.org/2000/svg" width="800" height="240" viewBox="0 0 800 240"><rect width="800" height="240" fill="#FAF7F2"/><text x="32" y="42" font-family="sans-serif" font-size="22" font-weight="bold" fill="#18181B">Clothindo Fashion Marketplace — Brand Color Palette</text><rect x="32" y="70" width="160" height="120" rx="12" fill="#18181B"/><text x="48" y="212" font-family="sans-serif" font-size="13" fill="#18181B">Obsidian #18181B</text><rect x="216" y="70" width="160" height="120" rx="12" fill="#C2593F"/><text x="232" y="212" font-family="sans-serif" font-size="13" fill="#18181B">Terracotta #C2593F</text><rect x="400" y="70" width="160" height="120" rx="12" fill="#E6DFD3" stroke="#D4CBC0"/><text x="416" y="212" font-family="sans-serif" font-size="13" fill="#18181B">Sand #E6DFD3</text><rect x="584" y="70" width="160" height="120" rx="12" fill="#4A6B5D"/><text x="600" y="212" font-family="sans-serif" font-size="13" fill="#18181B">Sage #4A6B5D</text></svg>',
            ],
            [
                'folder' => '03-API & Architecture',
                'name' => 'API_Contract_Clothindo_v2.json',
                'mime' => 'application/json',
                'by' => 'backend',
                'desc' => 'Spesifikasi OpenAPI endpoint Auth, Katalog Produk, Keranjang, Checkout & Webhook.',
                'content' => json_encode([
                    'openapi' => '3.0.3',
                    'info' => ['title' => 'Clothindo Marketplace API', 'version' => '2.0.0'],
                    'servers' => [['url' => 'https://api-staging.clothindo.co.id/api/v1']],
                    'paths' => [
                        '/products' => ['get' => ['summary' => 'List fashion products with size/color filters']],
                        '/cart/items' => ['post' => ['summary' => 'Add SKU variant to cart']],
                        '/checkout' => ['post' => ['summary' => 'Create order & Midtrans payment token']],
                        '/orders/{code}/tracking' => ['get' => ['summary' => 'Live courier tracking']],
                    ],
                ], JSON_PRETTY_PRINT),
            ],
            [
                'folder' => '03-API & Architecture',
                'name' => 'ERD_Database_Clothindo.txt',
                'mime' => 'text/plain',
                'by' => 'backend',
                'desc' => 'Ringkasan skema tabel inti database MySQL Clothindo.',
                'content' => "users -> addresses\nbrands / categories -> products -> product_variants (sku, color, size, stock, price)\nflash_sales -> flash_sale_items\ncarts -> cart_items -> orders -> order_items -> payments (midtrans) -> shipments (courier, waybill)\n",
            ],
            [
                'folder' => '05-QA & UAT Reports',
                'name' => 'QA_Test_Cases_Web_iOS_Android.csv',
                'mime' => 'text/csv',
                'by' => 'qa',
                'desc' => 'Matriks skenario pengujian fungsional lintas Web, iOS, dan Android.',
                'content' => "ID,Platform,Module,Scenario,Expected,Status\nTC-01,Web,Catalog,Filter ukuran M & warna Hitam,Hanya tampilkan produk varian tersedia,PASS\nTC-02,iOS,ProductDetail,Pilih varian stok 0,Tombol beli disabled & tampil label Habis,IN_PROGRESS\nTC-03,Android,Checkout,Apply voucher CLOTHINDO20,Potongan 20% muncul di total,PASS\nTC-04,Backend,Payment,Double webhook Midtrans,Order tetap diproses sekali (idempotent),PASS\n",
            ],
            [
                'folder' => '06-Release & Handover',
                'name' => 'Release_Checklist_AppStore_PlayStore.md',
                'mime' => 'text/markdown',
                'by' => 'lead',
                'desc' => 'Checklist pra-rilis untuk domain web production, Apple App Store, dan Google Play Store.',
                'content' => "# Release Checklist Clothindo v1.0\n- [x] SSL & DNS shop.clothindo.co.id siap\n- [x] Midtrans Production credentials terkonfigurasi\n- [ ] Apple App Store screenshots (6.7\" & 6.1\") & Reviewer demo login\n- [ ] Google Play Store AAB signed & Data Safety form approved\n- [ ] Smoke test order real Rp 10.000 di production\n",
            ],
        ];

        foreach ($realFiles as $rf) {
            $storedPath = "{$dir}/{$rf['name']}";
            Storage::disk('public')->put($storedPath, $rf['content']);
            $size = strlen($rf['content']);

            ProjectFile::updateOrCreate(
                ['project_id' => $project->id, 'original_name' => $rf['name']],
                [
                    'folder' => $rf['folder'],
                    'stored_name' => $storedPath,
                    'mime_type' => $rf['mime'],
                    'size' => $size,
                    'description' => $rf['desc'],
                    'uploaded_by' => $this->members[$rf['by']]->id,
                ]
            );
        }

        $links = [
            ['folder' => '02-UI-UX Design', 'title' => 'Figma — Master UI/UX Web, iOS & Android', 'url' => 'https://www.figma.com/file/clothindo-marketplace-master', 'by' => 'uiux', 'desc' => 'Link file Figma interaktif untuk seluruh screen Web dan Mobile.'],
            ['folder' => '03-API & Architecture', 'title' => 'Postman Collection — Clothindo Staging', 'url' => 'https://www.postman.com/suksesintijaya/clothindo-api', 'by' => 'backend', 'desc' => 'Koleksi request API siap pakai untuk tim Frontend & Mobile.'],
            ['folder' => '04-Mobile Builds (iOS & Android)', 'title' => 'TestFlight iOS Beta (Build #42)', 'url' => 'https://testflight.apple.com/join/clothindo-demo', 'by' => 'ios', 'desc' => 'Link undangan instalasi beta iOS untuk QA dan tim Clothindo.'],
            ['folder' => '04-Mobile Builds (iOS & Android)', 'title' => 'Firebase App Distribution — Android APK', 'url' => 'https://appdistribution.firebase.dev/i/clothindo-android', 'by' => 'android', 'desc' => 'Build APK Android internal testing terbaru.'],
        ];

        foreach ($links as $lk) {
            ProjectFile::updateOrCreate(
                ['project_id' => $project->id, 'original_name' => $lk['title']],
                [
                    'folder' => $lk['folder'],
                    'stored_name' => $lk['url'],
                    'mime_type' => 'link',
                    'size' => 0,
                    'description' => $lk['desc'],
                    'uploaded_by' => $this->members[$lk['by']]->id,
                ]
            );
        }

        $this->command->info('  ✓ 6 folders, 6 real files & 4 project links seeded');
    }

    private function seedKnowledgeBase(Project $project): void
    {
        $articles = [
            [
                'key' => 'brd',
                'title' => 'BRD — Clothindo Fashion Marketplace (Web, iOS & Android)',
                'category' => 'brd',
                'description' => 'Dokumen kebutuhan bisnis utama untuk marketplace fashion brand Clothindo lintas 3 platform.',
                'external_url' => 'https://docs.google.com/document/d/clothindo-brd-demo',
                'author' => 'lead',
                'is_pinned' => true,
                'tags' => ['brd', 'clothindo', 'scope', 'mvp'],
                'body' => "# Business Requirement Document — Clothindo\n\n## 1. Latar Belakang\nClothindo membutuhkan platform marketplace mandiri berbasis Web, iOS, dan Android agar pengalaman belanja pelanggan lebih personal dibanding marketplace umum, dengan kontrol penuh atas branding lookbook, flash sale, dan data pelanggan.\n\n## 2. Target Pengguna\n- **Customer (Pembeli)**: Jelajah koleksi, filter ukuran & warna, wishlist, checkout cepat.\n- **Admin & Merchandising Clothindo**: Kelola SKU varian, promo, proses order & resi.\n- **Curated Brand Partner (Phase 1.5)**: Tenant fashion lokal pilihan dengan manajemen stok mandiri.\n",
            ],
            [
                'key' => 'prd',
                'title' => 'PRD — Fitur Katalog Varian, Flash Sale & Checkout Multi-Kurir',
                'category' => 'prd',
                'description' => 'Detail user story, acceptance criteria, dan prioritas fitur untuk Sprint 1 hingga Sprint 8.',
                'external_url' => 'https://www.figma.com/file/clothindo-marketplace-master',
                'author' => 'lead',
                'is_pinned' => true,
                'tags' => ['prd', 'user-story', 'checkout', 'mobile'],
                'body' => "# Product Requirement Document\n\n## User Stories Utama\n1. Sebagai pembeli, saya dapat memilih warna dan ukuran (XS–XXL) serta melihat stok real-time sebelum masuk keranjang.\n2. Sebagai pembeli, saya dapat melihat Size Chart dalam satuan cm agar tidak salah pilih ukuran.\n3. Sebagai pembeli di iOS/Android, saya menerima push notification saat pesanan dikirim beserta nomor resi.\n4. Sebagai admin Clothindo, saya dapat membuat jadwal Flash Sale dengan batas kuota per SKU.\n",
            ],
            [
                'key' => 'fsd',
                'title' => 'FSD — Spesifikasi Modul Inventory Lock & Midtrans Webhook',
                'category' => 'fsd',
                'description' => 'Alur teknis penguncian stok saat checkout dan rekonsiliasi status pembayaran.',
                'external_url' => null,
                'author' => 'backend',
                'is_pinned' => false,
                'tags' => ['fsd', 'midtrans', 'inventory', 'webhook'],
                'body' => "# Functional Specification — Inventory & Payment\n\n- Saat user klik **Bayar Sekarang**, sistem melakukan atomic stock reservation selama 15 menit (QRIS/e-Wallet) atau 24 jam (Virtual Account).\n- Webhook Midtrans memverifikasi `SHA512(order_id + status_code + gross_amount + server_key)`.\n- Jika `transaction_status == 'expire'`, job otomatis mengembalikan stok SKU ke gudang.\n",
            ],
            [
                'key' => 'arch',
                'title' => 'System Architecture & API Spec (Laravel + SwiftUI + Jetpack Compose)',
                'category' => 'architecture',
                'description' => 'Arsitektur backend REST API, Redis queue, S3 CDN, serta standar integrasi iOS & Android.',
                'external_url' => 'https://github.com/suksesintijaya/clothindo-marketplace',
                'author' => 'backend',
                'is_pinned' => false,
                'tags' => ['architecture', 'api', 'ios', 'android', 'laravel'],
                'body' => "# Arsitektur Sistem Clothindo\n\n- **Backend**: Laravel 12 REST API + MySQL 8 + Redis (Cache & Queue) + Object Storage CDN.\n- **Web Storefront**: Responsive SSR/SPA dengan optimasi SEO OpenGraph & Core Web Vitals.\n- **iOS**: Swift 5.10 + SwiftUI + MVVM + APNs Push Notification.\n- **Android**: Kotlin + Jetpack Compose + Hilt + Firebase Cloud Messaging.\n",
            ],
            [
                'key' => 'mom1',
                'title' => 'MOM Kick-Off Meeting — PT Sukses Intijaya × Clothindo',
                'category' => 'mom',
                'description' => 'Notulen rapat kick-off penyelarasan timeline, PIC tiap divisi, dan target launch Q1 2027.',
                'external_url' => null,
                'author' => 'lead',
                'is_pinned' => false,
                'tags' => ['mom', 'kickoff', 'client'],
                'body' => "# Minutes of Meeting — Kick-Off\n**Peserta**: Rizki Wahyudi, Raka Pratama, Nadia Kusuma, Hendra Gunawan (Clothindo), Clarissa Tan (Clothindo).\n\n**Keputusan**:\n- Fokus scope MVP Clothindo Official + multi-platform Web, iOS, Android.\n- Payment gateway menggunakan Midtrans (QRIS, BCA/Mandiri/BNI VA, GoPay).\n- Demo sprint dilaksanakan rutin setiap hari Jumat pukul 14:00 WIB.\n",
            ],
            [
                'key' => 'guide',
                'title' => 'Panduan QA Testing, TestFlight iOS & Play Store Internal Track',
                'category' => 'guide',
                'description' => 'Langkah instalasi build beta bagi tim QA dan klien Clothindo beserta akun sandbox pembayaran.',
                'external_url' => 'https://testflight.apple.com/join/clothindo-demo',
                'author' => 'qa',
                'is_pinned' => false,
                'tags' => ['qa', 'testflight', 'android', 'uat'],
                'body' => "# Panduan Uji Coba Beta (iOS & Android)\n\n## iOS (TestFlight)\n1. Install aplikasi **TestFlight** di App Store.\n2. Buka link undangan build #42.\n\n## Android (Firebase App Distribution)\n1. Buka email undangan dari Firebase di HP Android.\n2. Download APK dan aktifkan izin install aplikasi uji coba.\n\n## Akun Uji Midtrans Sandbox\nGunakan simulator VA Midtrans untuk simulasi pembayaran sukses.\n",
            ],
        ];

        $createdArticles = [];
        foreach ($articles as $a) {
            $article = KbArticle::updateOrCreate(
                ['project_id' => $project->id, 'title' => $a['title']],
                [
                    'author_id' => $this->members[$a['author']]->id,
                    'category' => $a['category'],
                    'description' => $a['description'],
                    'external_url' => $a['external_url'],
                    'body' => $a['body'],
                    'tags' => $a['tags'],
                    'is_pinned' => $a['is_pinned'],
                    'version' => 1,
                ]
            );
            $createdArticles[$a['key']] = $article;
        }

        // Sub-article (nested) di bawah MOM
        if (isset($createdArticles['mom1'])) {
            KbArticle::updateOrCreate(
                ['project_id' => $project->id, 'title' => 'MOM Sprint 4 Review & Persiapan UAT Client'],
                [
                    'author_id' => $this->members['lead']->id,
                    'parent_id' => $createdArticles['mom1']->id,
                    'category' => 'mom',
                    'description' => 'Catatan review demo Web Storefront, iOS TestFlight #42 & Android checkout.',
                    'body' => "# MOM Sprint 4 Review\n\n- Klien menyetujui tampilan Lookbook Web dan bottom sheet size picker iOS.\n- Action item: selesaikan fitur Custom Size Finder (masuk request klien) setelah UAT MVP selesai atau di fase 1.1.\n",
                    'tags' => ['mom', 'sprint-review', 'uat'],
                    'is_pinned' => false,
                    'version' => 1,
                ]
            );
        }

        // Attachment pada artikel BRD
        if (isset($createdArticles['brd'])) {
            $kbPath = "kb-attachments/{$createdArticles['brd']->id}/Ringkasan_Eksekutif_Clothindo.txt";
            $kbContent = "Ringkasan Eksekutif Proyek Clothindo Fashion Marketplace\nVendor: PT Sukses Intijaya\nPlatform: Web, iOS, Android\nTarget Go-Live: Q1 2027\n";
            Storage::disk('public')->put($kbPath, $kbContent);

            KbArticleAttachment::updateOrCreate(
                ['article_id' => $createdArticles['brd']->id, 'original_name' => 'Ringkasan_Eksekutif_Clothindo.txt'],
                [
                    'stored_name' => $kbPath,
                    'mime_type' => 'text/plain',
                    'size' => strlen($kbContent),
                    'description' => 'Lampiran ringkasan eksekutif untuk presentasi manajemen Clothindo.',
                    'uploaded_by' => $this->members['lead']->id,
                ]
            );
        }

        $this->command->info('  ✓ 7 Knowledge Base articles (all categories + nested MOM + attachment) seeded');
    }

    private function seedChatAndForums(Project $project): void
    {
        // 1. Project Chat Messages
        $chatSpecs = [
            ['key' => 'm1', 'user' => $this->owner, 'mins' => 320, 'pinned' => true, 'reply_to' => null, 'body' => 'Halo tim PT Sukses Intijaya & tim Clothindo! Ruang chat ini kita pakai untuk update harian Web, iOS, Android, dan koordinasi menuju UAT & Release ya. Semangat semuanya! 🚀'],
            ['key' => 'm2', 'user' => $this->clients['owner'], 'mins' => 290, 'pinned' => false, 'reply_to' => 'm1', 'body' => 'Siap Pak Rizki! Kami dari Clothindo sangat antusias lihat progresnya. Untuk foto koleksi terbaru sudah di-upload Clarissa ke folder brief.'],
            ['key' => 'm3', 'user' => $this->members['lead'], 'mins' => 240, 'pinned' => false, 'reply_to' => null, 'body' => 'Update Sprint 4 & 5: Backend katalog & pembayaran Midtrans sudah ready di staging. Sinta lagi finishing Size Guide di Web, sementara Dimas & Fajar kebut detail produk & checkout mobile.'],
            ['key' => 'm4', 'user' => $this->members['backend'], 'mins' => 195, 'pinned' => false, 'reply_to' => null, 'body' => 'FYI tim Web & Mobile, Swagger API v2 sudah diperbarui termasuk field `effective_price` untuk harga diskon Flash Sale ya.'],
            ['key' => 'm5', 'user' => $this->members['frontend'], 'mins' => 160, 'pinned' => false, 'reply_to' => 'm4', 'body' => 'Noted @Bagas! Di Web Storefront harga flash sale sudah sinkron sampai ke cart drawer.'],
            ['key' => 'm6', 'user' => $this->members['ios'], 'mins' => 120, 'pinned' => false, 'reply_to' => null, 'body' => 'TestFlight iOS build #42 sudah rilis untuk internal QA. Lagi beresin ticket crash ukuran XL stok 0, malam ini naik build #43.'],
            ['key' => 'm7', 'user' => $this->members['android'], 'mins' => 90, 'pinned' => false, 'reply_to' => null, 'body' => 'Android Jetpack Compose sudah bisa apply voucher `CLOTHINDO20` dan generate QRIS! Besok lanjut test deeplink GoPay & FCM.'],
            ['key' => 'm8', 'user' => $this->members['qa'], 'mins' => 55, 'pinned' => false, 'reply_to' => null, 'body' => 'Hasil testing webhook Midtrans di staging aman 100% (200 concurrent callbacks lolos). Besok saya mulai regression test lintas device.'],
            ['key' => 'm9', 'user' => $this->clients['merch'], 'mins' => 25, 'pinned' => false, 'reply_to' => null, 'body' => 'Tim, saya juga baru submit 2 feature request baru (Notify Me Restock & Custom Size Finder) di menu Request ya. Mohon dicek apakah bisa masuk phase berikut.'],
            ['key' => 'm10', 'user' => $this->members['lead'], 'mins' => 10, 'pinned' => false, 'reply_to' => 'm9', 'body' => 'Sudah kami terima Bu Clarissa! Nanti di demo Jumat siang kita bahas estimasi & prioritasnya bersama Pak Rizki dan Pak Hendra.'],
        ];

        $msgs = [];
        foreach ($chatSpecs as $spec) {
            $parentId = $spec['reply_to'] && isset($msgs[$spec['reply_to']]) ? $msgs[$spec['reply_to']]->id : null;
            $msg = ProjectMessage::updateOrCreate(
                ['project_id' => $project->id, 'user_id' => $spec['user']->id, 'body' => $spec['body']],
                [
                    'parent_id' => $parentId,
                    'is_pinned' => $spec['pinned'],
                    'pinned_by' => $spec['pinned'] ? $this->owner->id : null,
                    'pinned_at' => $spec['pinned'] ? now()->subMinutes($spec['mins']) : null,
                ]
            );
            // Adjust timestamp so chat order looks chronological
            $ts = now()->subMinutes($spec['mins']);
            $msg->forceFill(['created_at' => $ts, 'updated_at' => $ts])->save();
            $msgs[$spec['key']] = $msg;
        }

        // Reactions & Reads
        if (isset($msgs['m1'], $msgs['m8'])) {
            MessageReaction::firstOrCreate(['message_id' => $msgs['m1']->id, 'user_id' => $this->members['lead']->id, 'emoji' => '🚀']);
            MessageReaction::firstOrCreate(['message_id' => $msgs['m1']->id, 'user_id' => $this->clients['owner']->id, 'emoji' => '👍']);
            MessageReaction::firstOrCreate(['message_id' => $msgs['m8']->id, 'user_id' => $this->owner->id, 'emoji' => '🎉']);
            MessageRead::firstOrCreate(['message_id' => $msgs['m1']->id, 'user_id' => $this->owner->id], ['read_at' => now()]);
        }

        // 2. Company Forums (untuk halaman /chat -> tab Forum)
        $allTeamIds = collect([$this->owner->id])
            ->merge(collect($this->members)->pluck('id'))
            ->unique()
            ->values()
            ->all();

        $forums = [
            [
                'name' => 'PT Sukses Intijaya — General',
                'desc' => 'Kanal pengumuman resmi, jadwal sprint demo, dan koordinasi internal PT Sukses Intijaya.',
                'messages' => [
                    ['user' => $this->owner, 'body' => 'Selamat datang di workspace Flovig PT Sukses Intijaya! Pastikan semua task dan timesheet terupdate sebelum demo klien Clothindo hari Jumat.'],
                    ['user' => $this->members['lead'], 'body' => 'Siap Pak! Seluruh tim engineering dan QA sudah aktif update progress di board masing-masing.'],
                ],
            ],
            [
                'name' => 'Clothindo Release War Room',
                'desc' => 'Koordinasi teknis deployment production, App Store Review, dan Google Play Console.',
                'messages' => [
                    ['user' => $this->members['backend'], 'body' => 'Checklist server production, SSL, dan Redis queue worker sudah diunggah ke folder 06-Release.'],
                    ['user' => $this->members['ios'], 'body' => 'Akun Apple Developer PT Sukses Intijaya sudah aktif dan siap untuk submit App Store Connect.'],
                    ['user' => $this->members['android'], 'body' => 'Keystore release Android sudah diamankan dan testing Play Console Internal Track berjalan lancar.'],
                ],
            ],
        ];

        foreach ($forums as $fSpec) {
            $forum = Forum::updateOrCreate(
                ['company_id' => $this->company->id, 'name' => $fSpec['name']],
                [
                    'description' => $fSpec['desc'],
                    'created_by' => $this->owner->id,
                    'last_message_at' => now()->subMinutes(15),
                ]
            );
            $forum->members()->syncWithoutDetaching($allTeamIds);

            foreach ($fSpec['messages'] as $idx => $fm) {
                $m = ForumMessage::updateOrCreate(
                    ['forum_id' => $forum->id, 'user_id' => $fm['user']->id, 'body' => $fm['body']],
                    []
                );
                $ts = now()->subMinutes(60 - ($idx * 15));
                $m->forceFill(['created_at' => $ts, 'updated_at' => $ts])->save();
            }
        }

        // 3. Direct Messages (untuk halaman /chat -> Direct Chat)
        $dmPeers = [
            [
                'peer' => $this->members['lead'],
                'msgs' => [
                    ['from' => 'peer', 'body' => 'Pak Rizki, progress Clothindo Web & Mobile sudah 52%. Ada beberapa feature request baru dari Ibu Clarissa yang perlu approval Bapak.'],
                    ['from' => 'owner', 'body' => 'Oke Raka, nanti siang saya review di tab Portal/Requests. Fokus selesaikan Sprint 4 & 5 tepat waktu ya.'],
                ],
            ],
            [
                'peer' => $this->clients['owner'],
                'msgs' => [
                    ['from' => 'peer', 'body' => 'Selamat siang Pak Rizki, terima kasih demo tampilan katalog Web & iOS kemarin, tim Clothindo sangat puas dengan alurnya.'],
                    ['from' => 'owner', 'body' => 'Terima kasih Pak Hendra! Jika ada masukan tambahan atau revisi kecil bisa langsung dikirim lewat menu Request atau Chat Proyek ya.'],
                ],
            ],
            [
                'peer' => $this->members['qa'],
                'msgs' => [
                    ['from' => 'peer', 'body' => 'Pak, laporan QA matrix & hasil load test Midtrans sudah saya upload ke Files > 05-QA & UAT Reports.'],
                    ['from' => 'owner', 'body' => 'Bagus Tari, terima kasih! Tolong kawal fix bug crash iOS ukuran XL sebelum UAT ya.'],
                ],
            ],
        ];

        foreach ($dmPeers as $dmSpec) {
            $conv = Conversation::between($this->owner, $dmSpec['peer']);
            $conv->update(['last_message_at' => now()->subMinutes(5)]);

            foreach ($dmSpec['msgs'] as $idx => $line) {
                $sender = $line['from'] === 'owner' ? $this->owner : $dmSpec['peer'];
                $dm = DirectMessage::updateOrCreate(
                    ['conversation_id' => $conv->id, 'user_id' => $sender->id, 'body' => $line['body']],
                    []
                );
                $ts = now()->subMinutes(30 - ($idx * 10));
                $dm->forceFill(['created_at' => $ts, 'updated_at' => $ts])->save();
            }
        }

        $this->command->info('  ✓ Project Chat (10 msgs + reactions), 2 Forums & 3 Direct Message threads seeded');
    }

    private function seedCustomerRequests(Project $project): void
    {
        $reqs = [
            [
                'title' => 'Integrasi Login Apple ID & Google Sign-In di iOS/Android',
                'desc' => 'Agar pelanggan baru lebih cepat mendaftar tanpa isi form panjang, mohon sediakan tombol Masuk dengan Apple & Google.',
                'customer' => 'owner',
                'type' => 'feature_request',
                'priority' => 'urgent',
                'status' => 'done',
                'notes' => 'Sudah disetujui saat kick-off & selesai diimplementasikan di API Auth Sprint 3.',
                'reject' => null,
            ],
            [
                'title' => 'Fitur "Shop the Look" (Mix & Match Outfit) di Halaman Lookbook',
                'desc' => 'Pada foto model lookbook, pelanggan bisa langsung melihat daftar item yang dipakai (atasan, bawahan, jaket) dan tambah ke keranjang sekaligus.',
                'customer' => 'merch',
                'type' => 'feature_request',
                'priority' => 'high',
                'status' => 'approved',
                'notes' => 'Disetujui masuk Sprint lanjutan setelah core checkout stabil.',
                'reject' => null,
            ],
            [
                'title' => 'Laporan Penjualan Harian per Kategori & SKU Terlaris (Export Excel)',
                'desc' => 'Tim merchandising butuh export Excel laporan omzet per kategori (Kemeja, Jaket, Kaos) dan ukuran paling laku.',
                'customer' => 'merch',
                'type' => 'feature_request',
                'priority' => 'medium',
                'status' => 'approved',
                'notes' => 'Masuk scope Web Admin & Merchandising Portal (Sprint 4).',
                'reject' => null,
            ],
            [
                'title' => 'Notifikasi Otomatis "Notify Me" saat Ukuran Produk Restock',
                'desc' => 'Jika ukuran M/L sedang habis, pelanggan dapat klik "Kabari Saya" dan otomatis dapat push notif saat stok ditambah admin.',
                'customer' => 'merch',
                'type' => 'feature_request',
                'priority' => 'medium',
                'status' => 'waiting_approval',
                'notes' => 'Estimasi tambahan 3 hari kerja (API + trigger notif FCM/APNs). Menunggu konfirmasi budget/timeline.',
                'reject' => null,
            ],
            [
                'title' => 'Custom Size Finder (Rekomendasi Ukuran dari Tinggi & Berat Badan)',
                'desc' => 'Kalkulator mini di halaman produk agar pembeli cukup input tinggi/berat badan lalu mendapat rekomendasi ukuran S/M/L/XL.',
                'customer' => 'owner',
                'type' => 'feature_request',
                'priority' => 'high',
                'status' => 'waiting_approval',
                'notes' => 'Sedang diestimasi oleh tim UI/UX & Frontend.',
                'reject' => null,
            ],
            [
                'title' => 'Tambahkan Metode Pembayaran COD (Bayar di Tempat) Seluruh Indonesia',
                'desc' => 'Apakah bisa mengaktifkan COD untuk semua kurir di rilis versi 1.0?',
                'customer' => 'owner',
                'type' => 'change_request',
                'priority' => 'medium',
                'status' => 'rejected',
                'notes' => 'Dibahas pada rapat mingguan.',
                'reject' => 'Ditunda ke Phase 2 karena membutuhkan perjanjian rekening escrow khusus dengan pihak ekspedisi & verifikasi risiko retur COD.',
            ],
        ];

        foreach ($reqs as $r) {
            CustomerRequest::withoutGlobalScopes()->updateOrCreate(
                ['project_id' => $project->id, 'title' => $r['title']],
                [
                    'company_id' => $this->company->id,
                    'customer_id' => $this->clients[$r['customer']]->id,
                    'description' => $r['desc'],
                    'type' => $r['type'],
                    'priority' => $r['priority'],
                    'status' => $r['status'],
                    'marketing_notes' => $r['notes'],
                    'rejection_reason' => $r['reject'],
                    'reviewed_by' => $r['status'] !== 'waiting_approval' ? $this->members['lead']->id : null,
                    'approved_by' => in_array($r['status'], ['approved', 'done', 'rejected'], true) ? $this->owner->id : null,
                    'approved_at' => in_array($r['status'], ['approved', 'done'], true) ? now()->subDays(5) : null,
                    'completed_by' => $r['status'] === 'done' ? $this->members['backend']->id : null,
                    'completed_at' => $r['status'] === 'done' ? now()->subDays(2) : null,
                ]
            );
        }

        $this->command->info('  ✓ 6 Client Feature Requests seeded (waiting_approval, approved, done, rejected)');
    }

    private function seedPortalBudgetRisksCalendarAndNotifs(Project $project): void
    {
        // 1. Client Portal Tokens
        ClientPortalToken::firstOrCreate(
            ['project_id' => $project->id, 'label' => 'Portal Review & Approval Milestone — Hendra Gunawan (Clothindo)'],
            [
                'client_user_id' => $this->clients['owner']->id,
                'token' => ClientPortalToken::generateToken(),
                'can_comment' => true,
                'can_approve' => true,
                'show_budget' => true,
                'expires_at' => now()->addMonths(3),
                'last_accessed_at' => now()->subHours(5),
                'created_by' => $this->owner->id,
            ]
        );
        ClientPortalToken::firstOrCreate(
            ['project_id' => $project->id, 'label' => 'Portal Progress Merchandising — Clarissa Tan'],
            [
                'client_user_id' => $this->clients['merch']->id,
                'token' => ClientPortalToken::generateToken(),
                'can_comment' => true,
                'can_approve' => false,
                'show_budget' => false,
                'expires_at' => now()->addMonths(3),
                'last_accessed_at' => now()->subDay(),
                'created_by' => $this->members['lead']->id,
            ]
        );

        // 2. Budget Entries
        $entries = [
            ['type' => 'income', 'cat' => 'Termin Pembayaran Client', 'desc' => 'Termin 1 — DP 30% Kick-off Proyek Clothindo Marketplace', 'amount' => 105000000, 'days_ago' => 44, 'ref' => 'INV-CLT-2026-001'],
            ['type' => 'income', 'cat' => 'Termin Pembayaran Client', 'desc' => 'Termin 2 — Sign-off Phase 1 UI/UX & Core API (25%)', 'amount' => 87500000, 'days_ago' => 14, 'ref' => 'INV-CLT-2026-002'],
            ['type' => 'expense', 'cat' => 'Cloud & Infrastructure', 'desc' => 'Sewa VPS Staging, Managed MySQL, Redis & S3 CDN (3 Bulan)', 'amount' => 12500000, 'days_ago' => 35, 'ref' => 'PO-INFRA-01'],
            ['type' => 'expense', 'cat' => 'Store & Developer License', 'desc' => 'Apple Developer Program ($99) & Google Play Console ($25)', 'amount' => 2100000, 'days_ago' => 30, 'ref' => 'PO-STORE-02'],
            ['type' => 'expense', 'cat' => 'Third-Party & Design', 'desc' => 'Lisensi Font Komersial Clothindo, Sentry & Email SMTP', 'amount' => 4800000, 'days_ago' => 20, 'ref' => 'PO-LIC-03'],
            ['type' => 'expense', 'cat' => 'QA & Device Testing', 'desc' => 'Sewa Device Testing iOS & Android Multi-OS untuk UAT', 'amount' => 6500000, 'days_ago' => 7, 'ref' => 'PO-QA-04'],
        ];

        foreach ($entries as $e) {
            BudgetEntry::updateOrCreate(
                ['project_id' => $project->id, 'description' => $e['desc']],
                [
                    'type' => $e['type'],
                    'category' => $e['cat'],
                    'amount' => $e['amount'],
                    'entry_date' => now()->subDays($e['days_ago'])->toDateString(),
                    'reference' => $e['ref'],
                    'created_by' => $this->owner->id,
                ]
            );
        }

        // 3. Invoices
        $invoiceSpecs = [
            [
                'number' => 'INV-CLT-2026-001',
                'status' => 'paid',
                'issue' => -44,
                'due' => -30,
                'paid' => -42,
                'notes' => 'Termin 1 (30%) — Kick-off & Discovery Clothindo Marketplace',
                'items' => [
                    ['desc' => 'Discovery, BRD & Arsitektur Sistem (Web, iOS, Android)', 'qty' => 1, 'price' => 45000000],
                    ['desc' => 'UI/UX Design System & Wireframe Multi-Platform', 'qty' => 1, 'price' => 60000000],
                ],
            ],
            [
                'number' => 'INV-CLT-2026-002',
                'status' => 'paid',
                'issue' => -16,
                'due' => -2,
                'paid' => -14,
                'notes' => 'Termin 2 (25%) — Core Backend API & Web Storefront Beta',
                'items' => [
                    ['desc' => 'Pembangunan REST API Katalog, Auth & Midtrans Payment', 'qty' => 1, 'price' => 52500000],
                    ['desc' => 'Web Storefront & Admin Portal Clothindo', 'qty' => 1, 'price' => 35000000],
                ],
            ],
            [
                'number' => 'INV-CLT-2026-003',
                'status' => 'sent',
                'issue' => -3,
                'due' => 14,
                'paid' => null,
                'notes' => 'Termin 3 (25%) — Mobile Apps (iOS SwiftUI & Android Kotlin) Beta & QA',
                'items' => [
                    ['desc' => 'Pengembangan Aplikasi iOS Native (SwiftUI)', 'qty' => 1, 'price' => 45000000],
                    ['desc' => 'Pengembangan Aplikasi Android Native (Jetpack Compose)', 'qty' => 1, 'price' => 42500000],
                ],
            ],
        ];

        foreach ($invoiceSpecs as $invSpec) {
            $subtotal = collect($invSpec['items'])->sum(fn($i) => $i['qty'] * $i['price']);
            $invoice = Invoice::withoutGlobalScopes()->updateOrCreate(
                ['invoice_number' => $invSpec['number']],
                [
                    'company_id' => $this->company->id,
                    'project_id' => $project->id,
                    'client_id' => $this->clients['owner']->id,
                    'status' => $invSpec['status'],
                    'issue_date' => now()->addDays($invSpec['issue'])->toDateString(),
                    'due_date' => now()->addDays($invSpec['due'])->toDateString(),
                    'paid_at' => $invSpec['paid'] !== null ? now()->addDays($invSpec['paid']) : null,
                    'subtotal' => $subtotal,
                    'tax' => 11,
                    'total' => round($subtotal * 1.11, 2),
                    'notes' => $invSpec['notes'],
                ]
            );

            foreach ($invSpec['items'] as $item) {
                InvoiceItem::updateOrCreate(
                    ['invoice_id' => $invoice->id, 'description' => $item['desc']],
                    [
                        'quantity' => $item['qty'],
                        'unit_price' => $item['price'],
                        'total' => $item['qty'] * $item['price'],
                    ]
                );
            }
        }

        // 4. Risks
        $risks = [
            ['title' => 'Waktu Review Apple App Store lebih lama saat peak season', 'cat' => 'external', 'prob' => 3, 'imp' => 4, 'status' => 'open', 'mit' => 'Ajukan build review minimal 10 hari sebelum tanggal grand launch & siapkan akun demo reviewer.', 'owner' => $this->members['ios']->name],
            ['title' => 'Lonjakan traffic bersamaan saat Flash Sale perdana', 'cat' => 'technical', 'prob' => 3, 'imp' => 5, 'status' => 'mitigated', 'mit' => 'Terapkan Redis cache katalog, queue Midtrans webhook, dan load test k6 1.000 concurrent users.', 'owner' => $this->members['backend']->name],
            ['title' => 'Keterlambatan foto katalog & size chart 250 SKU dari klien', 'cat' => 'schedule', 'prob' => 2, 'imp' => 3, 'status' => 'open', 'mit' => 'Gunakan template CSV import bertahap dan reminder mingguan ke Ibu Clarissa setiap Rabu.', 'owner' => $this->members['lead']->name],
        ];

        foreach ($risks as $rk) {
            Risk::updateOrCreate(
                ['project_id' => $project->id, 'title' => $rk['title']],
                [
                    'description' => $rk['mit'],
                    'category' => $rk['cat'],
                    'probability' => $rk['prob'],
                    'impact' => $rk['imp'],
                    'status' => $rk['status'],
                    'mitigation_plan' => $rk['mit'],
                    'owner' => $rk['owner'],
                    'created_by' => $this->members['lead']->id,
                ]
            );
        }

        // 5. Calendar Events
        $events = [
            ['title' => 'Weekly Sprint Demo Clothindo (Web, iOS & Android)', 'cat' => 'Meeting', 'color' => 'blue', 'days' => 2, 'hour' => 14, 'dur' => 60, 'desc' => 'Demo live Web Storefront checkout & TestFlight iOS build #43 bersama klien.'],
            ['title' => 'Bug Triage & Crash Review Mobile Apps', 'cat' => 'Review', 'color' => 'purple', 'days' => 1, 'hour' => 10, 'dur' => 45, 'desc' => 'Pembahasan tiket crash iOS ukuran XL & deeplink FCM Android.'],
            ['title' => 'UAT Session & Sign-Off Clothindo Marketplace', 'cat' => 'Client', 'color' => 'green', 'days' => 15, 'hour' => 13, 'dur' => 90, 'desc' => 'Sesi User Acceptance Test end-to-end dengan Pak Hendra & Ibu Clarissa.'],
            ['title' => 'Pre-Release Checklist & App Store Submission', 'cat' => 'Release', 'color' => 'orange', 'days' => 28, 'hour' => 9, 'dur' => 60, 'desc' => 'Final check produksi, DNS, Midtrans live key, dan submit App Store/Play Store.'],
        ];

        $attendeeIds = collect([$this->owner->id, $this->members['lead']->id, $this->clients['owner']->id, $this->clients['merch']->id])
            ->merge(collect($this->members)->pluck('id'))
            ->unique()->values()->all();

        foreach ($events as $ev) {
            $start = now()->addDays($ev['days'])->setTime($ev['hour'], 0, 0);
            $event = CalendarEvent::updateOrCreate(
                ['company_id' => $this->company->id, 'title' => $ev['title']],
                [
                    'description' => $ev['desc'],
                    'start_time' => $start,
                    'end_time' => $start->copy()->addMinutes($ev['dur']),
                    'category' => $ev['cat'],
                    'color' => $ev['color'],
                    'tags' => ['clothindo', 'marketplace'],
                    'creator_id' => $this->members['lead']->id,
                ]
            );
            $event->attendees()->syncWithoutDetaching($attendeeIds);
        }

        // 6. Notifications
        $notifs = [
            ['user' => $this->owner, 'type' => 'request_needs_approval', 'title' => 'Feature Request Baru dari Clothindo', 'msg' => 'Clarissa Tan mengajukan "Custom Size Finder" & "Notify Me Restock".', 'read' => false],
            ['user' => $this->owner, 'type' => 'ticket_resolved', 'title' => 'Ticket Critical Diselesaikan', 'msg' => 'Bagas Aditya menyelesaikan optimasi webhook Midtrans (< 80ms).', 'read' => false],
            ['user' => $this->owner, 'type' => 'milestone_approved', 'title' => 'Milestone Phase 1 Disetujui Client', 'msg' => 'Hendra Gunawan menyetujui Discovery, Architecture & UI/UX Design.', 'read' => true],
            ['user' => $this->members['lead'], 'type' => 'task_assigned', 'title' => 'Persiapan UAT & Go-Live Clothindo', 'msg' => 'Sprint 4 Web Storefront & Sprint 5 iOS sedang berjalan aktif.', 'read' => false],
        ];

        foreach ($notifs as $n) {
            PhNotification::firstOrCreate(
                ['user_id' => $n['user']->id, 'title' => $n['title']],
                [
                    'type' => $n['type'],
                    'message' => $n['msg'],
                    'data' => ['project_id' => $project->id, 'project_slug' => $project->slug],
                    'read_at' => $n['read'] ? now()->subHours(3) : null,
                ]
            );
        }

        $this->command->info('  ✓ Client Portal Tokens, Budget Entries, Invoices, Risks, Calendar Events & Notifications seeded');
    }

    private function printSummary(Project $project): void
    {
        $this->command->info('');
        $this->command->info('✅ Demo Data Clothindo Fashion Marketplace selesai dibuat!');
        $this->command->info("   Company : {$this->company->name} (ID #{$this->company->id})");
        $this->command->info("   Project : {$project->name} (ID #{$project->id}, slug: {$project->slug})");
        $this->command->info('');

        $rows = [
            [$this->owner->name, $this->owner->email, '(existing / ' . self::DEMO_PASSWORD . ')', 'Admin / Owner'],
        ];
        $roleLabels = [
            'lead' => 'Member — Tech Lead / PM',
            'uiux' => 'Member — UI/UX Designer',
            'backend' => 'Member — Backend & API Dev',
            'frontend' => 'Member — Frontend Web Dev',
            'ios' => 'Member — iOS Developer',
            'android' => 'Member — Android Developer',
            'qa' => 'Member — QA & Release',
        ];
        foreach ($roleLabels as $k => $label) {
            $u = $this->members[$k];
            $rows[] = [$u->name, $u->email, self::DEMO_PASSWORD, $label];
        }
        foreach ($this->clients as $c) {
            $rows[] = [$c->name, $c->email, self::DEMO_PASSWORD, 'Client (Clothindo)'];
        }

        $this->command->table(['Nama', 'Email', 'Password', 'Role'], $rows);
    }
}

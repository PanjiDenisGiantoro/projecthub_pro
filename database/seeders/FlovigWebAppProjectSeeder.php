<?php

namespace Database\Seeders;

use App\Models\BoardColumnTemplate;
use App\Models\BugTicket;
use App\Models\Label;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\SlaPolicy;
use App\Models\Sprint;
use App\Models\Task;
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
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Support\ActivityLogStatus;

/**
 * Riwayat delivery project "Flovig Web App" (projects.id = 38, slug flovig-web-app).
 *
 * Timeline: kick-off 1 Jun 2026 → Go-Live v1.0 17 Nov 2026 → Hypercare & paralel testing internal (Des 2026).
 * Modul HRIS & Payroll tetap dibangun (Milestone 3) tetapi berstatus HOLD / di-hide dari rilis v1.0.
 *
 * - Tidak membuat project/company/user baru; berhenti jika project atau user tim tidak cocok.
 * - Tanggal absolut, idempotent (updateOrCreate), tidak menghapus data manual.
 * - Activity log dimatikan selama seeding; tiket aktif tanpa SLA agar scheduler sla:check tidak mengirim notifikasi.
 * - Plan: docs/PLAN_SEEDER_FLOVIG_WEB_APP.md
 *
 *   php artisan db:seed --class=Database\\Seeders\\FlovigWebAppProjectSeeder --force
 */
class FlovigWebAppProjectSeeder extends Seeder
{
    private const PROJECT_ID = 38;
    private const PROJECT_SLUG = 'flovig-web-app';

    /** key => [user_id, email, peran] */
    private const TEAM = [
        'qa' => [32, 'dasril@arunikasolusiinovasi.co.id', 'QA'],
        'pm' => [33, 'angga.febriati@arunikasolusiinovasi.co.id', 'Project Manager'],
        'be' => [34, 'panji@arunikasolusiinovasi.co.id', 'Developer (Backend & DevOps)'],
        'fe' => [35, 'rizki.wahyudie@arunikasolusiinovasi.co.id', 'Developer (Frontend & UI/UX)'],
    ];

    private Project $project;

    /** @var array<string, User> */
    private array $team = [];

    /** @var array<string, Label> */
    private array $labels = [];

    /** @var array<string, Milestone> */
    private array $milestones = [];

    /** @var array<string, Sprint> */
    private array $sprints = [];

    /** @var array<string, array{start: string, end: string}> */
    private array $sprintDates = [];

    /** @var array<string, Task> */
    private array $tasks = [];

    /** @var array<string, BugTicket> */
    private array $tickets = [];

    private Collection $boardColumns;

    public function run(): void
    {
        $this->command->info('');
        $this->command->info('🚀 Seeding riwayat project Flovig Web App (id ' . self::PROJECT_ID . ')...');

        if (!$this->resolveProjectAndTeam()) {
            return;
        }

        $this->printExistingCounts();

        $logStatus = app(ActivityLogStatus::class);
        $logStatus->disable();

        try {
            DB::transaction(function () {
                $this->ensureMembersAndBoard();
                $this->updateProject();
                $this->seedLabels();
                $this->seedMilestones();
                $this->seedSprints();
                $this->seedTickets();
                $this->seedTasks();
                $this->seedChecklists();
                $this->seedComments();
                $this->seedDependencies();
                $this->seedTimeLogs();
                $this->recalcProgress();
            });
        } finally {
            $logStatus->enable();
        }

        $this->printSummary();
    }

    // ─── Guard ───────────────────────────────────────────────────────────

    private function resolveProjectAndTeam(): bool
    {
        $project = Project::withoutGlobalScopes()
            ->whereKey(self::PROJECT_ID)
            ->where('slug', self::PROJECT_SLUG)
            ->first();

        if (!$project) {
            $this->command->error('  ✗ Project id ' . self::PROJECT_ID . ' dengan slug "' . self::PROJECT_SLUG . '" tidak ditemukan. Seeder dihentikan, tidak ada data yang ditulis.');
            return false;
        }

        foreach (self::TEAM as $key => [$id, $email, $role]) {
            $user = User::whereKey($id)->where('email', $email)->first();
            if (!$user) {
                $this->command->error("  ✗ User #{$id} <{$email}> ({$role}) tidak ditemukan / email tidak cocok. Seeder dihentikan, tidak ada data yang ditulis.");
                return false;
            }
            if ((int) $user->company_id !== (int) $project->company_id) {
                $this->command->warn("  ! User #{$id} {$user->name} berada di company berbeda dari project (company {$user->company_id} vs {$project->company_id}).");
            }
            $this->team[$key] = $user;
        }

        $this->project = $project;
        $this->command->info("  ✓ Project: {$project->name} · Tim: " . collect($this->team)->map(fn (User $u, $k) => "{$u->name} ({$k})")->implode(', '));

        return true;
    }

    private function printExistingCounts(): void
    {
        $pid = $this->project->id;
        $this->command->line(sprintf(
            '  · Data sebelum seeding → milestone: %d, sprint: %d, task: %d, tiket: %d',
            Milestone::where('project_id', $pid)->count(),
            Sprint::where('project_id', $pid)->count(),
            Task::where('project_id', $pid)->count(),
            BugTicket::where('project_id', $pid)->count(),
        ));
    }

    // ─── Project, member, board, label ───────────────────────────────────

    private function ensureMembersAndBoard(): void
    {
        foreach ($this->team as $key => $user) {
            // firstOrCreate: role member yang sudah ada (mis. admin) tidak diturunkan.
            ProjectMember::firstOrCreate(
                ['project_id' => $this->project->id, 'user_id' => $user->id],
                ['role' => $key === 'pm' ? 'manager' : 'developer', 'max_hours_per_day' => 8]
            );
        }

        if ($this->project->boardColumns()->count() === 0) {
            $tpl = BoardColumnTemplate::default();
            if ($tpl) {
                $tpl->applyTo($this->project);
            } else {
                foreach ([
                    ['name' => 'To Do', 'slug' => 'todo', 'color' => 'gray', 'sort_order' => 0, 'is_done' => false],
                    ['name' => 'In Progress', 'slug' => 'in_progress', 'color' => 'blue', 'sort_order' => 1, 'is_done' => false],
                    ['name' => 'Review', 'slug' => 'review', 'color' => 'purple', 'sort_order' => 2, 'is_done' => false],
                    ['name' => 'Done', 'slug' => 'done', 'color' => 'green', 'sort_order' => 3, 'is_done' => true],
                ] as $col) {
                    $this->project->boardColumns()->create($col);
                }
            }
        }

        $this->boardColumns = $this->project->boardColumns()->get();
    }

    private function updateProject(): void
    {
        $this->project->forceFill([
            'start_date' => '2026-06-01',
            'end_date' => '2026-12-31',
            'status' => 'active',
        ])->save();

        $this->command->info('  ✓ Project diperbarui: 1 Jun 2026 – 31 Des 2026, status active');
    }

    private function seedLabels(): void
    {
        $defs = [
            'Planning' => 'gray',
            'UI/UX' => 'purple',
            'Backend' => 'green',
            'Frontend' => 'blue',
            'Project Mgmt' => 'indigo',
            'Ticket & SLA' => 'orange',
            'Kolaborasi' => 'teal',
            'Billing' => 'yellow',
            'AI Assistant' => 'purple',
            'HRIS & Payroll' => 'teal',
            'HOLD' => 'gray',
            'QA/Testing' => 'yellow',
            'DevOps' => 'pink',
            'Bug Fix' => 'red',
        ];

        foreach ($defs as $name => $color) {
            $this->labels[$name] = Label::updateOrCreate(
                ['project_id' => $this->project->id, 'name' => $name],
                ['color' => $color]
            );
        }

        $this->command->info('  ✓ ' . count($defs) . ' label');
    }

    // ─── Milestone & Sprint ──────────────────────────────────────────────

    private function seedMilestones(): void
    {
        $specs = [
            'ms1' => [
                'title' => 'Discovery, Arsitektur & UI/UX Design',
                'description' => "Kick-off project, penyusunan BRD/PRD Flovig, arsitektur multi-tenant per company, ERD seluruh modul, serta design system & hi-fi mockup dashboard dan project workspace.",
                'start_date' => '2026-06-01', 'due_date' => '2026-06-26', 'status' => 'completed',
                'pic' => 'pm', 'priority' => 'high', 'release_target' => 'v1.0 GA',
            ],
            'ms2' => [
                'title' => 'Core Platform & Modul Project Management',
                'description' => "Autentikasi & registrasi company, permission dinamis, project & milestone, board Kanban, task detail, sprint & backlog, bug ticket + SLA, timesheet, kalender/Google Meet, notifikasi, file manager, serta chat & forum project.",
                'start_date' => '2026-06-29', 'due_date' => '2026-08-21', 'status' => 'completed',
                'pic' => 'be', 'priority' => 'urgent', 'release_target' => 'v1.0 GA',
            ],
            'ms3' => [
                'title' => 'Modul HRIS & Payroll [HOLD Release]',
                'description' => "Data karyawan, absensi (geofence & face enrollment), cuti, lembur, reimbursement, kasbon, approval berjenjang, payroll, PPh 21 (TER), bonus, dan slip gaji.\n\n⚠️ STATUS RELEASE: HOLD — pengembangan selesai dan modul tetap berjalan, namun HRIS & Payroll TIDAK ikut rangkaian rilis v1.0 dan di-hide dari release sampai diskusi lanjutan. Fokus rilis v1.0 adalah Project Management.",
                'start_date' => '2026-08-24', 'due_date' => '2026-10-02', 'status' => 'completed',
                'pic' => 'be', 'priority' => 'medium', 'release_target' => 'HOLD — tidak ikut rilis v1.0',
            ],
            'ms4' => [
                'title' => 'Client Portal, Billing, AI Assistant & Analytics',
                'description' => "Client portal, invoice, budget & risk register, knowledge base, integrasi GitHub, paket langganan & kuota, checkout & metode bayar, panel Super Admin, AI Assistant, serta analytics & laporan.",
                'start_date' => '2026-10-05', 'due_date' => '2026-10-30', 'status' => 'completed',
                'pic' => 'fe', 'priority' => 'high', 'release_target' => 'v1.0 GA',
            ],
            'ms5' => [
                'title' => 'QA, UAT & Production Release v1.0',
                'description' => "Regression test end-to-end, security review, load test, UAT & sign-off, setup server production, serta Go-Live v1.0 pada 17 November 2026.\n\n⚠️ Catatan rilis: Modul HRIS & Payroll berstatus HOLD / HIDE — tidak termasuk cakupan rilis v1.0 (menu & paket HRIS disembunyikan) sampai ada diskusi lanjutan. Modul tetap berjalan di sistem.",
                'start_date' => '2026-11-02', 'due_date' => '2026-11-20', 'status' => 'completed',
                'pic' => 'qa', 'priority' => 'urgent', 'release_target' => 'v1.0 GA (Go-Live 17 Nov 2026) — tanpa HRIS',
            ],
            'ms6' => [
                'title' => 'Hypercare & Paralel Testing Internal',
                'description' => "Pendampingan user awal pasca rilis, monitoring production, quick fix, dan paralel testing oleh tim internal (menjalankan project nyata di Flovig) agar sistem lebih siap saat jumlah user bertambah.",
                'start_date' => '2026-11-23', 'due_date' => '2026-12-31', 'status' => 'in_progress',
                'pic' => 'qa', 'priority' => 'high', 'release_target' => 'v1.0.x → v1.1',
            ],
        ];

        foreach ($specs as $key => $s) {
            $completed = $s['status'] === 'completed';
            $ms = Milestone::updateOrCreate(
                ['project_id' => $this->project->id, 'title' => $s['title']],
                [
                    'description' => $s['description'],
                    'start_date' => $s['start_date'],
                    'due_date' => $s['due_date'],
                    'status' => $s['status'],
                    'assigned_to' => $this->team[$s['pic']]->id,
                    'priority' => $s['priority'],
                    'release_target' => $s['release_target'],
                    'client_approved_at' => $completed ? $this->at($s['due_date'], '10:00')->addDay() : null,
                ]
            );
            $this->backdate($ms, $this->at($s['start_date'], '08:00')->subDays(3), $completed ? $this->at($s['due_date'], '17:00') : null);
            $this->milestones[$key] = $ms;
        }

        $this->command->info('  ✓ 6 milestone (MS HRIS ditandai HOLD Release)');
    }

    private function seedSprints(): void
    {
        $specs = [
            'sp1' => ['ms1', 'Sprint 1 — Kick-off, BRD & Scope MVP', 'Scope v1.0 disepakati, BRD/PRD & matriks permission final, roadmap rilis tersusun.', '2026-06-01', '2026-06-12', 'completed', 'high', 'pm'],
            'sp2' => ['ms1', 'Sprint 2 — Arsitektur Multi-Tenant, ERD & Design System', 'Arsitektur multi-tenant, ERD seluruh modul, design system & hi-fi mockup siap dipakai development.', '2026-06-15', '2026-06-26', 'completed', 'high', 'fe'],
            'sp3' => ['ms2', 'Sprint 3 — Auth, Company, Role & Permission', 'User bisa registrasi company, login, mengundang anggota, dan hak akses diatur lewat permission dinamis.', '2026-06-29', '2026-07-10', 'completed', 'urgent', 'be'],
            'sp4' => ['ms2', 'Sprint 4 — Project, Milestone, Board & Task', 'Project workspace, milestone, board Kanban drag & drop, dan task detail lengkap dapat digunakan.', '2026-07-13', '2026-07-24', 'completed', 'urgent', 'be'],
            'sp5' => ['ms2', 'Sprint 5 — Sprint, Ticket & SLA, Recurring Task', 'Sprint & backlog, burndown, bug ticket dengan SLA & eskalasi, serta customer request berjalan.', '2026-07-27', '2026-08-07', 'completed', 'high', 'be'],
            'sp6' => ['ms2', 'Sprint 6 — Timesheet, Calendar, Notifikasi & Kolaborasi', 'Timesheet, kalender + Google Meet, notifikasi, file manager, chat & forum project siap.', '2026-08-10', '2026-08-21', 'completed', 'high', 'fe'],
            'sp7' => ['ms3', 'Sprint 7 — HRIS: Karyawan, Absensi & Face Enrollment', 'Data karyawan dan absensi (geofence + verifikasi wajah) berjalan. [HRIS — HOLD Release]', '2026-08-24', '2026-09-04', 'completed', 'normal', 'be'],
            'sp8' => ['ms3', 'Sprint 8 — HRIS: Cuti, Lembur, Reimburse, Kasbon & Approval', 'Seluruh pengajuan karyawan + approval berjenjang berjalan. [HRIS — HOLD Release]', '2026-09-07', '2026-09-18', 'completed', 'normal', 'be'],
            'sp9' => ['ms3', 'Sprint 9 — Payroll, PPh 21 & Slip Gaji', 'Payroll bulanan, PPh 21 TER, bonus & slip gaji tervalidasi. [HRIS — HOLD Release]', '2026-09-21', '2026-10-02', 'completed', 'normal', 'be'],
            'sp10' => ['ms4', 'Sprint 10 — Client Portal, Invoice, Budget, Risk & Knowledge Base', 'Client bisa memantau project lewat portal; budget, risk, invoice, dan knowledge base tersedia.', '2026-10-05', '2026-10-16', 'completed', 'high', 'be'],
            'sp11' => ['ms4', 'Sprint 11 — Billing, Super Admin, AI Assistant & Analytics', 'Langganan berbayar end-to-end, panel Super Admin, AI Assistant, dan analytics siap rilis.', '2026-10-19', '2026-10-30', 'completed', 'urgent', 'be'],
            'sp12' => ['ms5', 'Sprint 12 — Regression QA, Security & Performance', 'Seluruh modul rilis v1.0 lolos regression, security review, dan load test.', '2026-11-02', '2026-11-13', 'completed', 'urgent', 'qa'],
            'sp13' => ['ms5', 'Sprint 13 — UAT & Go-Live v1.0', 'UAT sign-off dan Go-Live v1.0 pada 17 Nov 2026 (HRIS di-hide / HOLD).', '2026-11-16', '2026-11-20', 'completed', 'urgent', 'pm'],
            'sp14' => ['ms6', 'Sprint 14 — Hypercare & Paralel Testing #1', 'User awal ter-onboard, production stabil, skenario paralel testing internal disiapkan.', '2026-11-23', '2026-12-04', 'completed', 'high', 'pm'],
            'sp15' => ['ms6', 'Sprint 15 — Paralel Testing #2 & Quick Fix', 'Tim internal menjalankan project nyata di Flovig; temuan paralel testing di-triage & diperbaiki.', '2026-12-07', '2026-12-18', 'active', 'high', 'qa'],
            'sp16' => ['ms6', 'Sprint 16 — Hardening & Persiapan v1.1', 'Sisa temuan paralel testing selesai, regression final, runbook support, dan scoping v1.1.', '2026-12-21', '2026-12-31', 'planned', 'normal', 'pm'],
        ];

        foreach ($specs as $key => [$ms, $name, $goal, $start, $end, $status, $priority, $lead]) {
            $sprint = Sprint::updateOrCreate(
                ['project_id' => $this->project->id, 'name' => $name],
                [
                    'milestone_id' => $this->milestones[$ms]->id,
                    'goal' => $goal,
                    'start_date' => $start,
                    'end_date' => $end,
                    'status' => $status,
                    'priority' => $priority,
                    'assigned_to' => $this->team[$lead]->id,
                    'created_by' => $this->team['pm']->id,
                ]
            );
            $created = $this->clampToNow($this->at($start, '09:00')->subDays(3));
            $this->backdate($sprint, $created, $status === 'completed' ? $this->at($end, '17:00') : null);
            $this->sprints[$key] = $sprint;
            $this->sprintDates[$key] = ['start' => $start, 'end' => $end];
        }

        $this->command->info('  ✓ 16 sprint (Sprint 15 aktif, Sprint 16 planned)');
    }

    // ─── Bug Ticket (paralel testing) ────────────────────────────────────

    private function seedTickets(): void
    {
        $sla = SlaPolicy::where('project_id', $this->project->id)->get()->keyBy('priority');
        $slaGlobal = SlaPolicy::whereNull('project_id')->get()->keyBy('priority');

        $specs = [
            'T1' => [
                'title' => '[Board] Urutan kartu kembali ke posisi awal setelah drag antar kolom saat koneksi lambat',
                'desc' => "Langkah reproduksi:\n1. Buka board project dengan throttling jaringan Slow 3G.\n2. Drag kartu dari \"To Do\" ke \"In Progress\", lalu langsung drag kartu lain.\n\nHasil yang diharapkan: urutan kartu tersimpan sesuai posisi terakhir.\nHasil aktual: setelah refresh, kartu pertama kembali ke posisi awal karena request reorder saling menimpa.",
                'type' => 'bug', 'cat' => 'frontend', 'priority' => 'high', 'status' => 'resolved',
                'reporter' => 'qa', 'assignee' => 'fe', 'co' => [],
                'created' => '2026-11-25 10:15', 'resolved' => '2026-11-26 09:40', 'closed' => null,
                'solution' => 'Request reorder dijadikan antrean berurutan (debounce + abort request sebelumnya) dan posisi dikirim sebagai daftar urutan lengkap per kolom.',
                'comments' => [
                    ['qa', 'Bisa direproduksi konsisten dengan throttling Slow 3G di Chrome. Video sudah saya lampirkan di thread tim.', '2026-11-25 10:30'],
                    ['fe', 'Penyebabnya dua request reorder jalan paralel dan yang lama selesai belakangan. Sudah saya antrekan, siap dicek di staging.', '2026-11-25 16:20'],
                    ['qa', 'Verified di staging & production, urutan aman walau drag beruntun.', '2026-11-26 09:35'],
                ],
                'checklist' => [['Reproduksi dengan throttling jaringan', true], ['Antrekan request reorder', true], ['Verifikasi di production', true]],
            ],
            'T2' => [
                'title' => '[Sprint] Burndown tidak menghitung task yang dipindah ke sprint lain di tengah sprint',
                'desc' => "Langkah reproduksi:\n1. Sprint aktif berisi 10 task.\n2. Pindahkan 2 task ke sprint berikutnya.\n\nHasil yang diharapkan: garis scope burndown turun sesuai story point task yang dipindah.\nHasil aktual: total scope tetap, sehingga burndown terlihat tertinggal dari ideal.",
                'type' => 'bug', 'cat' => 'backend', 'priority' => 'medium', 'status' => 'in_progress',
                'reporter' => 'qa', 'assignee' => 'be', 'co' => [],
                'created' => '2026-12-02 14:05', 'resolved' => null, 'closed' => null, 'solution' => null,
                'comments' => [
                    ['qa', 'Ketemu saat paralel testing: sprint internal kami terlihat merah terus padahal 2 task sudah dipindah ke sprint depan.', '2026-12-02 14:10'],
                    ['be', 'Perhitungan scope masih pakai snapshot awal sprint. Saya ubah supaya membaca riwayat perpindahan sprint per hari.', '2026-12-03 10:00'],
                ],
                'checklist' => [['Catat riwayat perpindahan task antar sprint', true], ['Hitung ulang scope harian burndown', false], ['Uji dengan data sprint 14', false]],
            ],
            'T3' => [
                'title' => '[Timesheet] Timer berjalan tidak berhenti otomatis saat task ditandai Done',
                'desc' => "Langkah reproduksi:\n1. Start timer di sebuah task.\n2. Pindahkan task ke kolom Done.\n\nHasil yang diharapkan: timer berhenti dan time log tersimpan.\nHasil aktual: timer tetap berjalan sampai dihentikan manual, jam kerja membengkak.",
                'type' => 'bug', 'cat' => 'backend', 'priority' => 'high', 'status' => 'pending_review',
                'reporter' => 'qa', 'assignee' => 'be', 'co' => [],
                'created' => '2026-12-03 09:20', 'resolved' => null, 'closed' => null,
                'solution' => 'Saat status task berubah ke kolom done, timer milik semua assignee yang masih berjalan dihentikan dan durasinya disimpan.',
                'comments' => [
                    ['be', 'Fix sudah di branch dev: timer yang masih running ditutup saat task masuk kolom done. Mohon dicek @Dasril.', '2026-12-04 15:30'],
                ],
                'checklist' => [['Stop timer saat task pindah ke kolom done', true], ['Uji multi-assignee dengan timer berjalan', false]],
            ],
            'T4' => [
                'title' => '[Notifikasi] Email undangan anggota project masuk folder spam',
                'desc' => "Feedback dari user awal: email undangan anggota tim tidak terlihat di inbox Gmail dan masuk folder Spam.\n\nHasil yang diharapkan: email undangan masuk inbox.\nHasil aktual: masuk Spam (SPF/DKIM belum selaras dengan domain pengirim).",
                'type' => 'issue', 'cat' => 'configuration', 'priority' => 'high', 'status' => 'resolved',
                'reporter' => 'pm', 'assignee' => 'be', 'co' => [],
                'created' => '2026-11-27 09:00', 'resolved' => '2026-11-27 16:30', 'closed' => null,
                'solution' => 'Menambahkan record SPF & DKIM untuk domain pengirim dan menyelaraskan alamat From dengan domain mailer.',
                'comments' => [
                    ['pm', 'Dua user dari company baru lapor tidak menerima undangan, ternyata ada di folder Spam.', '2026-11-27 09:05'],
                    ['be', 'Record SPF & DKIM sudah ditambahkan, hasil tes mail-tester sekarang 9.6/10.', '2026-11-27 16:25'],
                ],
                'checklist' => [['Tambah record SPF & DKIM', true], ['Tes kirim ke Gmail & Outlook', true]],
            ],
            'T5' => [
                'title' => '[Ticket] Badge SLA menampilkan "Terlewat" padahal tiket sedang dijeda',
                'desc' => "Langkah reproduksi:\n1. Buka tiket dengan SLA lalu jeda SLA (menunggu respons client).\n2. Tunggu melewati batas SLA.\n\nHasil yang diharapkan: badge \"Dijeda\".\nHasil aktual: di daftar tiket badge tampil \"Terlewat\", di halaman detail tampil \"Dijeda\".",
                'type' => 'bug', 'cat' => 'frontend', 'priority' => 'medium', 'status' => 'open',
                'reporter' => 'qa', 'assignee' => 'fe', 'co' => [],
                'created' => '2026-12-04 11:10', 'resolved' => null, 'closed' => null, 'solution' => null,
                'comments' => [
                    ['qa', 'Sepertinya daftar tiket tidak memakai status SLA yang sama dengan halaman detail.', '2026-12-04 11:15'],
                ],
                'checklist' => [['Samakan sumber status SLA di daftar & detail tiket', false], ['Uji tiket yang dijeda & dilanjutkan', false]],
            ],
            'T6' => [
                'title' => '[Billing] Kuota storage tidak berkurang setelah file project dihapus',
                'desc' => "Langkah reproduksi:\n1. Upload file 50 MB ke File Manager project.\n2. Hapus file tersebut.\n\nHasil yang diharapkan: pemakaian storage company berkurang 50 MB.\nHasil aktual: pemakaian storage tetap, sehingga kuota paket cepat terlihat penuh.",
                'type' => 'bug', 'cat' => 'backend', 'priority' => 'high', 'status' => 'assigned',
                'reporter' => 'qa', 'assignee' => 'be', 'co' => [],
                'created' => '2026-12-04 15:40', 'resolved' => null, 'closed' => null, 'solution' => null,
                'comments' => [
                    ['qa', 'Ditemukan saat uji kuota paket. Berlaku juga untuk hapus folder berisi file.', '2026-12-04 15:45'],
                    ['pm', 'Prioritaskan minggu ini ya, karena berpengaruh ke tagihan upgrade paket user.', '2026-12-05 08:30'],
                ],
                'checklist' => [['Kurangi pemakaian storage saat file/folder dihapus', false], ['Script rekalkulasi pemakaian storage existing', false]],
            ],
            'T7' => [
                'title' => '[Gantt] Task tanpa tanggal mulai tidak tampil di timeline',
                'desc' => "Task yang hanya punya due date (tanpa start date) tidak muncul di tampilan Gantt.\n\nUsulan: tampilkan sebagai bar 1 hari pada due date, dengan penanda \"tanpa tanggal mulai\".",
                'type' => 'enhancement', 'cat' => 'frontend', 'priority' => 'low', 'status' => 'open',
                'reporter' => 'qa', 'assignee' => 'fe', 'co' => [],
                'created' => '2026-12-05 10:00', 'resolved' => null, 'closed' => null, 'solution' => null,
                'comments' => [],
                'checklist' => [],
            ],
            'T8' => [
                'title' => '[Permission] Member tanpa izin export masih melihat tombol Export di laporan',
                'desc' => "Member dengan permission export dicabut masih melihat tombol Export di halaman laporan dan berhasil mengunduh file.\n\nHasil yang diharapkan: tombol tersembunyi dan endpoint export menolak (403).\nHasil aktual: tombol tampil dan file terunduh.",
                'type' => 'security', 'cat' => 'backend', 'priority' => 'critical', 'status' => 'closed',
                'reporter' => 'pm', 'assignee' => 'be', 'co' => ['fe'],
                'created' => '2026-11-30 11:00', 'resolved' => '2026-11-30 13:45', 'closed' => '2026-12-01 10:00',
                'solution' => 'Menambahkan pengecekan permission export di controller export dan menyembunyikan tombol berdasarkan permission yang sama.',
                'comments' => [
                    ['pm', 'Dilaporkan admin salah satu company: member yang izin export-nya dicabut tetap bisa download laporan.', '2026-11-30 11:05'],
                    ['be', 'Endpoint export sekarang dicek permission-nya (403 jika tidak punya izin). Tombol juga disembunyikan oleh Rizki.', '2026-11-30 13:40'],
                    ['qa', 'Retest OK untuk role member & client. Ditutup.', '2026-12-01 09:55'],
                ],
                'checklist' => [['Pengecekan permission di endpoint export', true], ['Sembunyikan tombol Export', true], ['Retest semua role', true]],
            ],
            'T9' => [
                'title' => '[Performance] Board project dengan >300 task butuh >4 detik untuk dimuat',
                'desc' => "Saat paralel testing dengan project internal berisi ±320 task, halaman board butuh 4–6 detik untuk tampil.\n\nTarget: < 1,5 detik.",
                'type' => 'performance', 'cat' => 'database', 'priority' => 'high', 'status' => 'in_progress',
                'reporter' => 'qa', 'assignee' => 'be', 'co' => ['fe'],
                'created' => '2026-12-02 09:30', 'resolved' => null, 'closed' => null, 'solution' => null,
                'comments' => [
                    ['be', 'Profiling: ada N+1 di label & anggota task, plus semua kolom dimuat sekaligus. Eager loading sudah saya tambahkan.', '2026-12-03 13:00'],
                    ['fe', 'Dari sisi UI saya siapkan lazy-load per kolom (25 kartu pertama, sisanya saat scroll).', '2026-12-04 10:30'],
                ],
                'checklist' => [['Hilangkan N+1 query label & anggota task', true], ['Index tambahan untuk filter board', false], ['Lazy-load kartu per kolom', false]],
            ],
            'T10' => [
                'title' => '[UI] Kontras teks label di modal task detail rendah pada dark mode',
                'desc' => "Pada dark mode, teks label berwarna kuning & abu-abu di modal task detail sulit dibaca (kontras di bawah standar WCAG AA).",
                'type' => 'enhancement', 'cat' => 'frontend', 'priority' => 'low', 'status' => 'open',
                'reporter' => 'qa', 'assignee' => 'fe', 'co' => [],
                'created' => '2026-12-07 09:30', 'resolved' => null, 'closed' => null, 'solution' => null,
                'comments' => [],
                'checklist' => [],
            ],
        ];

        foreach ($specs as $key => $s) {
            $created = $this->clampToNow(Carbon::parse($s['created']));
            $done = in_array($s['status'], ['resolved', 'closed'], true);

            // Tiket aktif TANPA SLA: scheduler sla:check (tiap 5 menit) mengirim notifikasi ke tim.
            $policy = $done ? ($sla->get($s['priority']) ?? $slaGlobal->get($s['priority'])) : null;

            $ticket = BugTicket::updateOrCreate(
                ['project_id' => $this->project->id, 'title' => $s['title']],
                [
                    'milestone_id' => $this->milestones['ms6']->id,
                    'reporter_id' => $this->team[$s['reporter']]->id,
                    'assignee_id' => $this->team[$s['assignee']]->id,
                    'description' => $s['desc'],
                    'type' => $s['type'],
                    'error_category' => $s['cat'],
                    'solution' => $s['solution'],
                    'priority' => $s['priority'],
                    'status' => $s['status'],
                    'sla_policy_id' => $policy?->id,
                    'sla_due_at' => $policy ? $created->copy()->addMinutes($policy->resolution_minutes) : null,
                    'sla_breached' => false,
                    'sla_paused' => false,
                    'resolved_at' => $s['resolved'] ? Carbon::parse($s['resolved']) : null,
                    'closed_at' => $s['closed'] ? Carbon::parse($s['closed']) : null,
                ]
            );
            $updated = $s['closed'] ?? $s['resolved'] ?? collect($s['comments'])->last()[2] ?? $s['created'];
            $this->backdate($ticket, $created, $this->clampToNow(Carbon::parse($updated)));

            $ticket->assignees()->sync(
                collect([$s['assignee']])->merge($s['co'])->map(fn ($k) => $this->team[$k]->id)->unique()->values()->all()
            );

            foreach (['qa', 'pm'] as $w) {
                TicketWatcher::firstOrCreate(['ticket_id' => $ticket->id, 'user_id' => $this->team[$w]->id]);
            }

            foreach ($s['comments'] as [$by, $body, $at]) {
                $c = TicketComment::updateOrCreate(
                    ['ticket_id' => $ticket->id, 'user_id' => $this->team[$by]->id, 'body' => $body],
                    []
                );
                $this->backdate($c, $this->clampToNow(Carbon::parse($at)));
            }

            foreach ($s['checklist'] as $i => [$body, $isDone]) {
                TicketChecklist::updateOrCreate(
                    ['ticket_id' => $ticket->id, 'body' => $body],
                    ['is_done' => $isDone, 'sort_order' => $i + 1, 'created_by' => $this->team[$s['assignee']]->id]
                );
            }

            if ($s['status'] !== 'open') {
                $h = TicketHistory::firstOrCreate(
                    ['ticket_id' => $ticket->id, 'field_changed' => 'status', 'new_value' => $s['status']],
                    [
                        'actor_id' => $this->team[$s['assignee']]->id,
                        'old_value' => 'open',
                        'description' => "Status tiket diperbarui ke {$s['status']}.",
                    ]
                );
                $this->backdate($h, $this->clampToNow(Carbon::parse($updated)));
            }

            $this->tickets[$key] = $ticket;
        }

        TicketLink::firstOrCreate(
            ['source_ticket_id' => $this->tickets['T5']->id, 'target_ticket_id' => $this->tickets['T10']->id, 'link_type' => 'relates_to'],
            ['created_by' => $this->team['qa']->id]
        );

        $this->command->info('  ✓ 10 bug tiket paralel testing (tiket aktif tanpa SLA → tidak memicu notifikasi sla:check)');
    }

    // ─── Task ────────────────────────────────────────────────────────────

    /**
     * Spec: [sprint, judul, deskripsi, assignee, co-assignee[], story point, jam, offset mulai, offset selesai, label[], priority, status?, tiket?]
     * Offset = hari kalender dari tanggal mulai sprint (akhir pekan otomatis digeser ke hari kerja).
     */
    private function taskSpecs(): array
    {
        return [
            // Sprint 1 — Kick-off, BRD & Scope MVP
            ['sp1', 'Kick-off meeting & project charter Flovig', 'Kick-off bersama seluruh tim: tujuan produk, ruang lingkup v1.0, peran tim, ritme sprint 2 mingguan, dan saluran komunikasi.', 'pm', ['qa', 'be', 'fe'], 2, 4, 0, 1, ['Planning'], 'high'],
            ['sp1', 'Penyusunan BRD & PRD modul Project Management', 'Dokumen kebutuhan bisnis & produk: project, milestone, sprint, task, ticket, timesheet, kolaborasi, client portal, dan billing.', 'pm', ['fe'], 5, 12, 1, 7, ['Planning'], 'high'],
            ['sp1', 'Riset kompetitor & desain paket langganan', 'Perbandingan fitur & harga aplikasi project management sejenis sebagai dasar paket Task Management, HRIS, dan Pro.', 'pm', [], 3, 8, 2, 8, ['Planning', 'Billing'], 'medium'],
            ['sp1', 'Matriks role & permission (admin, member, client)', 'Pemetaan hak akses per menu & aksi untuk role default; permission dibuat dinamis agar admin company bisa mengatur ulang.', 'pm', ['be'], 3, 6, 3, 9, ['Planning'], 'high'],
            ['sp1', 'Roadmap rilis v1.0 & estimasi sprint', 'Penyusunan roadmap Juni–November, pembagian milestone, dan estimasi kapasitas tim per sprint.', 'pm', [], 2, 4, 8, 11, ['Planning'], 'medium'],

            // Sprint 2 — Arsitektur, ERD & Design System
            ['sp2', 'Arsitektur multi-tenant per company', 'Isolasi data per company memakai global scope & company_id otomatis, termasuk bypass khusus super admin.', 'be', [], 8, 14, 0, 6, ['Backend'], 'urgent'],
            ['sp2', 'ERD project, milestone, sprint, task & ticket', 'Rancangan skema database modul Project Management beserta relasi multi-assignee, label, checklist, dan dependency.', 'be', ['pm'], 8, 12, 0, 4, ['Backend', 'Planning'], 'urgent'],
            ['sp2', 'ERD modul HRIS & Payroll', 'Rancangan skema karyawan, absensi, pengajuan, approval, dan payroll.', 'be', [], 5, 10, 3, 8, ['Backend', 'HRIS & Payroll'], 'medium'],
            ['sp2', 'Design system & UI kit Flovig (Tailwind, dark mode)', 'Token warna, tipografi, komponen tombol, form, badge, modal, tabel, dan kartu; mendukung light & dark mode.', 'fe', [], 8, 16, 0, 7, ['UI/UX'], 'high'],
            ['sp2', 'Wireframe & hi-fi dashboard dan project workspace', 'Mockup dashboard, daftar project, workspace project (overview, board, sprint, ticket), dan alur onboarding company.', 'fe', ['pm'], 8, 18, 3, 11, ['UI/UX'], 'high'],
            ['sp2', 'Setup repository, server staging & deploy webhook', 'Repository Git, environment staging, dan auto-deploy via webhook setiap push ke branch dev.', 'be', [], 5, 8, 1, 4, ['DevOps'], 'high'],
            ['sp2', 'Strategi testing & Definition of Done', 'Standar pengujian per task, template test case, dan Definition of Done yang dipakai seluruh sprint.', 'qa', ['pm'], 2, 6, 7, 10, ['QA/Testing'], 'medium'],

            // Sprint 3 — Auth, Company, Role & Permission
            ['sp3', 'Login, registrasi company & verifikasi email', 'Registrasi company baru beserta admin pertama, login, lupa password, dan verifikasi email.', 'be', ['fe'], 5, 10, 0, 4, ['Backend'], 'urgent'],
            ['sp3', 'Manajemen user & undangan anggota', 'Admin mengundang anggota via email, mengatur status aktif, dan unit organisasi user.', 'be', [], 5, 8, 2, 7, ['Backend'], 'high'],
            ['sp3', 'Permission dinamis (Spatie) & halaman Permission Management', 'Hak akses tidak hardcode per role; admin mengatur permission per role lewat Master Data → Permission Management.', 'be', ['fe'], 8, 14, 1, 9, ['Backend'], 'urgent'],
            ['sp3', 'Struktur organisasi & level struktural', 'Unit organisasi bertingkat dengan kode otomatis dan level struktural per company.', 'be', [], 3, 8, 7, 10, ['Backend'], 'medium'],
            ['sp3', 'Layout utama: sidebar, header & global search', 'Layout aplikasi responsif, sidebar per modul, module switcher, dan pencarian global.', 'fe', [], 5, 10, 0, 8, ['Frontend', 'UI/UX'], 'high'],
            ['sp3', 'Test case autentikasi & permission', 'Pengujian login, registrasi, undangan, dan kombinasi permission per role.', 'qa', [], 3, 8, 7, 11, ['QA/Testing'], 'medium'],

            // Sprint 4 — Project, Milestone, Board & Task
            ['sp4', 'CRUD project, anggota project & status kustom', 'Pembuatan project, anggota dengan peran & kapasitas jam, serta status project yang bisa diatur.', 'be', ['fe'], 5, 10, 0, 3, ['Project Mgmt'], 'urgent'],
            ['sp4', 'Project template & board column template', 'Template project dan template kolom board default yang otomatis diterapkan saat project dibuat.', 'be', [], 5, 8, 2, 7, ['Project Mgmt'], 'high'],
            ['sp4', 'Milestone: kode otomatis, PIC, priority & approval client', 'Milestone dengan kode MS-xx, PIC, prioritas, release target, dan persetujuan client.', 'be', ['fe'], 5, 8, 3, 8, ['Project Mgmt'], 'high'],
            ['sp4', 'Halaman project workspace (overview & tab modul)', 'Workspace project dengan ringkasan progress, tab board, sprint, ticket, files, dan aktivitas.', 'fe', [], 5, 12, 0, 7, ['Frontend'], 'high'],
            ['sp4', 'Board Kanban drag & drop antar kolom', 'Board per project dengan drag & drop kartu, urutan tersimpan, dan kolom done menandai task selesai.', 'fe', ['be'], 8, 16, 2, 10, ['Frontend', 'Project Mgmt'], 'urgent'],
            ['sp4', 'Task detail: multi-assignee, label & cover image', 'Modal task detail dengan banyak assignee, label berwarna, cover image, prioritas, dan estimasi.', 'be', ['fe'], 5, 10, 4, 9, ['Project Mgmt'], 'high'],
            ['sp4', 'Checklist, lampiran & komentar task', 'Checklist bertingkat, lampiran file/link, dan komentar dengan mention.', 'fe', ['be'], 5, 10, 7, 11, ['Project Mgmt'], 'medium'],
            ['sp4', 'Task dependency & Gantt timeline', 'Relasi finish-to-start antar task dan tampilan timeline Gantt per project.', 'fe', [], 5, 12, 8, 11, ['Frontend'], 'medium'],
            ['sp4', 'Pengujian project, milestone, board & task', 'Regression fungsional modul project, milestone, board, dan task detail.', 'qa', [], 3, 10, 8, 11, ['QA/Testing'], 'medium'],

            // Sprint 5 — Sprint, Ticket & SLA, Recurring Task
            ['sp5', 'Modul sprint & backlog', 'Sprint dengan goal, periode, status, dan perpindahan task dari backlog ke sprint.', 'be', ['fe'], 8, 14, 0, 4, ['Project Mgmt'], 'high'],
            ['sp5', 'Burndown & velocity chart', 'Grafik burndown per sprint dan velocity antar sprint berdasarkan story point.', 'fe', [], 5, 10, 3, 8, ['Frontend'], 'medium'],
            ['sp5', 'Recurring task definition & scheduler', 'Task berulang harian/mingguan/bulanan yang dibuat otomatis oleh scheduler.', 'be', [], 3, 6, 2, 4, ['Backend'], 'medium'],
            ['sp5', 'Bug ticket: tipe, kategori error, solusi & merge tiket', 'Tiket bug/issue/enhancement dengan kategori error, solusi, multi-assignee, dan penggabungan tiket duplikat.', 'be', ['fe'], 8, 14, 3, 9, ['Ticket & SLA'], 'urgent'],
            ['sp5', 'Template tiket, checklist, watcher & link tiket', 'Template isi tiket, checklist, watcher, riwayat perubahan, dan relasi antar tiket.', 'fe', [], 5, 10, 7, 11, ['Ticket & SLA'], 'medium'],
            ['sp5', 'SLA policy, eskalasi & scheduler sla:check', 'Target respons & resolusi per prioritas, peringatan saat mendekati batas, dan eskalasi otomatis saat terlewat.', 'be', [], 5, 10, 7, 10, ['Ticket & SLA', 'Backend'], 'high'],
            ['sp5', 'Customer request & alur approval', 'Permintaan dari client yang bisa disetujui lalu dikonversi menjadi task atau tiket.', 'be', ['pm'], 5, 8, 8, 11, ['Project Mgmt'], 'medium'],
            ['sp5', 'Pengujian sprint, tiket & SLA', 'Pengujian alur sprint, perhitungan SLA, dan notifikasi eskalasi.', 'qa', [], 3, 10, 8, 11, ['QA/Testing'], 'medium'],

            // Sprint 6 — Timesheet, Calendar, Notifikasi & Kolaborasi
            ['sp6', 'Time log / timesheet & timer berjalan', 'Pencatatan jam kerja manual maupun timer per task, rekap timesheet per user & project.', 'be', ['fe'], 5, 10, 0, 4, ['Project Mgmt'], 'high'],
            ['sp6', 'Kalender project & sinkronisasi Google Calendar', 'Kalender gabungan deadline task, milestone, dan event; sinkron dua arah dengan Google Calendar.', 'be', [], 5, 10, 1, 7, ['Backend'], 'medium'],
            ['sp6', 'Google Meet otomatis di milestone, sprint & task', 'Pembuatan link Google Meet otomatis untuk meeting milestone, sprint (termasuk berulang), dan task.', 'be', ['fe'], 5, 8, 7, 10, ['Backend'], 'medium'],
            ['sp6', 'Notifikasi in-app & web push', 'Pusat notifikasi, badge belum dibaca, dan web push untuk assignment, mention, serta deadline.', 'fe', ['be'], 5, 8, 0, 4, ['Frontend'], 'high'],
            ['sp6', 'File manager project (folder bersarang)', 'Upload & kelola file per project dengan folder di dalam folder dan pratinjau file.', 'fe', ['be'], 5, 10, 3, 9, ['Kolaborasi'], 'medium'],
            ['sp6', 'Chat project, forum & direct message', 'Chat per project, forum diskusi, dan pesan langsung dengan reaction & status dibaca.', 'be', ['fe'], 8, 14, 2, 10, ['Kolaborasi'], 'high'],
            ['sp6', 'Pengujian timesheet, kalender & kolaborasi', 'Pengujian timer, sinkron kalender, Google Meet, notifikasi, file manager, dan chat.', 'qa', [], 3, 10, 8, 11, ['QA/Testing'], 'medium'],

            // Sprint 7 — HRIS: Karyawan & Absensi [HOLD Release]
            ['sp7', 'Data karyawan & profil kepegawaian', 'Master data karyawan: jabatan, unit, status kepegawaian, dan data pendukung payroll.', 'be', ['fe'], 5, 10, 0, 4, ['HRIS & Payroll'], 'medium'],
            ['sp7', 'Absensi web dengan geofence lokasi', 'Clock-in/out berbasis lokasi dengan radius kantor yang bisa diatur.', 'be', [], 8, 14, 1, 8, ['HRIS & Payroll'], 'medium'],
            ['sp7', 'Self-service face enrollment & verifikasi wajah', 'Karyawan mendaftarkan wajah sendiri dan verifikasi wajah saat absen.', 'be', ['fe'], 8, 14, 3, 10, ['HRIS & Payroll'], 'medium'],
            ['sp7', 'Pengaturan absensi khusus admin', 'Jam kerja, toleransi keterlambatan, dan lokasi absensi hanya bisa diatur admin.', 'be', [], 3, 6, 7, 9, ['HRIS & Payroll'], 'low'],
            ['sp7', 'Integrasi sumber absensi via API (mesin eksternal)', 'Penerimaan data absensi dari mesin/aplikasi eksternal melalui API key per sumber.', 'be', [], 5, 8, 8, 11, ['HRIS & Payroll'], 'low'],
            ['sp7', 'Dashboard HRIS & module switcher', 'Halaman ringkasan HRIS dan perpindahan modul Task Management ↔ HRIS.', 'fe', [], 3, 8, 0, 7, ['HRIS & Payroll', 'Frontend'], 'medium'],
            ['sp7', 'Pengujian data karyawan & absensi', 'Pengujian absensi geofence, face enrollment, dan pengaturan admin.', 'qa', [], 3, 8, 8, 11, ['QA/Testing', 'HRIS & Payroll'], 'medium'],

            // Sprint 8 — HRIS: Pengajuan & Approval [HOLD Release]
            ['sp8', 'Pengajuan cuti, jenis cuti & saldo', 'Pengajuan cuti dengan jenis cuti, saldo tahunan, dan lampiran.', 'be', ['fe'], 5, 10, 0, 4, ['HRIS & Payroll'], 'medium'],
            ['sp8', 'Lembur & aturan perhitungan lembur', 'Pengajuan lembur dan perhitungan upah lembur sesuai aturan yang dapat dikonfigurasi.', 'be', [], 5, 8, 2, 8, ['HRIS & Payroll'], 'medium'],
            ['sp8', 'Reimbursement & kasbon', 'Pengajuan reimbursement dengan bukti dan kasbon dengan cicilan potong gaji.', 'fe', ['be'], 5, 10, 1, 8, ['HRIS & Payroll'], 'medium'],
            ['sp8', 'Approval berjenjang (atasan → HR)', 'Kebijakan approval bertingkat per jenis pengajuan berdasarkan struktur organisasi.', 'be', ['pm'], 8, 12, 4, 10, ['HRIS & Payroll'], 'high'],
            ['sp8', 'Notifikasi pengajuan & approval', 'Notifikasi in-app & email untuk pengajuan baru, disetujui, atau ditolak.', 'fe', [], 3, 6, 8, 10, ['HRIS & Payroll'], 'low'],
            ['sp8', 'Pengujian pengajuan & approval', 'Pengujian alur pengajuan cuti, lembur, reimburse, kasbon, dan approval berjenjang.', 'qa', [], 3, 8, 9, 11, ['QA/Testing', 'HRIS & Payroll'], 'medium'],

            // Sprint 9 — Payroll [HOLD Release]
            ['sp9', 'Komponen gaji karyawan & setting payroll', 'Gaji pokok, tunjangan, potongan, BPJS, dan periode payroll per company.', 'be', [], 5, 10, 0, 4, ['HRIS & Payroll'], 'medium'],
            ['sp9', 'Perhitungan PPh 21 (TER) & konfigurasi pajak', 'Perhitungan PPh 21 metode TER kategori A/B/C, PTKP, dan pembulatan sesuai ketentuan.', 'be', ['qa'], 8, 16, 1, 9, ['HRIS & Payroll'], 'high'],
            ['sp9', 'Bonus, potongan kasbon & integrasi lembur ke payroll', 'Bonus, cicilan kasbon, dan upah lembur otomatis masuk ke perhitungan payroll.', 'be', [], 5, 10, 7, 10, ['HRIS & Payroll'], 'medium'],
            ['sp9', 'Generate & export slip gaji PDF', 'Slip gaji per karyawan dalam format PDF dan rekap payroll Excel.', 'fe', ['be'], 5, 8, 3, 9, ['HRIS & Payroll', 'Frontend'], 'medium'],
            ['sp9', 'Validasi hasil payroll vs perhitungan manual HR', 'Perbandingan hasil payroll sistem dengan perhitungan manual HR untuk 1 periode.', 'qa', ['be'], 3, 8, 8, 11, ['QA/Testing', 'HRIS & Payroll'], 'high'],

            // Sprint 10 — Client Portal, Invoice, Budget, Risk & KB
            ['sp10', 'Client portal (token akses client)', 'Client melihat progress, milestone, dan request project melalui portal dengan token akses.', 'be', ['fe'], 5, 10, 0, 4, ['Project Mgmt'], 'high'],
            ['sp10', 'Invoice & item invoice', 'Invoice per project untuk client beserta item, status pembayaran, dan unduh PDF.', 'be', [], 5, 8, 2, 7, ['Backend'], 'medium'],
            ['sp10', 'Budget entry & alert threshold project', 'Pencatatan anggaran & realisasi biaya project dengan peringatan saat melewati ambang batas.', 'fe', ['be'], 3, 8, 3, 8, ['Project Mgmt'], 'medium'],
            ['sp10', 'Risk register project', 'Pencatatan risiko project dengan probabilitas, dampak, mitigasi, dan PIC.', 'fe', [], 3, 6, 7, 9, ['Project Mgmt'], 'low'],
            ['sp10', 'Knowledge base artikel & lampiran', 'Artikel dokumentasi per project dengan lampiran file.', 'fe', [], 3, 8, 0, 4, ['Kolaborasi'], 'low'],
            ['sp10', 'Integrasi repository GitHub di project', 'Menautkan repository GitHub ke project untuk melihat commit & pull request terbaru.', 'be', [], 3, 6, 7, 10, ['Backend'], 'low'],
            ['sp10', 'Pengujian client portal, keuangan & knowledge base', 'Pengujian akses client portal, invoice, budget, risk, dan knowledge base.', 'qa', [], 3, 8, 8, 11, ['QA/Testing'], 'medium'],

            // Sprint 11 — Billing, Super Admin, AI Assistant & Analytics
            ['sp11', 'Paket langganan, kuota & paket Custom', 'Paket dengan kuota user, storage, dan project; paket Custom yang kuotanya bisa diatur.', 'be', ['pm'], 8, 12, 0, 4, ['Billing'], 'urgent'],
            ['sp11', 'Checkout langganan, metode bayar & biaya layanan', 'Pemilihan paket, metode pembayaran dengan biaya layanan per metode, dan aktivasi otomatis.', 'be', ['fe'], 8, 14, 2, 9, ['Billing'], 'urgent'],
            ['sp11', 'Panel Super Admin (company, paket, promo, PPN)', 'Pengelolaan company, paket, custom package, kode promo, dan tarif PPN.', 'fe', ['be'], 5, 12, 0, 8, ['Billing', 'Frontend'], 'high'],
            ['sp11', 'AI Assistant panel', 'Panel AI Assistant yang bisa diperbesar/minimize untuk menjawab pertanyaan seputar project & penggunaan Flovig.', 'be', ['fe'], 8, 16, 3, 10, ['AI Assistant'], 'high'],
            ['sp11', 'Analytics & laporan (filter tanggal, per user, export)', 'Dashboard analytics dengan filter rentang tanggal & per user, serta export laporan.', 'fe', [], 5, 12, 4, 10, ['Frontend'], 'medium'],
            ['sp11', 'Pengujian billing & AI Assistant', 'Pengujian alur langganan end-to-end, kuota paket, dan jawaban AI Assistant.', 'qa', [], 3, 8, 9, 11, ['QA/Testing'], 'high'],

            // Sprint 12 — Regression QA, Security & Performance
            ['sp12', 'Test plan & regression suite end-to-end rilis v1.0', 'Test plan rilis v1.0 untuk seluruh modul Project Management, Billing, dan AI Assistant (HRIS tidak termasuk).', 'qa', [], 5, 12, 0, 3, ['QA/Testing'], 'urgent'],
            ['sp12', 'Regression test seluruh modul Project Management', 'Eksekusi regression suite lintas browser serta pencatatan temuan sebagai tiket.', 'qa', ['pm'], 8, 16, 2, 9, ['QA/Testing'], 'urgent'],
            ['sp12', 'Security review: isolasi tenant, permission & upload file', 'Pemeriksaan kebocoran data antar company, celah permission, dan validasi upload file.', 'be', ['qa'], 5, 10, 1, 7, ['Backend', 'QA/Testing'], 'urgent'],
            ['sp12', 'Load test & optimasi query (N+1, index)', 'Load test halaman utama dan optimasi query lambat dengan eager loading & index.', 'be', [], 5, 10, 3, 9, ['DevOps'], 'high'],
            ['sp12', 'Fix bug regression batch 1 — backend', 'Perbaikan temuan regression di sisi backend.', 'be', [], 8, 14, 7, 11, ['Bug Fix'], 'high'],
            ['sp12', 'Fix bug regression batch 1 — frontend/UI', 'Perbaikan temuan regression di sisi tampilan dan interaksi.', 'fe', [], 5, 12, 7, 11, ['Bug Fix'], 'high'],
            ['sp12', 'Keputusan go/no-go: HRIS & Payroll di-HOLD dari rilis v1.0', 'Rapat go/no-go memutuskan rilis v1.0 fokus pada Project Management. Modul HRIS & Payroll tetap berjalan, namun di-HOLD dan disembunyikan dari rangkaian rilis sampai diskusi lanjutan.', 'pm', ['qa', 'be', 'fe'], 1, 2, 9, 10, ['Planning', 'HRIS & Payroll', 'HOLD'], 'high'],

            // Sprint 13 — UAT & Go-Live
            ['sp13', 'UAT bersama perwakilan user & sign-off', 'User Acceptance Test bersama perwakilan calon user dan penandatanganan sign-off rilis v1.0.', 'pm', ['qa'], 3, 8, 0, 1, ['QA/Testing'], 'urgent'],
            ['sp13', 'Setup production: SSL, backup & monitoring', 'Server production, SSL, backup database harian, dan monitoring uptime & error log.', 'be', [], 5, 10, 0, 1, ['DevOps'], 'urgent'],
            ['sp13', 'Hide modul HRIS dari rilis v1.0 [HOLD]', 'Menyembunyikan menu & paket HRIS dari rangkaian rilis v1.0. Modul tetap berjalan di sistem dan dapat diaktifkan kembali setelah diskusi lanjutan.', 'be', ['pm'], 2, 4, 0, 1, ['HRIS & Payroll', 'HOLD', 'DevOps'], 'high'],
            ['sp13', 'Seeder default production (permission, paket, board template)', 'Menjalankan data master default di production: permission, paket langganan, template kolom board, dan konfigurasi pajak.', 'be', [], 2, 4, 1, 1, ['DevOps'], 'high'],
            ['sp13', 'Go-Live v1.0 production (17 Nov 2026)', 'Deploy rilis v1.0 ke production, smoke test, dan pengumuman rilis.', 'be', ['qa', 'pm', 'fe'], 3, 6, 1, 1, ['DevOps'], 'urgent'],
            ['sp13', 'Update landing page & panduan pengguna', 'Pembaruan landing page sesuai fitur rilis v1.0 dan panduan pengguna Flovig.', 'fe', ['pm'], 3, 6, 0, 3, ['Frontend'], 'medium'],
            ['sp13', 'Smoke test production pasca go-live', 'Pengujian cepat alur utama di production setelah rilis.', 'qa', [], 2, 4, 1, 2, ['QA/Testing'], 'urgent'],

            // Sprint 14 — Hypercare & Paralel Testing #1
            ['sp14', 'Onboarding company/user awal & sesi training', 'Pendampingan company pertama: setup project, undangan anggota, dan sesi training penggunaan.', 'pm', [], 3, 8, 0, 8, ['Project Mgmt'], 'high'],
            ['sp14', 'Monitoring error log & uptime pasca rilis', 'Pemantauan error log, uptime, dan performa harian selama dua minggu pertama pasca rilis.', 'be', [], 3, 8, 0, 11, ['DevOps'], 'high'],
            ['sp14', 'Hotfix feedback awal user (UI & alur pendaftaran)', 'Perbaikan cepat dari masukan user awal terkait tampilan dan alur pendaftaran company.', 'fe', ['be'], 5, 10, 1, 7, ['Bug Fix'], 'high'],
            ['sp14', 'Project tidak bisa dihapus, hanya diarsipkan', 'Mencegah kehilangan data: aksi hapus project diganti menjadi arsip.', 'be', [], 2, 4, 3, 7, ['Project Mgmt'], 'medium'],
            ['sp14', 'Akun demo project untuk calon pelanggan', 'Data demo lengkap untuk kebutuhan presentasi ke calon pelanggan.', 'fe', [], 2, 4, 7, 10, ['Project Mgmt'], 'medium'],
            ['sp14', 'Skenario & checklist paralel testing internal', 'Skenario paralel testing: tim internal menjalankan project nyata di Flovig sambil tetap memakai proses lama sebagai pembanding.', 'qa', ['pm'], 3, 6, 7, 11, ['QA/Testing'], 'high'],

            // Sprint 15 — Paralel Testing #2 & Quick Fix (AKTIF)
            ['sp15', 'Tim internal menjalankan project nyata di Flovig (paralel)', 'Seluruh pekerjaan internal Desember dicatat di Flovig berdampingan dengan proses lama; selisih & kendala dicatat sebagai tiket.', 'pm', ['qa'], 5, 16, 0, 11, ['QA/Testing', 'Project Mgmt'], 'high', 'in_progress'],
            ['sp15', 'Filter & kolom "Dibuat Oleh" + multi-assignee di work activities', 'Filter dan kolom pembuat di halaman work activities serta dukungan multi-assignee.', 'be', [], 3, 6, 0, 3, ['Project Mgmt'], 'medium', 'review'],
            ['sp15', 'Perbaikan burndown untuk task yang dipindah sprint', 'Perhitungan scope burndown mengikuti riwayat perpindahan task antar sprint.', 'be', [], 3, 8, 0, 4, ['Bug Fix'], 'medium', 'in_progress', 'T2'],
            ['sp15', 'Optimasi load board project dengan >300 task', 'Eager loading, index tambahan, dan lazy-load kartu per kolom agar board besar dimuat < 1,5 detik.', 'be', ['fe'], 5, 12, 0, 8, ['Bug Fix', 'DevOps'], 'high', 'in_progress', 'T9'],
            ['sp15', 'Uji kuota paket pada skenario upgrade/downgrade', 'Pengujian kuota user, storage, dan project saat company upgrade maupun downgrade paket.', 'qa', [], 3, 8, 0, 7, ['QA/Testing', 'Billing'], 'high', 'in_progress', 'T6'],
            ['sp15', 'Perbaikan UI: badge SLA & kontras dark mode', 'Menyamakan badge SLA di daftar & detail tiket serta memperbaiki kontras label pada dark mode.', 'fe', [], 2, 6, 3, 9, ['Bug Fix', 'Frontend'], 'medium', 'todo', 'T5'],
            ['sp15', 'Rekap harian temuan paralel testing', 'Triage harian temuan paralel testing, penentuan prioritas, dan laporan ringkas ke PM.', 'qa', [], 2, 8, 0, 11, ['QA/Testing'], 'medium', 'in_progress'],

            // Sprint 16 — Hardening & Persiapan v1.1 (PLANNED)
            ['sp16', 'Fix temuan paralel testing batch 2', 'Perbaikan sisa temuan paralel testing yang belum selesai di Sprint 15.', 'be', ['fe'], 5, 14, 0, 8, ['Bug Fix'], 'high', 'todo'],
            ['sp16', 'Regression final sebelum penambahan user', 'Regression menyeluruh setelah perbaikan paralel testing, sebelum user baru ditambahkan.', 'qa', [], 3, 10, 7, 10, ['QA/Testing'], 'high', 'todo'],
            ['sp16', 'Runbook support & SOP eskalasi tiket user', 'Panduan penanganan tiket user: kanal laporan, prioritas, SLA, dan jalur eskalasi.', 'pm', [], 2, 6, 0, 3, ['Project Mgmt'], 'medium', 'todo'],
            ['sp16', 'Review kapasitas & performa server', 'Evaluasi kapasitas server dan rencana scaling sebelum jumlah user bertambah.', 'be', [], 2, 6, 1, 3, ['DevOps'], 'medium', 'todo'],
            ['sp16', 'Diskusi lanjutan & keputusan rilis modul HRIS [HOLD]', 'Membahas kesiapan modul HRIS & Payroll dan memutuskan apakah ikut rilis v1.1 atau tetap HOLD.', 'pm', ['qa', 'be', 'fe'], 2, 4, 7, 10, ['Planning', 'HRIS & Payroll', 'HOLD'], 'medium', 'todo'],
            ['sp16', 'Scoping & backlog rilis v1.1', 'Penyusunan backlog v1.1 dari masukan user awal dan hasil paralel testing.', 'pm', ['fe'], 2, 6, 3, 9, ['Planning'], 'medium', 'todo'],
        ];
    }

    private function seedTasks(): void
    {
        $specs = $this->taskSpecs();

        // Task tanpa sprint (milestone saja)
        $standalone = [
            'title' => 'Dokumentasi teknis & panduan sistem Flovig',
            'desc' => 'Panduan penggunaan Flovig: role & permission, alur Task Management, master data, AI Assistant, dan istilah penting.',
            'ms' => 'ms4', 'assignee' => 'pm', 'co' => ['fe'], 'pts' => 3, 'hrs' => 10,
            'start' => '2026-10-12', 'due' => '2026-10-28', 'labels' => ['Planning'], 'priority' => 'medium', 'status' => 'done',
        ];

        $order = 0;
        foreach ($specs as $s) {
            [$sp, $title, $desc, $assignee, $co, $pts, $hrs, $so, $eo, $labels, $priority] = $s;
            $status = $s[11] ?? 'done';
            $ticketKey = $s[12] ?? null;

            $sprintStart = $this->sprintDates[$sp]['start'];
            $start = $this->workday(Carbon::parse($sprintStart)->addDays($so), false);
            $due = $this->workday(Carbon::parse($sprintStart)->addDays($eo), true);
            if ($due->lt($start)) {
                $due = $start->copy();
            }

            $this->upsertTask([
                'title' => $title, 'desc' => $desc, 'ms' => $this->sprints[$sp]->milestone_id, 'sp' => $this->sprints[$sp]->id,
                'assignee' => $assignee, 'co' => $co, 'pts' => $pts, 'hrs' => $hrs,
                'start' => $start->toDateString(), 'due' => $due->toDateString(), 'labels' => $labels,
                'priority' => $priority, 'status' => $status, 'ticket' => $ticketKey, 'created' => $sprintStart,
            ], ++$order);
        }

        $this->upsertTask([
            'title' => $standalone['title'], 'desc' => $standalone['desc'], 'ms' => $this->milestones[$standalone['ms']]->id, 'sp' => null,
            'assignee' => $standalone['assignee'], 'co' => $standalone['co'], 'pts' => $standalone['pts'], 'hrs' => $standalone['hrs'],
            'start' => $standalone['start'], 'due' => $standalone['due'], 'labels' => $standalone['labels'],
            'priority' => $standalone['priority'], 'status' => $standalone['status'], 'ticket' => null, 'created' => $standalone['start'],
        ], ++$order);

        $this->command->info('  ✓ ' . count($this->tasks) . ' task + multi-assignee & label');
    }

    private function upsertTask(array $t, int $sortOrder): void
    {
        $isDone = $t['status'] === 'done';
        $completedAt = $isDone ? $this->at($t['due'], '16:00') : null;

        $task = Task::updateOrCreate(
            ['project_id' => $this->project->id, 'title' => $t['title']],
            [
                'milestone_id' => $t['ms'],
                'sprint_id' => $t['sp'],
                'ticket_id' => $t['ticket'] ? $this->tickets[$t['ticket']]->id : null,
                'description' => $t['desc'],
                'assigned_to' => $this->team[$t['assignee']]->id,
                'created_by' => $this->team['pm']->id,
                'status' => $t['status'],
                'completed_at' => $completedAt,
                'board_column_id' => $this->columnFor($t['status'])?->id,
                'priority' => $t['priority'],
                'start_date' => $t['start'],
                'due_date' => $t['due'],
                'estimated_hours' => $t['hrs'],
                'story_points' => $t['pts'],
                'sort_order' => $sortOrder,
            ]
        );

        $created = $this->clampToNow($this->at($t['created'], '08:30'));
        if ($created->gt($this->at($t['start'], '08:30'))) {
            $created = $this->clampToNow($this->at($t['start'], '08:30'));
        }
        $this->backdate($task, $created, $completedAt ?? $this->clampToNow($created->copy()->max(Carbon::parse('2026-12-07 09:00'))));

        $task->members()->sync(
            collect([$t['assignee']])->merge($t['co'])->map(fn ($k) => $this->team[$k]->id)->unique()->values()->all()
        );
        $task->labels()->sync(collect($t['labels'])->map(fn ($n) => $this->labels[$n]->id)->all());

        $this->tasks[$t['title']] = $task;
    }

    // ─── Detail task ─────────────────────────────────────────────────────

    private function seedChecklists(): void
    {
        $lists = [
            'Matriks role & permission (admin, member, client)' => ['Definition of Done', [
                ['Daftar menu & aksi per modul', true, 'pm'],
                ['Hak akses default admin, member, client', true, 'pm'],
                ['Review bersama developer', true, 'be'],
            ]],
            'Permission dinamis (Spatie) & halaman Permission Management' => ['Definition of Done', [
                ['Seeder permission default per role', true, 'be'],
                ['Admin bypass lewat Gate::before', true, 'be'],
                ['Halaman atur permission per role', true, 'fe'],
                ['Uji role member & client', true, 'qa'],
            ]],
            'Board Kanban drag & drop antar kolom' => ['Definition of Done', [
                ['Drag & drop antar kolom', true, 'fe'],
                ['Urutan kartu tersimpan', true, 'be'],
                ['Kolom done mengisi completed_at', true, 'be'],
                ['Responsif di tablet', true, 'fe'],
            ]],
            'SLA policy, eskalasi & scheduler sla:check' => ['Definition of Done', [
                ['Target respons & resolusi per prioritas', true, 'be'],
                ['Peringatan saat mencapai 75% waktu SLA', true, 'be'],
                ['Eskalasi otomatis saat SLA terlewat', true, 'be'],
                ['Jeda SLA saat menunggu client', true, 'be'],
            ]],
            'Self-service face enrollment & verifikasi wajah' => ['Definition of Done', [
                ['Pendaftaran wajah oleh karyawan sendiri', true, 'be'],
                ['Verifikasi wajah saat absen', true, 'be'],
                ['Uji kondisi cahaya redup', true, 'qa'],
            ]],
            'Perhitungan PPh 21 (TER) & konfigurasi pajak' => ['Validasi Perhitungan', [
                ['Tarif TER kategori A, B, C', true, 'be'],
                ['PTKP sesuai status karyawan', true, 'be'],
                ['Perhitungan masa Desember (tahunan)', true, 'be'],
                ['Cocok dengan perhitungan manual HR', true, 'qa'],
            ]],
            'Security review: isolasi tenant, permission & upload file' => ['Checklist Security', [
                ['Global scope company di semua model tenant', true, 'be'],
                ['Akses lintas company ditolak (403/404)', true, 'qa'],
                ['Validasi tipe & ukuran upload file', true, 'be'],
                ['Rate limit login', true, 'be'],
            ]],
            'Setup production: SSL, backup & monitoring' => ['Checklist Production', [
                ['SSL aktif & auto-renew', true, 'be'],
                ['Backup database harian', true, 'be'],
                ['Queue worker & scheduler berjalan', true, 'be'],
                ['Monitoring uptime & error log', true, 'be'],
            ]],
            'Hide modul HRIS dari rilis v1.0 [HOLD]' => ['Checklist HOLD HRIS', [
                ['Menu HRIS disembunyikan dari rilis v1.0', true, 'be'],
                ['Paket HRIS tidak ditawarkan di halaman harga', true, 'be'],
                ['Data & modul HRIS tetap berjalan', true, 'qa'],
                ['Catatan HOLD di milestone rilis', true, 'pm'],
            ]],
            'Go-Live v1.0 production (17 Nov 2026)' => ['Checklist Go-Live', [
                ['Backup database sebelum deploy', true, 'be'],
                ['Migrasi & seeder default dijalankan', true, 'be'],
                ['Smoke test alur utama', true, 'qa'],
                ['Rencana rollback disiapkan', true, 'be'],
                ['Pengumuman rilis', true, 'pm'],
            ]],
            'Tim internal menjalankan project nyata di Flovig (paralel)' => ['Skenario Paralel Testing', [
                ['Semua project internal Desember dibuat di Flovig', true, 'pm'],
                ['Daily task & timesheet dicatat di Flovig', true, 'qa'],
                ['Sprint review memakai burndown Flovig', false, null],
                ['Bandingkan laporan Flovig vs proses lama', false, null],
                ['Rekomendasi kesiapan penambahan user', false, null],
            ]],
            'Optimasi load board project dengan >300 task' => ['Definition of Done', [
                ['Hilangkan N+1 query label & anggota', true, 'be'],
                ['Index tambahan untuk filter board', false, null],
                ['Lazy-load kartu per kolom', false, null],
                ['Waktu muat < 1,5 detik di project 300+ task', false, null],
            ]],
            'Uji kuota paket pada skenario upgrade/downgrade' => ['Skenario Uji', [
                ['Upgrade paket menambah kuota seketika', true, 'qa'],
                ['Downgrade saat pemakaian melebihi kuota', true, 'qa'],
                ['Kuota storage setelah file dihapus', false, null],
                ['Paket Custom dengan kuota manual', false, null],
            ]],
        ];

        $count = 0;
        foreach ($lists as $taskTitle => [$group, $items]) {
            $task = $this->tasks[$taskTitle] ?? null;
            if (!$task) {
                continue;
            }
            $cl = TaskChecklist::updateOrCreate(['task_id' => $task->id, 'title' => $group], ['sort_order' => 0]);
            foreach ($items as $i => [$title, $isDone, $by]) {
                TaskChecklistItem::updateOrCreate(
                    ['checklist_id' => $cl->id, 'title' => $title],
                    [
                        'is_done' => $isDone,
                        'sort_order' => $i,
                        'completed_at' => $isDone ? ($task->completed_at ?? $this->clampToNow($task->start_date->copy()->setTime(15, 0)->addDay())) : null,
                        'completed_by' => $isDone && $by ? $this->team[$by]->id : null,
                    ]
                );
            }
            $count++;
        }

        $this->command->info("  ✓ Checklist di {$count} task");
    }

    private function seedComments(): void
    {
        $comments = [
            'Penyusunan BRD & PRD modul Project Management' => [
                ['pm', 'Draft BRD v1 sudah di-share. Mohon review terutama bagian sprint & ticket SLA sebelum Jumat.', '2026-06-04 10:00'],
                ['fe', 'Sudah saya review, saya tambahkan kebutuhan dark mode dan tampilan Gantt di bagian non-functional.', '2026-06-05 14:20'],
            ],
            'Permission dinamis (Spatie) & halaman Permission Management' => [
                ['be', 'Role disederhanakan jadi admin, member, client. Akses detail diatur lewat permission, bukan hardcode per role.', '2026-07-02 11:00'],
                ['qa', 'Sudah diuji 3 role × 25 permission, semua sesuai matriks. Ada 1 menu yang masih muncul untuk client, sudah dilaporkan.', '2026-07-09 15:30'],
            ],
            'Board Kanban drag & drop antar kolom' => [
                ['fe', 'Drag & drop sudah jalan, urutan kartu dikirim per kolom supaya tidak bentrok.', '2026-07-21 16:00'],
                ['pm', 'Mantap. Tolong pastikan kartu yang masuk kolom Done otomatis dianggap selesai di laporan.', '2026-07-22 09:15'],
                ['be', 'Sudah, kolom dengan flag done mengisi completed_at otomatis.', '2026-07-22 13:40'],
            ],
            'SLA policy, eskalasi & scheduler sla:check' => [
                ['be', 'Scheduler sla:check jalan tiap 5 menit: kirim peringatan di 75% waktu SLA dan eskalasi saat terlewat.', '2026-08-05 10:30'],
                ['qa', 'Sudah diuji dengan prioritas critical (4 jam) dan high (24 jam), notifikasi masuk sesuai.', '2026-08-06 16:10'],
            ],
            'Perhitungan PPh 21 (TER) & konfigurasi pajak' => [
                ['qa', 'Hasil 12 sampel karyawan sudah cocok dengan hitungan manual HR, selisih 0 rupiah.', '2026-09-30 14:00'],
            ],
            'Keputusan go/no-go: HRIS & Payroll di-HOLD dari rilis v1.0' => [
                ['pm', 'Keputusan rapat: rilis v1.0 fokus Project Management. HRIS & Payroll di-HOLD/di-hide dari release, modul tetap berjalan sampai diskusi lanjutan.', '2026-11-12 16:00'],
                ['be', 'Noted. Saya siapkan penyembunyian menu & paket HRIS di sprint go-live tanpa menghapus data.', '2026-11-12 16:20'],
            ],
            'Go-Live v1.0 production (17 Nov 2026)' => [
                ['be', 'Deploy v1.0 selesai pukul 21:40, migrasi & seeder default aman. Backup sebelum deploy tersimpan.', '2026-11-17 21:50'],
                ['qa', 'Smoke test production lolos: registrasi company, project, board, sprint, tiket, dan checkout langganan.', '2026-11-17 22:30'],
                ['pm', 'Terima kasih semua! Pengumuman rilis besok pagi. Minggu depan masuk fase hypercare.', '2026-11-17 22:45'],
            ],
            'Skenario & checklist paralel testing internal' => [
                ['qa', 'Skenario paralel testing sudah final: semua pekerjaan internal Desember wajib dicatat di Flovig berdampingan dengan proses lama.', '2026-12-03 15:00'],
                ['pm', 'Oke, mulai Senin 7 Des seluruh tim jalan paralel. Temuan langsung dibuat tiket ya.', '2026-12-04 09:30'],
            ],
            'Tim internal menjalankan project nyata di Flovig (paralel)' => [
                ['pm', 'Hari pertama paralel testing: 3 project internal sudah dibuat dan sprint berjalan di Flovig.', '2026-12-07 16:30'],
            ],
            'Optimasi load board project dengan >300 task' => [
                ['be', 'Setelah eager loading, waktu muat turun dari ±5 detik ke ±2,3 detik. Lanjut index & lazy-load.', '2026-12-07 11:00'],
            ],
        ];

        $count = 0;
        foreach ($comments as $taskTitle => $entries) {
            $task = $this->tasks[$taskTitle] ?? null;
            if (!$task) {
                continue;
            }
            foreach ($entries as [$by, $body, $at]) {
                $c = TaskComment::updateOrCreate(
                    ['task_id' => $task->id, 'user_id' => $this->team[$by]->id, 'body' => $body],
                    []
                );
                $this->backdate($c, $this->clampToNow(Carbon::parse($at)));
                $count++;
            }
        }

        $this->command->info("  ✓ {$count} komentar task");
    }

    private function seedDependencies(): void
    {
        $deps = [
            ['CRUD project, anggota project & status kustom', 'ERD project, milestone, sprint, task & ticket'],
            ['CRUD project, anggota project & status kustom', 'Permission dinamis (Spatie) & halaman Permission Management'],
            ['Board Kanban drag & drop antar kolom', 'CRUD project, anggota project & status kustom'],
            ['Modul sprint & backlog', 'Board Kanban drag & drop antar kolom'],
            ['Burndown & velocity chart', 'Modul sprint & backlog'],
            ['SLA policy, eskalasi & scheduler sla:check', 'Bug ticket: tipe, kategori error, solusi & merge tiket'],
            ['Perhitungan PPh 21 (TER) & konfigurasi pajak', 'Komponen gaji karyawan & setting payroll'],
            ['Generate & export slip gaji PDF', 'Perhitungan PPh 21 (TER) & konfigurasi pajak'],
            ['Checkout langganan, metode bayar & biaya layanan', 'Paket langganan, kuota & paket Custom'],
            ['UAT bersama perwakilan user & sign-off', 'Regression test seluruh modul Project Management'],
            ['Go-Live v1.0 production (17 Nov 2026)', 'UAT bersama perwakilan user & sign-off'],
            ['Go-Live v1.0 production (17 Nov 2026)', 'Setup production: SSL, backup & monitoring'],
            ['Hide modul HRIS dari rilis v1.0 [HOLD]', 'Keputusan go/no-go: HRIS & Payroll di-HOLD dari rilis v1.0'],
            ['Regression final sebelum penambahan user', 'Fix temuan paralel testing batch 2'],
        ];

        $count = 0;
        foreach ($deps as [$taskTitle, $dependsOn]) {
            $t = $this->tasks[$taskTitle] ?? null;
            $d = $this->tasks[$dependsOn] ?? null;
            if ($t && $d) {
                TaskDependency::firstOrCreate(
                    ['task_id' => $t->id, 'depends_on_task_id' => $d->id],
                    ['type' => 'finish_to_start']
                );
                $count++;
            }
        }

        $this->command->info("  ✓ {$count} dependency task");
    }

    /** Time log otomatis untuk task yang sudah dikerjakan (done / review / in_progress). */
    private function seedTimeLogs(): void
    {
        $now = now();
        $count = 0;

        foreach ($this->tasks as $title => $task) {
            if (!in_array($task->status, ['done', 'review', 'in_progress'], true)) {
                continue;
            }

            $totalMinutes = (int) round(($task->estimated_hours ?? 4) * 60 * ($task->status === 'done' ? 0.9 : 0.45) / 15) * 15;
            $day = $task->start_date->copy();
            $remaining = max(60, $totalMinutes);
            $session = 0;

            while ($remaining > 0 && $session < 4) {
                $day = $this->workday($day, false);
                $hour = $session % 2 === 0 ? 9 : 13;
                $start = $day->copy()->setTime($hour, 0);
                if ($start->gt($now) || ($task->due_date && $day->gt($task->due_date) && $task->status === 'done')) {
                    break;
                }
                $minutes = min($remaining, 240);

                TimeLog::updateOrCreate(
                    ['task_id' => $task->id, 'user_id' => $task->assigned_to, 'started_at' => $start],
                    [
                        'ended_at' => $start->copy()->addMinutes($minutes),
                        'minutes' => $minutes,
                        'notes' => 'Mengerjakan: ' . $title,
                        'is_running' => false,
                    ]
                );

                $remaining -= $minutes;
                $session++;
                $count++;
                $day->addDay();
            }
        }

        $this->command->info("  ✓ {$count} time log (timesheet)");
    }

    private function recalcProgress(): void
    {
        $base = Task::where('project_id', $this->project->id);
        $total = (clone $base)->count();
        $done = (clone $base)->where('status', 'done')->count();
        $progress = $total ? (int) round($done / $total * 100) : 0;

        $this->project->forceFill(['progress' => $progress])->save();

        $this->command->info("  ✓ Progress project: {$progress}% ({$done}/{$total} task selesai)");
    }

    private function printSummary(): void
    {
        $this->command->info('');
        $this->command->info('✅ Selesai: 6 milestone · 16 sprint · ' . count($this->tasks) . ' task · ' . count($this->tickets) . ' tiket');
        $this->command->info('   Milestone HRIS & Payroll ditandai HOLD Release; Sprint 15 (7–18 Des) aktif.');
        $this->command->info('');
    }

    // ─── Helper ──────────────────────────────────────────────────────────

    private function at(string $date, string $time): Carbon
    {
        return Carbon::parse("{$date} {$time}");
    }

    /** Tanggal di masa depan tidak dipakai sebagai created_at; dibatasi ke saat ini. */
    private function clampToNow(Carbon $at): Carbon
    {
        return $at->gt(now()) ? now() : $at;
    }

    /** Geser akhir pekan & 25 Des ke hari kerja: maju (mulai) atau mundur (selesai). */
    private function workday(Carbon $date, bool $backward): Carbon
    {
        $d = $date->copy();
        while ($d->isWeekend() || $d->format('m-d') === '12-25') {
            $backward ? $d->subDay() : $d->addDay();
        }
        return $d;
    }

    /** Set created_at/updated_at tanpa memicu event model. */
    private function backdate(Model $model, Carbon $createdAt, ?Carbon $updatedAt = null): void
    {
        $model->newQueryWithoutScopes()->whereKey($model->getKey())->update([
            'created_at' => $createdAt,
            'updated_at' => $updatedAt ?? $createdAt,
        ]);
    }

    private function columnFor(string $status)
    {
        $col = $this->boardColumns->firstWhere('slug', $status);
        if ($col) {
            return $col;
        }
        if ($status === 'done') {
            return $this->boardColumns->firstWhere('is_done', true) ?? $this->boardColumns->last();
        }
        return $this->boardColumns->first();
    }
}

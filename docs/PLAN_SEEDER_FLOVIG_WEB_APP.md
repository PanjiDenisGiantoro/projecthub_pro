# Plan Seeder — Project "Flovig Web App" (`projects.id = 38`, slug `flovig-web-app`)

> Status: **v3 — seeder sudah ditulis** (`database/seeders/FlovigWebAppProjectSeeder.php`).
>
> **Revisi v3 (menggantikan bagian terkait di bawah):**
> - **HRIS & Payroll dimasukkan kembali** sebagai **Milestone 3 "Modul HRIS & Payroll [HOLD Release]"** (Sprint 7–9, 24 Agu – 2 Okt), release target `HOLD — tidak ikut rilis v1.0`.
> - **Milestone 5 (Release v1.0)** diberi catatan bahwa HRIS **HOLD / HIDE** dari rilis. Ada juga task *Keputusan go/no-go HRIS di-HOLD* (Sprint 12), *Hide modul HRIS dari rilis v1.0 [HOLD]* (Sprint 13), dan *Diskusi lanjutan & keputusan rilis modul HRIS [HOLD]* (Sprint 16), plus label `HRIS & Payroll` dan `HOLD`.
> - Agar HRIS muat, sprint Project Management dipadatkan:
>   MS-1 Discovery (Sprint 1–2) · MS-2 Core Platform & Project Management (Sprint 3–6) · MS-3 HRIS [HOLD] (Sprint 7–9) · MS-4 Client Portal, Billing, AI & Analytics (Sprint 10–11) · MS-5 QA, UAT & Release (Sprint 12–13) · MS-6 Hypercare & Paralel Testing (Sprint 14–16).
> - Hasil: 6 milestone, 16 sprint, **107 task**, 10 tiket, ±250 time log otomatis, progress ±88%.
> - Lampiran link task **tidak dibuat**, supaya tidak ada URL palsu di production.
> - Mobile tetap dikesampingkan.
> Target file: `database/seeders/FlovigWebAppProjectSeeder.php`
> Target environment: **production**
> Jalankan: `php artisan db:seed --class=Database\\Seeders\\FlovigWebAppProjectSeeder --force`

---

## 1. Tujuan & Konteks

Mengisi riwayat delivery project **Flovig Web App**, dengan fokus pada **modul Project Management**, supaya timeline di Flovig sesuai kondisi nyata:

| Periode | Kondisi |
|---|---|
| **1 Jun 2026** | Kick-off project |
| Jun – Okt 2026 | Discovery → Development modul Project Management, Billing, AI Assistant |
| Nov 2026 | Regression QA, UAT, **Go-Live v1.0 (17 Nov 2026)** |
| **Des 2026 (sekarang)** | Sudah dipakai user **+ paralel testing internal** supaya lebih siap saat user bertambah |

**Ruang lingkup:**
- ✅ Milestone, sprint, task + detail task, bug ticket hasil paralel testing (dummy), update data project.
- ⏸️ **HRIS / Payroll:** dibangun di Milestone 3 dan modulnya tetap jalan, tetapi berstatus **HOLD / HIDE dari rilis v1.0** sampai diskusi lanjutan (lihat Revisi v3).
- ❌ **Mobile / Mobile API:** dikesampingkan, tidak ada task atau label mobile.

Perbedaan dengan `ClothindoDemoSeeder`:
- **Project sudah ada** (id 38), jadi seeder **tidak membuat project, company, atau user baru**.
- Memakai **tanggal pasti** (bukan `now()->subDays()`), sehingga hasilnya sama kapan pun dijalankan.

---

## 2. Tim (assignee)

| Key | User ID | Email | Peran | Fokus di seeder |
|---|---|---|---|---|
| `qa` | **32** | dasril@arunikasolusiinovasi.co.id | QA | Test plan, regression, UAT, paralel testing, reporter tiket |
| `pm` | **33** | angga.febriati@arunikasolusiinovasi.co.id | Project Manager | Scope, roadmap, UAT, onboarding, `created_by` task |
| `dev1` | **34** | panji@arunikasolusiinovasi.co.id | Developer | Utama **backend + infra/deploy** |
| `dev2` | **35** | rizki.wahyudie@arunikasolusiinovasi.co.id | Developer | Utama **frontend + UI/UX** |

- Pembagian backend/frontend antara 34 dan 35 hanya untuk sebaran task. Keduanya tetap "Developer" dan sering menjadi co-assignee satu sama lain. *(Kalau pembagiannya mau dibalik, cukup tukar di konstanta.)*
- **Guard:** user dicari dengan `User::whereKey($id)->where('email', $email)`. Kalau ada yang tidak cocok, seeder **berhenti** sebelum menulis apa pun, untuk mencegah salah assign di production.
- Keempatnya dipastikan menjadi anggota project: `ProjectMember::updateOrCreate` dengan PM = `manager`, lainnya `developer`. Member lain yang sudah ada **tidak diubah**.

---

## 3. Guard & Keamanan Production

1. **Project:** `Project::withoutGlobalScopes()->where('id', 38)->where('slug', 'flovig-web-app')->firstOrFail()`. Kalau tidak cocok, seeder berhenti.
2. **Cek awal:** sebelum menulis, cetak jumlah milestone, sprint, task, dan tiket yang sudah ada di project 38, supaya kelihatan kalau project sudah berisi data manual.
3. **Backup dulu:** jalankan `mysqldump` untuk tabel `projects, milestones, sprints, tasks, task_*, bug_tickets, ticket_*, time_logs, labels, project_members` sebelum seeder dijalankan.
4. **`DB::transaction()`:** kalau gagal di tengah, tidak ada data setengah jadi.
5. **Activity log dimatikan** (`activity()->disableLogging()`) selama seeding. `Task`, `Project`, dan `BugTicket` memakai `LogsActivity`, jadi tanpa ini feed aktivitas akan dibanjiri ±130 entri bertanggal hari ini.
6. **Notifikasi:** membuat task atau tiket lewat model **tidak** mengirim notifikasi, karena notifikasi dikirim dari controller. Pengecualiannya ada di poin 7.
7. **⚠️ SLA scheduler:** `sla:check` jalan **setiap 5 menit** di production (`bootstrap/app.php`). Scheduler ini mengirim notifikasi *Peringatan SLA* dan *SLA terlewat* ke tim project dan assignee, termasuk user 32–35. Karena itu:
   - Tiket dummy yang sudah `resolved`/`closed` diberi SLA normal (`sla_due_at` + `resolved_at`). Scheduler mengabaikan tiket berstatus resolved/closed.
   - Tiket dummy yang masih **aktif** (`open`, `assigned`, `in_progress`, `pending_review`) diberi **`sla_policy_id = null` dan `sla_due_at = null`**, sehingga tidak tersentuh scheduler dan tidak ada notifikasi otomatis.
8. **Kode milestone/sprint** (`MS-xx`, `SP-xx`) dibuat otomatis dari `count + 1`. Kalau project 38 sudah punya milestone atau sprint, kode akan melanjutkan urutan yang ada, bukan mulai dari 01. Ini wajar dan tidak menimpa data lama.

---

## 4. Update Data Project

| Field | Nilai |
|---|---|
| `start_date` | `2026-06-01` |
| `end_date` | `2026-12-31` (akhir masa hypercare & paralel testing) |
| `status` | `active` |
| `progress` | dihitung dari task: `done / total` → ±85% |

Field lain (nama, deskripsi, client, budget, dll.) tidak disentuh.

---

## 5. Label (12)

`Planning` (slate) · `UI/UX` (purple) · `Backend` (green) · `Frontend` (blue) · `Project Mgmt` (indigo) · `Ticket & SLA` (orange) · `Kolaborasi` (teal) · `Billing` (amber) · `AI Assistant` (fuchsia) · `QA/Testing` (yellow) · `DevOps` (pink) · `Bug Fix` (red)

---

## 6. Milestone (6)

| # | Milestone | Periode | Status | PIC | Priority | Release target |
|---|---|---|---|---|---|---|
| 1 | Discovery, Arsitektur & UI/UX Design | 1 Jun – 26 Jun | `completed` | 33 | high | v1.0 GA |
| 2 | Core Platform & Project Workspace | 29 Jun – 7 Agu | `completed` | 34 | urgent | v1.0 GA |
| 3 | Agile Delivery: Sprint, Ticket & SLA, Timesheet | 10 Agu – 18 Sep | `completed` | 34 | high | v1.0 GA |
| 4 | Kolaborasi, Client Portal, Billing & AI Assistant | 21 Sep – 30 Okt | `completed` | 35 | high | v1.0 GA |
| 5 | QA, UAT & Production Release | 2 Nov – 20 Nov | `completed` | 32 | urgent | v1.0 GA (Go-Live 17 Nov) |
| 6 | Hypercare & Paralel Testing Internal | 23 Nov – 31 Des | `in_progress` | 32 | high | v1.0.x → v1.1 |

`client_approved_at` diisi untuk milestone 1–5, yaitu satu hari setelah tanggal akhir milestone pukul 10:00.

---

## 7. Sprint (16 sprint, Senin–Jumat)

| # | Sprint | MS | Periode | Status | Lead |
|---|---|---|---|---|---|
| 1 | Kick-off, BRD & Scope MVP | 1 | 1 – 12 Jun | completed | 33 |
| 2 | Arsitektur Multi-Tenant, ERD & Design System | 1 | 15 – 26 Jun | completed | 35 |
| 3 | Auth, Company, Role & Permission | 2 | 29 Jun – 10 Jul | completed | 34 |
| 4 | Project, Milestone & Template | 2 | 13 – 24 Jul | completed | 34 |
| 5 | Board Kanban & Task Detail | 2 | 27 Jul – 7 Agu | completed | 35 |
| 6 | Sprint, Backlog, Burndown & Recurring Task | 3 | 10 – 21 Agu | completed | 34 |
| 7 | Bug Ticket, SLA & Customer Request | 3 | 24 Agu – 4 Sep | completed | 34 |
| 8 | Timesheet, Calendar, Google Meet & Notifikasi | 3 | 7 – 18 Sep | completed | 35 |
| 9 | File Manager, Chat/Forum & Knowledge Base | 4 | 21 Sep – 2 Okt | completed | 35 |
| 10 | Client Portal, Invoice, Budget & Risk | 4 | 5 – 16 Okt | completed | 34 |
| 11 | Billing Langganan, Super Admin, AI Assistant & Analytics | 4 | 19 – 30 Okt | completed | 34 |
| 12 | Regression QA, Security & Performance | 5 | 2 – 13 Nov | completed | 32 |
| 13 | UAT & Go-Live v1.0 | 5 | 16 – 20 Nov | completed | 33 |
| 14 | Hypercare & Paralel Testing #1 | 6 | 23 Nov – 4 Des | completed | 33 |
| 15 | Paralel Testing #2 & Quick Fix | 6 | 7 – 18 Des | **active** | 32 |
| 16 | Hardening & Persiapan v1.1 | 6 | 21 – 31 Des | planned | 33 |

---

## 8. Task (90)

Format: **judul** — assignee (+co-assignee) · story point / estimasi jam · label.
Semua task di sprint 1–14 berstatus `done`.

### Sprint 1 — Kick-off, BRD & Scope MVP
1. Kick-off meeting & project charter — 33 (+32, 34, 35) · 2/4j · Planning
2. Penyusunan BRD & PRD modul Project Management — 33 (+35) · 5/12j · Planning
3. Riset kompetitor & desain paket langganan — 33 · 3/8j · Planning, Billing
4. Matriks role & permission (admin, member, client) — 33 (+34) · 3/6j · Planning
5. Roadmap rilis v1.0 & estimasi sprint — 33 · 2/4j · Planning

### Sprint 2 — Arsitektur, ERD & Design System
6. Arsitektur multi-tenant per company (global scope & isolasi data) — 34 · 8/14j · Backend
7. ERD project, milestone, sprint, task & ticket — 34 (+33) · 8/12j · Backend, Planning
8. Design system & UI kit Flovig (Tailwind, dark mode) — 35 · 8/16j · UI/UX
9. Wireframe & hi-fi dashboard dan project workspace — 35 (+33) · 8/18j · UI/UX
10. Setup repository, server staging & deploy webhook — 34 · 5/8j · DevOps
11. Strategi testing & Definition of Done — 32 (+33) · 2/6j · QA/Testing

### Sprint 3 — Auth, Company, Role & Permission
12. Login, registrasi company & verifikasi email — 34 (+35) · 5/10j · Backend
13. Manajemen user & undangan anggota — 34 · 5/8j · Backend
14. Permission dinamis (Spatie) & halaman Permission Management — 34 (+35) · 8/14j · Backend
15. Struktur organisasi & level struktural — 34 · 3/8j · Backend
16. Layout utama: sidebar, header & global search — 35 · 5/10j · Frontend, UI/UX
17. Test case autentikasi & permission — 32 · 3/8j · QA/Testing

### Sprint 4 — Project, Milestone & Template
18. CRUD project, anggota project & status kustom — 34 (+35) · 5/10j · Project Mgmt
19. Project template & board column template — 34 · 5/8j · Project Mgmt
20. Milestone: kode otomatis, PIC, priority & approval client — 34 (+35) · 5/8j · Project Mgmt
21. Halaman project workspace (overview & tab modul) — 35 · 5/12j · Frontend
22. Label & custom field project — 35 (+34) · 3/6j · Project Mgmt
23. Pengujian modul project & milestone — 32 · 3/8j · QA/Testing

### Sprint 5 — Board Kanban & Task Detail
24. Board Kanban drag & drop antar kolom — 35 (+34) · 8/16j · Frontend, Project Mgmt
25. Task detail: multi-assignee, label & cover image — 34 (+35) · 5/10j · Project Mgmt
26. Checklist, lampiran & komentar task — 35 (+34) · 5/10j · Project Mgmt
27. Task dependency & Gantt timeline — 35 · 5/12j · Frontend
28. Pengujian board & task — 32 · 3/8j · QA/Testing

### Sprint 6 — Sprint, Backlog, Burndown & Recurring Task
29. Modul sprint & backlog — 34 (+35) · 8/14j · Project Mgmt
30. Burndown & velocity chart — 35 · 5/10j · Frontend
31. Recurring task definition & scheduler — 34 · 3/6j · Backend
32. Work activities & shortcut dashboard — 35 (+34) · 3/8j · Project Mgmt
33. Pengujian sprint & recurring task — 32 · 3/6j · QA/Testing

### Sprint 7 — Bug Ticket, SLA & Customer Request
34. Bug ticket: tipe, kategori error, solusi & merge tiket — 34 (+35) · 8/14j · Ticket & SLA
35. Template tiket, checklist, watcher & link tiket — 35 · 5/10j · Ticket & SLA
36. SLA policy, eskalasi & scheduler `sla:check` — 34 · 5/10j · Ticket & SLA, Backend
37. Customer request & alur approval — 34 (+33) · 5/8j · Project Mgmt
38. Pengujian tiket & SLA — 32 · 3/8j · QA/Testing

### Sprint 8 — Timesheet, Calendar, Google Meet & Notifikasi
39. Time log / timesheet & timer berjalan — 34 (+35) · 5/10j · Project Mgmt
40. Kalender project & sinkronisasi Google Calendar — 34 · 5/10j · Backend
41. Google Meet otomatis di milestone, sprint & task — 34 (+35) · 5/8j · Backend
42. Notifikasi in-app & web push — 35 (+34) · 5/8j · Frontend
43. Pengujian timesheet & meeting — 32 · 2/6j · QA/Testing

### Sprint 9 — File Manager, Chat/Forum & Knowledge Base
44. File manager project (folder bersarang) — 35 (+34) · 5/10j · Kolaborasi
45. Chat project, forum & direct message (reaction, read receipt) — 34 (+35) · 8/14j · Kolaborasi
46. Knowledge base artikel & lampiran — 35 · 3/8j · Kolaborasi
47. Integrasi repository GitHub di project — 34 · 3/6j · Backend
48. Pengujian fitur kolaborasi — 32 · 3/6j · QA/Testing

### Sprint 10 — Client Portal, Invoice, Budget & Risk
49. Client portal (token akses client) — 34 (+35) · 5/10j · Project Mgmt
50. Invoice & item invoice — 34 · 5/8j · Backend
51. Budget entry & alert threshold project — 35 (+34) · 3/8j · Project Mgmt
52. Risk register project — 35 · 3/6j · Project Mgmt
53. Pengujian client portal & keuangan project — 32 · 3/6j · QA/Testing

### Sprint 11 — Billing, Super Admin, AI Assistant & Analytics
54. Paket langganan, kuota & paket Custom — 34 (+33) · 8/12j · Billing
55. Checkout langganan, metode bayar & biaya layanan — 34 (+35) · 8/14j · Billing
56. Panel Super Admin (company, paket, promo, PPN) — 35 (+34) · 5/12j · Billing, Frontend
57. AI Assistant panel — 34 (+35) · 8/16j · AI Assistant
58. Analytics & laporan (filter tanggal, per user, export) — 35 · 5/12j · Frontend
59. Pengujian billing & AI Assistant — 32 · 3/8j · QA/Testing

### Sprint 12 — Regression QA, Security & Performance
60. Test plan & regression suite end-to-end — 32 · 5/12j · QA/Testing
61. Regression test seluruh modul Project Management — 32 (+33) · 8/16j · QA/Testing
62. Security review: isolasi tenant, permission & upload file — 34 (+32) · 5/10j · Backend, QA/Testing
63. Load test & optimasi query (N+1, index) — 34 · 5/10j · DevOps
64. Fix bug regression batch 1 — backend — 34 · 8/14j · Bug Fix
65. Fix bug regression batch 1 — frontend/UI — 35 · 5/12j · Bug Fix

### Sprint 13 — UAT & Go-Live v1.0
66. UAT bersama perwakilan user & sign-off — 33 (+32) · 3/8j · QA/Testing
67. Setup production: SSL, backup & monitoring — 34 · 5/10j · DevOps
68. Seeder default production (permission, paket, board template) — 34 · 2/4j · DevOps
69. **Go-Live v1.0 production (17 Nov 2026)** — 34 (+32, 33, 35) · 3/6j · DevOps
70. Update landing page & panduan pengguna — 35 (+33) · 3/6j · Frontend
71. Smoke test production pasca go-live — 32 · 2/4j · QA/Testing

### Sprint 14 — Hypercare & Paralel Testing #1
72. Onboarding company/user awal & sesi training — 33 · 3/8j · Project Mgmt
73. Monitoring error log & uptime pasca rilis — 34 · 3/8j · DevOps
74. Hotfix feedback awal user (UI & alur pendaftaran) — 35 (+34) · 5/10j · Bug Fix
75. Project tidak bisa dihapus, hanya diarsipkan — 34 · 2/4j · Project Mgmt
76. Akun demo project untuk calon pelanggan — 35 · 2/4j · Project Mgmt
77. Skenario & checklist paralel testing internal — 32 (+33) · 3/6j · QA/Testing

### Sprint 15 — Paralel Testing #2 & Quick Fix (**aktif**, 7–18 Des)
| # | Task | Assignee | Status | Tiket terkait |
|---|---|---|---|---|
| 78 | Tim internal menjalankan project nyata di Flovig (paralel) | 33 (+32) | `in_progress` | — |
| 79 | Filter & kolom "Dibuat Oleh" + multi-assignee di work activities | 34 | `review` | — |
| 80 | Perbaikan burndown untuk task yang dipindah sprint | 34 | `in_progress` | T2 |
| 81 | Optimasi load board project dengan >300 task | 34 (+35) | `in_progress` | T9 |
| 82 | Uji kuota paket pada skenario upgrade/downgrade | 32 | `in_progress` | T6 |
| 83 | Perbaikan UI: badge SLA & kontras dark mode | 35 | `todo` | T5, T10 |
| 84 | Rekap harian temuan paralel testing | 32 | `in_progress` | — |

### Sprint 16 — Hardening & Persiapan v1.1 (planned)
85. Fix temuan paralel testing batch 2 — 34 (+35) · `todo`
86. Regression final sebelum penambahan user — 32 · `todo`
87. Runbook support & SOP eskalasi tiket user — 33 · `todo`
88. Review kapasitas & performa server — 34 · `todo`
89. Scoping v1.1 & keputusan modul HRIS di roadmap — 33 (+35) · `todo`

### Task tanpa sprint (milestone 4 saja)
90. Dokumentasi teknis & panduan Flovig — 33 (+35) · `done`

**Aturan field task:**
- `start_date`/`due_date` berada di dalam rentang sprint.
- `completed_at` = `due_date` pukul 16:00 WIB. `created_at` = tanggal mulai sprint, agar riwayat terlihat wajar.
- `board_column_id` mengikuti slug status. `created_by` = 33 (PM). `sort_order` berurutan.
- `task_members` = assignee + co-assignee. `task_labels` sesuai label.
- Task 80–83 diisi `ticket_id` ke tiket terkait (task 83 ke T5).

---

## 9. Detail Task

| Detail | Jumlah | Contoh |
|---|---|---|
| **Checklist** (`task_checklists` + items) | ±12 task | Go-Live: backup DB ✔, DNS & SSL ✔, smoke test ✔, rollback plan ✔. Security review: tenant scope ✔, policy ✔, validasi upload ✔. Task 78: sebagian item belum selesai |
| **Komentar** (`task_comments`) | ±20 | Diskusi antar 32–35 di task kunci (permission, board, SLA, Go-Live, paralel testing) |
| **Time log** (`time_logs`) | ±45 | Tersebar Jun–Des, jam 08:00–17:00 WIB, 1–6 jam per entri, tidak ada timer yang berjalan (`is_running = false`) |
| **Dependency** (finish_to_start) | ±12 | ERD → CRUD project. Permission → project. Board → sprint. Regression → UAT → Go-Live |
| **Lampiran link** (`task_attachments`) | ±5 | Figma design system, dokumen BRD, test plan, dashboard monitoring |

---

## 10. Bug Ticket Paralel Testing (10, dummy)

- Reporter: **32 (QA)**, kecuali T4 dan T8 yang dilaporkan **33 (PM)** dari feedback user.
- Milestone: **6**. Watcher: 32 & 33. Dibuat 24 Nov – 7 Des.

| # | Judul | Tipe / Kategori | Priority | Status | Assignee |
|---|---|---|---|---|---|
| T1 | [Board] Urutan kartu kembali ke posisi awal setelah drag antar kolom saat koneksi lambat | bug / frontend | high | `resolved` | 35 |
| T2 | [Sprint] Burndown tidak menghitung task yang dipindah ke sprint lain di tengah sprint | bug / backend | medium | `in_progress` | 34 |
| T3 | [Timesheet] Timer berjalan tidak berhenti otomatis saat task ditandai Done | bug / backend | high | `pending_review` | 34 |
| T4 | [Notifikasi] Email undangan anggota project masuk folder spam | issue / configuration | high | `resolved` | 34 |
| T5 | [Ticket] Badge SLA menampilkan "Terlewat" padahal tiket sedang dijeda | bug / frontend | medium | `open` | 35 |
| T6 | [Billing] Kuota storage tidak berkurang setelah file project dihapus | bug / backend | high | `assigned` | 34 |
| T7 | [Gantt] Task tanpa tanggal mulai tidak tampil di timeline | enhancement / frontend | low | `open` | 35 |
| T8 | [Permission] Member tanpa izin export masih melihat tombol Export di laporan | security / backend | critical | `closed` | 34 |
| T9 | [Performance] Board project dengan >300 task butuh >4 detik untuk dimuat | performance / database | high | `in_progress` | 34 (+35) |
| T10 | [UI] Kontras teks label di modal task detail rendah pada dark mode | enhancement / frontend | low | `open` | 35 |

Ringkasan: 3 open, 1 assigned, 2 in_progress, 1 pending_review, 2 resolved, 1 closed.

**Detail per tiket:**
- **Deskripsi** berisi langkah reproduksi, hasil yang diharapkan, dan hasil aktual. Field `solution` hanya diisi untuk tiket resolved/closed.
- **Komentar:** 1–3 per tiket, berupa diskusi antara QA dan developer.
- **Checklist:** 2–3 item per tiket.
- **History:** status `open` → status sekarang.
- **Link:** T5 `relates_to` T10 (sama-sama perbaikan UI).
- **SLA:** mengikuti aturan di §3 poin 7. Hanya T1, T4, dan T8 (resolved/closed) yang diberi SLA. Tiket aktif tidak diberi SLA.

---

## 11. Idempotensi

| Tabel | Kunci `updateOrCreate` / `firstOrCreate` |
|---|---|
| milestones | `project_id + title` |
| sprints | `project_id + name` |
| tasks | `project_id + title` |
| task_checklists / items | `task_id + title` / `checklist_id + title` |
| task_comments | `task_id + user_id + body` |
| time_logs | `task_id + user_id + started_at` |
| task_dependencies | `task_id + depends_on_task_id` |
| labels | `project_id + name` |
| bug_tickets | `project_id + title` |
| ticket_comments / ticket_checklists | `ticket_id + user_id + body` / `ticket_id + body` |

Seeder aman dijalankan ulang. Data di project 38 yang dibuat manual **tidak dihapus atau diubah**.

---

## 12. Struktur Kode

```
FlovigWebAppProjectSeeder
├── run()                 // guard project & user, cek awal, disable activity log, DB::transaction
├── resolveTeam()         // 32/33/34/35 + validasi email
├── ensureMembers()
├── updateProject()       // start/end date, status
├── seedLabels()
├── seedMilestones()      // 6
├── seedSprints()         // 16
├── seedTickets()         // 10 (dibuat sebelum task agar ticket_id bisa ditautkan)
├── seedTasks()           // 90 + members + labels
├── seedTaskDetails()     // checklist, komentar, lampiran, dependency
├── seedTimeLogs()        // ±45
├── recalcProgress()      // projects.progress
└── printSummary()
```

---

## 13. Checklist Eksekusi di Production

1. Review & approve plan ini.
2. Tulis seeder, lalu uji lokal dengan dummy project ber-slug `flovig-web-app` dan user 32–35.
3. Backup tabel terkait di production (§3 poin 3).
4. Deploy, lalu jalankan `php artisan db:seed --class=Database\\Seeders\\FlovigWebAppProjectSeeder --force`.
5. Cek di UI: timeline milestone, board sprint 15, daftar tiket, dan progress project.

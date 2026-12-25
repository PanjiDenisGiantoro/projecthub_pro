{{-- ── Helpers ──────────────────────────────────────────────────────────── --}}
@php
    $active = 'ph-nav-link ph-active';
    $inactive = 'ph-nav-link';
    $isSuperAdmin = auth()->user()->is_super_admin;
    $userPkgs = auth()->user()->accessiblePackages();
    if (auth()->user()->hasRole('client')) {
        $userPkgs = array_values(array_diff($userPkgs, ['hris']));
    }
    $activePkg = session('active_package', $userPkgs[0] ?? 'task_management');
    $activePkg = is_string($activePkg) ? $activePkg : 'task_management'; // guard: jangan sampai object masuk session
    if (!empty($userPkgs) && !in_array($activePkg, $userPkgs)) {
        $activePkg = $userPkgs[0]; // session bisa nyimpen paket yang sudah tidak diizinkan (mis. hris utk customer)
    } elseif (empty($userPkgs)) {
        $activePkg = 'task_management';
    }
    $showTm = empty($userPkgs) || $activePkg === 'task_management';
    $showHris = $activePkg === 'hris';
@endphp

{{-- ══ TASK MANAGEMENT NAV ══════════════════════════════════════════════════ --}}
@if($showTm)

    {{-- ── MAIN (Daily work — always open by default) ─────────────────────── --}}
    <div data-tour="sidebar-main">
    <x-nav-section title="Main" class="pt-1 pb-1" :default-open="true"
        :active="request()->routeIs('dashboard', 'projects.*', 'tasks.all', 'sprints.all', 'recurring.all', 'tickets.*', 'requests.*')">

        {{-- Home (Dashboard) --}}
        @can('access dashboard')
            <a href="{{ route('dashboard') }}" title="Home" data-title="Home"
                class="{{ request()->routeIs('dashboard') ? $active : $inactive }}">
                <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                </svg>
                Home
            </a>
        @endcan

        {{-- Projects --}}
        @can('access projects')
            <a href="{{ route('projects.index') }}" title="Projects" data-title="Projects"
                class="{{ request()->routeIs('projects.*') ? $active : $inactive }}">
                <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                </svg>
                Projects
            </a>
        @endcan

        {{-- Work Activities (Tasks / Sprints / Tickets hub) --}}
        @canany(['access tickets', 'access sprints'])
            <a href="{{ route('tasks.all') }}" title="Work Activities" data-title="Work Activities"
                class="{{ request()->routeIs('tasks.all') || request()->routeIs('sprints.all') || request()->routeIs('recurring.all') || request()->routeIs('tickets.*') ? $active : $inactive }}">
                <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                </svg>
                Work Activities
            </a>
        @endcanany

        {{-- Client Requests --}}
        @can('access requests')
            <a href="{{ route('requests.index') }}" title="Client Requests" data-title="Client Requests"
                class="{{ request()->routeIs('requests.*') ? $active : $inactive }}">
                <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                </svg>
                Client Requests
            </a>
        @endcan
    </x-nav-section>
    </div>

    {{-- ── TEAM & REPORTS (Collapsed unless active) ───────────────────────── --}}
    @canany(['access users', 'access clients', 'access workload', 'access analytics', 'access reports'])
        @php
            $teamReportsActive = request()->routeIs('users.*', 'clients.*', 'workload', 'analytics.*', 'reports.*');
        @endphp
        <x-nav-section title="Team & Reports" :default-open="$teamReportsActive" :active="$teamReportsActive">

            {{-- Team Members --}}
            @can('access users')
                <a href="{{ route('users.index') }}" title="Team Members" data-title="Team Members"
                    class="{{ request()->routeIs('users.*') ? $active : $inactive }}">
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                    Team Members
                </a>
            @endcan

            {{-- Clients --}}
            @can('access clients')
                <a href="{{ route('clients.index') }}" title="Clients" data-title="Clients"
                    class="{{ request()->routeIs('clients.*') ? $active : $inactive }}">
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    Clients
                </a>
            @endcan

            {{-- Team Workload --}}
            @can('access workload')
                <a href="{{ route('workload') }}" title="Team Workload" data-title="Team Workload"
                    class="{{ request()->routeIs('workload') ? $active : $inactive }}">
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    Team Workload
                </a>
            @endcan

            {{-- Analytics --}}
            @can('access analytics')
                <a href="{{ route('analytics.index') }}" title="Analytics" data-title="Analytics"
                    class="{{ request()->routeIs('analytics.*') ? $active : $inactive }}">
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                    Analytics
                </a>
            @endcan

            {{-- Reports --}}
            @can('access reports')
                <a href="{{ route('reports.index') }}" title="Reports" data-title="Reports"
                    class="{{ request()->routeIs('reports.*') ? $active : $inactive }}">
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 17v-2m3 2v-4m3 4v-6M6 21h12a2 2 0 002-2V7l-5-5H6a2 2 0 00-2 2v15a2 2 0 002 2z" />
                    </svg>
                    Reports
                </a>
            @endcan
        </x-nav-section>
    @endcanany

    {{-- ── SETTINGS (Access, Billing & Logs — collapsed unless active) ────── --}}
    @canany(['manage permissions', 'access billing', 'access invoices'])
        @php
            $settingsActive = request()->routeIs('roles.*', 'permissions.*', 'finance.*', 'invoices.*', 'billing.history', 'activity-log.*');
        @endphp
        <x-nav-section title="Settings" :default-open="$settingsActive" :active="$settingsActive">

            @can('manage permissions')
                <a href="{{ route('roles.index') }}" title="Roles" data-title="Roles"
                    class="{{ request()->routeIs('roles.*') ? $active : $inactive }}">
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                    Roles
                </a>

                <a href="{{ route('permissions.index') }}" title="Permissions" data-title="Permissions"
                    class="{{ request()->routeIs('permissions.*') ? $active : $inactive }}">
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                    </svg>
                    Permissions
                </a>
            @endcan

            @if(\App\Http\Controllers\Web\ProjectFinanceWebController::allows(auth()->user()))
                <a href="{{ route('finance.index') }}" title="Project Finance" data-title="Project Finance"
                    class="{{ request()->routeIs('finance.*') ? $active : $inactive }}">
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                    </svg>
                    Project Finance
                </a>
            @endif

            @can('access invoices')
                <a href="{{ route('invoices.index') }}" title="Invoices" data-title="Invoices"
                    class="{{ request()->routeIs('invoices.*') ? $active : $inactive }}">
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
                    </svg>
                    Invoices
                </a>
            @endcan

            @can('access billing')
                <a href="{{ route('billing.history') }}" title="Billing & Plan" data-title="Billing & Plan"
                    class="{{ request()->routeIs('billing.history') ? $active : $inactive }}">
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                    </svg>
                    Billing &amp; Plan
                </a>
            @endcan

            @can('manage permissions')
                <a href="{{ route('activity-log.index') }}" title="Activity Logs" data-title="Activity Logs"
                    class="{{ request()->routeIs('activity-log.*') ? $active : $inactive }}">
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    Activity Logs
                </a>
            @endcan
        </x-nav-section>
    @endcanany

@endif {{-- /showTm --}}

{{-- ══ HRIS NAV ════════════════════════════════════════════════════════════ --}}
@if($showHris)

    {{-- ── MAIN (Daily HRIS) ──────────────────────────────────────────────── --}}
    <div data-tour="sidebar-main" data-tour-desc="Access your daily HRIS essentials here — Home, Employees, Attendance, Schedule, and Reports. Settings are neatly grouped below.">
    <x-nav-section title="Main" class="pt-1 pb-1" :default-open="true"
        :active="request()->routeIs('dashboard', 'reports.*', 'users.*', 'hris.absensi.index', 'hris.absensi.rekap', 'hris.absensi.calendar', 'hris.absensi.schedule', 'hris.absensi.holidays')">

        @can('access dashboard')
            <a href="{{ route('dashboard') }}" title="Home" data-title="Home"
                class="{{ request()->routeIs('dashboard') ? $active : $inactive }}">
                <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                </svg>
                Home
            </a>
        @endcan

        @can('access users')
            <a href="{{ route('users.index') }}" title="Employees" data-title="Employees"
                class="{{ request()->routeIs('users.*') ? $active : $inactive }}">
                <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
                Employees
            </a>
        @endcan

        <a href="{{ route('hris.absensi.index') }}" title="Attendance" data-title="Attendance"
            class="{{ request()->routeIs('hris.absensi.*') && !request()->routeIs('hris.absensi.schedule', 'hris.absensi.holidays', 'hris.absensi.calendar', 'hris.absensi.setting', 'hris.absensi.integration.*', 'hris.absensi.face-enrollment') ? $active : $inactive }}">
            <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
            </svg>
            Attendance
        </a>

        <a href="{{ route('hris.absensi.calendar') }}" title="My Calendar" data-title="My Calendar"
            class="{{ request()->routeIs('hris.absensi.calendar') ? $active : $inactive }}">
            <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2zM8 15h.01M12 15h.01M16 15h.01M8 18h.01M12 18h.01" />
            </svg>
            My Calendar
        </a>

        @can('update absensi')
            <a href="{{ route('hris.absensi.schedule') }}" title="Shift Schedule" data-title="Shift Schedule"
                class="{{ request()->routeIs('hris.absensi.schedule') ? $active : $inactive }}">
                <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2zM9 16h.01M12 16h.01M15 16h.01M9 13h.01M12 13h.01M15 13h.01" />
                </svg>
                Shift Schedule
            </a>

            <a href="{{ route('hris.absensi.holidays') }}" title="Holidays" data-title="Holidays"
                class="{{ request()->routeIs('hris.absensi.holidays') ? $active : $inactive }}">
                <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.5 14.5l5-5m0 5l-5-5" />
                </svg>
                Holidays
            </a>
        @endcan

        @can('access reports')
            <a href="{{ route('reports.index') }}" title="Reports" data-title="Reports"
                class="{{ request()->routeIs('reports.*') ? $active : $inactive }}">
                <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 17v-2m3 2v-4m3 4v-6M6 21h12a2 2 0 002-2V7l-5-5H6a2 2 0 00-2 2v15a2 2 0 002 2z" />
                </svg>
                Reports
            </a>
        @endcan
    </x-nav-section>
    </div>

    {{-- ── REQUESTS (Leave, Overtime, Reimbursement) ──────────────────────── --}}
    @php
        $hrisRequestsActive = request()->routeIs('hris.leave.*', 'hris.overtime.*', 'hris.reimburse.*');
    @endphp
    <x-nav-section title="Requests" :default-open="$hrisRequestsActive" :active="$hrisRequestsActive">

        <a href="{{ route('hris.leave.index') }}" title="Leave & Time Off" data-title="Leave & Time Off"
            class="{{ request()->routeIs('hris.leave.*') ? $active : $inactive }}">
            <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
            Leave &amp; Time Off
        </a>

        <a href="{{ route('hris.overtime.index') }}" title="Overtime" data-title="Overtime"
            class="{{ request()->routeIs('hris.overtime.*') ? $active : $inactive }}">
            <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            Overtime
        </a>

        <a href="{{ route('hris.reimburse.index') }}" title="Reimbursement" data-title="Reimbursement"
            class="{{ request()->routeIs('hris.reimburse.*') ? $active : $inactive }}">
            <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
            </svg>
            Reimbursement
        </a>
    </x-nav-section>

    {{-- ── PAYROLL ────────────────────────────────────────────────────────── --}}
    @canany(['view payroll', 'create payroll', 'update payroll', 'delete payroll'])
        @php
            $payrollActive = request()->routeIs('hris.payroll.index', 'hris.payroll.show', 'hris.payroll.setting', 'hris.bonus.*', 'hris.kasbon.*');
        @endphp
        <x-nav-section title="Payroll" :default-open="$payrollActive" :active="$payrollActive">

            @can('view payroll')
                <a href="{{ route('hris.payroll.index') }}" title="Payroll" data-title="Payroll"
                    class="{{ request()->routeIs('hris.payroll.index') || request()->routeIs('hris.payroll.show') ? $active : $inactive }}">
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
                    </svg>
                    Payroll
                </a>

                <a href="{{ route('hris.bonus.index') }}" title="Bonuses & Allowances" data-title="Bonuses & Allowances"
                    class="{{ request()->routeIs('hris.bonus.*') ? $active : $inactive }}">
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V6m0 2v8m0 0v2m0-2c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Bonuses &amp; Allowances
                </a>

                <a href="{{ route('hris.kasbon.index') }}" title="Cash Advance" data-title="Cash Advance"
                    class="{{ request()->routeIs('hris.kasbon.*') ? $active : $inactive }}">
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M17 9V7a4 4 0 00-8 0v2M5 9h14l-1 11H6L5 9z" />
                    </svg>
                    Cash Advance
                </a>
            @endcan

            @can('update payroll')
                <a href="{{ route('hris.payroll.setting') }}" title="Payroll Settings" data-title="Payroll Settings"
                    class="{{ request()->routeIs('hris.payroll.setting') ? $active : $inactive }}">
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    Payroll Settings
                </a>
            @endcan
        </x-nav-section>
    @endcanany

    {{-- ── SETTINGS (HRIS Config, Organization, Access & Logs) ────────────── --}}
    @canany(['update absensi', 'manage face enrollment', 'view hris master', 'create hris master', 'update hris master', 'delete hris master', 'access master data', 'create master data', 'update master data', 'delete master data', 'manage permissions'])
        @php
            $hrisSettingsActive = request()->routeIs(
                'hris.absensi.setting', 'hris.absensi.integration.*', 'hris.absensi.face-enrollment',
                'hris.master.*', 'master.index', 'companies.*', 'organization-units.*',
                'structural-levels.*', 'roles.*', 'permissions.*', 'activity-log.*'
            );
        @endphp
        <x-nav-section title="Settings" :default-open="$hrisSettingsActive" :active="$hrisSettingsActive">

            @can('update absensi')
                <a href="{{ route('hris.absensi.setting') }}" title="Attendance Settings" data-title="Attendance Settings"
                    class="{{ request()->routeIs('hris.absensi.setting') ? $active : $inactive }}">
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Attendance Settings
                </a>

                <a href="{{ route('hris.absensi.integration.index') }}" title="Attendance API" data-title="Attendance API"
                    class="{{ request()->routeIs('hris.absensi.integration.*') ? $active : $inactive }}">
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    Attendance API
                </a>
            @endcan

            @can('manage face enrollment')
                <a href="{{ route('hris.absensi.face-enrollment') }}" title="Face Enrollment" data-title="Face Enrollment"
                    class="{{ request()->routeIs('hris.absensi.face-enrollment') ? $active : $inactive }}">
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Face Enrollment
                </a>
            @endcan

            @can('view hris master')
                <a href="{{ route('hris.master.index') }}" title="HRIS Setup" data-title="HRIS Setup"
                    class="{{ request()->routeIs('hris.master.*') ? $active : $inactive }}">
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    HRIS Setup
                </a>
            @endcan

            @can('access master data')
                <a href="{{ route('master.index') }}" title="Org Structure" data-title="Org Structure"
                    class="{{ request()->routeIs('master.index') ? $active : $inactive }}">
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Org Structure
                </a>
                <a href="{{ route('companies.index') }}" title="Companies" data-title="Companies"
                    class="{{ request()->routeIs('companies.*') ? $active : $inactive }}">
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                    Companies
                </a>
                <a href="{{ route('organization-units.index') }}" title="Departments & Units" data-title="Departments & Units"
                    class="{{ request()->routeIs('organization-units.*') ? $active : $inactive }}">
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                    </svg>
                    Departments &amp; Units
                </a>
                <a href="{{ route('structural-levels.index') }}" title="Job Levels" data-title="Job Levels"
                    class="{{ request()->routeIs('structural-levels.*') ? $active : $inactive }}">
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M3 4h13M3 8h9m-9 4h9m5-4v12m0 0l-4-4m4 4l4-4" />
                    </svg>
                    Job Levels
                </a>
            @endcan

            @can('manage permissions')
                <a href="{{ route('roles.index') }}" title="Roles" data-title="Roles"
                    class="{{ request()->routeIs('roles.*') ? $active : $inactive }}">
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                    Roles
                </a>
                <a href="{{ route('permissions.index') }}" title="Permissions" data-title="Permissions"
                    class="{{ request()->routeIs('permissions.*') ? $active : $inactive }}">
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                    </svg>
                    Permissions
                </a>
                <a href="{{ route('activity-log.index') }}" title="Activity Logs" data-title="Activity Logs"
                    class="{{ request()->routeIs('activity-log.*') ? $active : $inactive }}">
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    Activity Logs
                </a>
            @endcan
        </x-nav-section>
    @endcanany

@endif {{-- /showHris --}}

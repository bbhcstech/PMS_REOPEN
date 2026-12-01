@extends('admin.layout.app')

@section('title', 'Employee Under me')

@section('content')
<style>
    .under-me-shell {
        font-family: 'Plus Jakarta Sans', 'Inter', system-ui, -apple-system, sans-serif;
        padding-bottom: 2rem;
    }
    .under-me-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 1rem;
        margin-bottom: 1.5rem;
    }
    .under-me-header h3 {
        font-weight: 800;
        color: #1f2937;
        margin: 0 0 0.25rem;
        font-size: 1.65rem;
    }
    .under-me-header p {
        color: #6b7280;
        margin: 0;
        font-size: 0.925rem;
    }
    .under-me-card {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
    }
    .under-me-metric {
        padding: 1.15rem 1.25rem;
        display: flex;
        align-items: center;
        gap: 1rem;
        margin-bottom: 1.25rem;
    }
    .under-me-metric .icon-box {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.35rem;
        flex-shrink: 0;
    }
    .btn-purple-primary {
        background: linear-gradient(135deg, #7C3AED 0%, #6D28D9 100%) !important;
        color: #ffffff !important;
        border: none !important;
        font-weight: 700;
        box-shadow: 0 4px 14px rgba(124, 58, 237, 0.25);
    }
    .btn-purple-primary:hover {
        background: linear-gradient(135deg, #6D28D9 0%, #5B21B6 100%) !important;
        color: #ffffff !important;
    }
    .under-me-view-tabs {
        display: inline-flex;
        padding: 4px;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        gap: 4px;
    }
    .under-me-view-btn {
        border: none;
        background: transparent;
        color: #475569;
        font-size: 0.85rem;
        font-weight: 700;
        padding: 0.45rem 0.9rem;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    .under-me-view-btn.is-active {
        background: #2563eb;
        color: #ffffff;
        box-shadow: 0 2px 8px rgba(37, 99, 235, 0.25);
    }

    /* Designation-levelwise Tree Canvas */
    .under-me-tree-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.75rem;
        padding: 0.95rem 1.25rem;
        border-bottom: 1px solid #e5e7eb;
    }
    .under-me-level-chips {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.45rem;
    }
    .under-me-level-chip {
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        border-radius: 999px;
        padding: 0.3rem 0.75rem;
        font-size: 0.75rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .under-me-level-chip.is-active {
        background: #eff6ff;
        border-color: #2563eb;
        color: #1d4ed8;
    }
    .under-me-tree-viewport {
        position: relative;
        overflow: auto;
        min-height: 460px;
        max-height: 700px;
        padding: 2rem;
        background: radial-gradient(circle at 1px 1px, #e2e8f0 1px, transparent 0);
        background-size: 22px 22px;
    }
    .under-me-tree-stage {
        display: block;
        width: max-content;
        min-width: 100%;
        transform-origin: top left;
        transition: transform 0.15s ease;
    }
    .um-tree {
        margin: 0 auto;
    }
    .um-tree,
    .um-tree ul {
        padding-top: 22px;
        position: relative;
        display: flex;
        justify-content: center;
        margin: 0;
        padding-left: 0;
        list-style: none;
    }
    .um-tree > ul {
        padding-top: 0;
    }
    .um-tree li {
        text-align: center;
        list-style-type: none;
        position: relative;
        padding: 22px 10px 0 10px;
    }
    .um-tree > ul > li {
        padding-top: 0;
    }
    .um-tree li::before,
    .um-tree li::after {
        content: '';
        position: absolute;
        top: 0;
        right: 50%;
        border-top: 2px solid #cbd5e1;
        width: 50%;
        height: 22px;
    }
    .um-tree li::after {
        right: auto;
        left: 50%;
        border-left: 2px solid #cbd5e1;
    }
    .um-tree li:only-child::after,
    .um-tree li:only-child::before {
        display: none;
    }
    .um-tree li:only-child {
        padding-top: 0;
    }
    .um-tree li:first-child::before,
    .um-tree li:last-child::after {
        border: 0 none;
    }
    .um-tree li:last-child::before {
        border-right: 2px solid #cbd5e1;
        border-radius: 0 6px 0 0;
    }
    .um-tree li:first-child::after {
        border-radius: 6px 0 0 0;
    }
    .um-tree ul ul::before {
        content: '';
        position: absolute;
        top: 0;
        left: 50%;
        border-left: 2px solid #cbd5e1;
        width: 0;
        height: 22px;
    }
    .um-node-card {
        display: inline-flex;
        flex-direction: column;
        text-align: left;
        width: 245px;
        background: #ffffff;
        border: 1px solid #dbe2ec;
        border-radius: 14px;
        padding: 0.85rem 0.95rem;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.06);
        cursor: pointer;
        position: relative;
        transition: all 0.18s ease;
    }
    .um-node-card:hover {
        border-color: #2563eb;
        box-shadow: 0 10px 22px rgba(37, 99, 235, 0.14);
        transform: translateY(-2px);
    }
    .um-node-card.is-root {
        border: 2px solid #2563eb;
        background: linear-gradient(180deg, #eff6ff 0%, #ffffff 100%);
        cursor: default;
    }
    .um-node-card.is-root:hover {
        transform: none;
    }
    .um-node-card.is-dimmed {
        opacity: 0.35;
    }
    .um-node-card.is-highlighted {
        border-color: #7c3aed;
        box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.18);
    }
    .um-node-head {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        margin-bottom: 0.55rem;
    }
    .um-avatar {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: #e0e7ff;
        color: #1d4ed8;
        font-weight: 800;
        font-size: 0.85rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        flex-shrink: 0;
    }
    .um-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .um-node-name {
        font-weight: 700;
        color: #0f172a;
        font-size: 0.88rem;
        line-height: 1.25;
        word-break: break-word;
    }
    .um-node-desig {
        font-size: 0.74rem;
        color: #64748b;
        margin-top: 2px;
    }
    .um-node-badges {
        display: flex;
        flex-wrap: wrap;
        gap: 0.35rem;
        margin-bottom: 0.55rem;
    }
    .um-badge-level {
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
        border-radius: 6px;
        padding: 0.12rem 0.45rem;
        font-size: 0.68rem;
        font-weight: 700;
    }
    .um-badge-dept {
        background: #f8fafc;
        color: #475569;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        padding: 0.12rem 0.45rem;
        font-size: 0.68rem;
        font-weight: 600;
    }
    .um-node-projects {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.35rem;
        padding-top: 0.5rem;
        border-top: 1px dashed #e2e8f0;
        font-size: 0.71rem;
        color: #475569;
    }
    .um-toggle-children {
        position: absolute;
        bottom: -11px;
        left: 50%;
        transform: translateX(-50%);
        width: 22px;
        height: 22px;
        border-radius: 999px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        font-size: 0.68rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        z-index: 2;
        box-shadow: 0 2px 5px rgba(15, 23, 42, 0.1);
    }
    .um-toggle-children:hover {
        background: #2563eb;
        border-color: #2563eb;
        color: #ffffff;
    }
    .um-project-link {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.7rem 0.9rem;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        text-decoration: none;
        color: inherit;
        transition: all 0.15s ease;
    }
    .um-project-link:hover {
        border-color: #2563eb;
        background: #f8fbff;
    }

    /* Dark Mode compatibility */
    :is(html[data-pms-theme="dark"], html[data-bs-theme="dark"], html[data-theme="dark"]) .under-me-header h3 {
        color: #f8fafc;
    }
    :is(html[data-pms-theme="dark"], html[data-bs-theme="dark"], html[data-theme="dark"]) .under-me-card,
    :is(html[data-pms-theme="dark"], html[data-bs-theme="dark"], html[data-theme="dark"]) .um-node-card {
        background: #111827;
        border-color: rgba(148, 163, 184, 0.2);
        color: #e2e8f0;
    }
    :is(html[data-pms-theme="dark"], html[data-bs-theme="dark"], html[data-theme="dark"]) .um-node-card.is-root {
        background: linear-gradient(180deg, #172554 0%, #111827 100%);
    }
    :is(html[data-pms-theme="dark"], html[data-bs-theme="dark"], html[data-theme="dark"]) .um-node-name {
        color: #f8fafc;
    }
    :is(html[data-pms-theme="dark"], html[data-bs-theme="dark"], html[data-theme="dark"]) .under-me-tree-viewport {
        background: radial-gradient(circle at 1px 1px, rgba(148, 163, 184, 0.2) 1px, transparent 0);
        background-size: 22px 22px;
    }
    :is(html[data-pms-theme="dark"], html[data-bs-theme="dark"], html[data-theme="dark"]) .under-me-view-tabs {
        background: #1e293b;
        border-color: rgba(148, 163, 184, 0.2);
    }
    :is(html[data-pms-theme="dark"], html[data-bs-theme="dark"], html[data-theme="dark"]) .under-me-view-btn {
        color: #cbd5e1;
    }
    :is(html[data-pms-theme="dark"], html[data-bs-theme="dark"], html[data-theme="dark"]) .under-me-level-chip,
    :is(html[data-pms-theme="dark"], html[data-bs-theme="dark"], html[data-theme="dark"]) .um-toggle-children {
        background: #1e293b;
        border-color: rgba(148, 163, 184, 0.25);
        color: #e2e8f0;
    }
    :is(html[data-pms-theme="dark"], html[data-bs-theme="dark"], html[data-theme="dark"]) .um-project-link {
        border-color: rgba(148, 163, 184, 0.2);
    }
    :is(html[data-pms-theme="dark"], html[data-bs-theme="dark"], html[data-theme="dark"]) .um-project-link:hover {
        background: #1e293b;
        border-color: #60a5fa;
    }
</style>

@php
    $ratedCount = $employees->filter(function ($employee) use ($appraisals) {
        $rec = $appraisals->firstWhere('employee_id', $employee->id);
        return $rec && $rec->teamwork_score >= 1 && $rec->communication_score >= 1 && $rec->punctuality_score >= 1;
    })->count();
    $pendingCount = max(0, $employees->count() - $ratedCount);
    $activeView = request('view') === 'list' ? 'list' : 'tree';
    $totalNodesCount = max(0, count($treePayload['nodes'] ?? []) - 1);
@endphp

<div class="container-xxl flex-grow-1 container-p-y under-me-shell" data-live-records-off>
    <div class="under-me-header">
        <div>
            <h3>Employee Under me</h3>
            <p>View your designation-levelwise reporting tree, inspect associated projects, and manage Cultural Behavioural Appraisals.</p>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <div class="under-me-view-tabs" role="tablist" aria-label="Employee Under me View Mode">
                <button type="button" class="under-me-view-btn {{ $activeView === 'tree' ? 'is-active' : '' }}" data-um-view="tree">
                    <i class="bx bx-git-branch"></i> Tree View
                </button>
                <button type="button" class="under-me-view-btn {{ $activeView === 'list' ? 'is-active' : '' }}" data-um-view="list">
                    <i class="bx bx-list-ul"></i> List View
                </button>
            </div>
            <span class="badge bg-label-primary px-3 py-2 fw-bold">
                Period: {{ $selectedPeriod }}
            </span>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Please fix the highlighted errors:</strong>
            <ul class="mb-0 mt-1 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-md-4">
            <div class="under-me-card under-me-metric">
                <div class="icon-box" style="background:#ede9fe; color:#7C3AED;"><i class="bx bx-group"></i></div>
                <div>
                    <h4 class="mb-0 fw-bold">{{ $employees->count() }}</h4>
                    <span class="text-muted small fw-semibold">Reporting Employees</span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="under-me-card under-me-metric">
                <div class="icon-box" style="background:#dcfce7; color:#16a34a;"><i class="bx bx-check-circle"></i></div>
                <div>
                    <h4 class="mb-0 fw-bold">{{ $ratedCount }}</h4>
                    <span class="text-muted small fw-semibold">Rated for {{ $selectedPeriod }}</span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="under-me-card under-me-metric">
                <div class="icon-box" style="background:#fef3c7; color:#d97706;"><i class="bx bx-time-five"></i></div>
                <div>
                    <h4 class="mb-0 fw-bold">{{ $pendingCount }}</h4>
                    <span class="text-muted small fw-semibold">Pending Ratings</span>
                </div>
            </div>
        </div>
    </div>

    <div class="card under-me-card mb-4 border-0">
        <div class="card-body">
            <form method="GET" action="{{ route('employee-under-me.index') }}" class="row g-3" id="underMeFilterForm">
                <input type="hidden" name="view" id="underMeViewInput" value="{{ $activeView }}">
                <div class="col-xl-4 col-lg-4 col-md-4 col-12">
                    <label class="form-label fw-bold" for="underMeSearchInput">Search Employee / Designation</label>
                    <div class="input-group input-group-merge">
                        <span class="input-group-text"><i class="bx bx-search"></i></span>
                        <input type="text" id="underMeSearchInput" name="search" class="form-control" placeholder="Name, email, ID, designation, or level (e.g. Level 3)..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-xl-3 col-lg-3 col-md-4 col-12">
                    <label class="form-label fw-bold" for="underMeLevelSelect">Designation Level</label>
                    <select id="underMeLevelSelect" name="designation_level" class="form-select">
                        <option value="">All Levels</option>
                        @foreach($availableLevels as $lvl)
                            <option value="{{ $lvl['value'] }}" @selected((string) $selectedLevel === (string) $lvl['value'])>
                                {{ $lvl['label'] }} ({{ $lvl['count'] }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-xl-2 col-lg-2 col-md-4 col-12">
                    <label class="form-label fw-bold">Appraisal Period</label>
                    <select name="period" class="form-select" onchange="this.form.submit()">
                        @foreach($periods as $period)
                            <option value="{{ $period }}" @selected($selectedPeriod === $period)>{{ $period }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-xl-3 col-lg-3 col-md-12 col-12 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1 text-nowrap d-flex align-items-center justify-content-center gap-1" style="height: 38.6px;">
                        <i class="bx bx-filter-alt"></i> Filter
                    </button>
                    <a href="{{ route('employee-under-me.index', ['view' => $activeView]) }}" class="btn btn-outline-secondary flex-grow-1 text-nowrap d-flex align-items-center justify-content-center gap-1" style="height: 38.6px;">
                        <i class="bx bx-refresh"></i> Reset
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- DESIGNATION LEVELWISE TREE VIEW --}}
    <div id="underMeTreePanel" class="under-me-card overflow-hidden mb-4 {{ $activeView === 'tree' ? '' : 'd-none' }}" data-live-preserve>
        <div class="under-me-tree-bar">
            <div class="under-me-level-chips" id="underMeTreeLevelChips">
                <span class="small fw-bold text-muted me-1">Designation Levels:</span>
                <button type="button" class="under-me-level-chip {{ $selectedLevel === '' ? 'is-active' : '' }}" data-level-chip="">
                    All ({{ $totalNodesCount }})
                </button>
                @foreach($availableLevels as $lvl)
                    <button type="button" class="under-me-level-chip {{ (string) $selectedLevel === (string) $lvl['value'] ? 'is-active' : '' }}" data-level-chip="{{ $lvl['value'] }}">
                        {{ $lvl['label'] }} ({{ $lvl['count'] }})
                    </button>
                @endforeach
            </div>
            <div class="d-flex align-items-center gap-1 flex-wrap">
                <button type="button" class="btn btn-sm btn-outline-secondary" id="umExpandAllBtn" title="Expand all branches">Expand All</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="umCollapseAllBtn" title="Collapse sub-branches">Collapse All</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="umZoomOutBtn" title="Zoom out"><i class="bx bx-minus"></i></button>
                <span class="small fw-bold px-2" id="umZoomLabel">100%</span>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="umZoomInBtn" title="Zoom in"><i class="bx bx-plus"></i></button>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="umZoomResetBtn" title="Reset zoom">Reset</button>
            </div>
        </div>
        <div class="under-me-tree-viewport" id="underMeTreeViewport">
            <div class="under-me-tree-stage" id="underMeTreeStage"></div>
        </div>
    </div>

    {{-- LIST VIEW & CULTURAL BEHAVIOURAL APPRAISAL TABLE --}}
    <div id="underMeListPanel" class="under-me-card overflow-hidden {{ $activeView === 'list' ? '' : 'd-none' }}">
        <div class="p-3 text-white d-flex justify-content-between align-items-center flex-wrap gap-2" style="background: linear-gradient(135deg, #d97706 0%, #b45309 100%);">
            <h5 class="text-white fw-bold mb-0"><i class="bx bx-smile me-1"></i> Cultural Behavioural Appraisal</h5>
            <span class="badge bg-white text-dark fw-bold px-3 py-1.5" style="color: #b45309 !important;">Weight in Appraisal: {{ $settings['behaviour_weight'] }}%</span>
        </div>

        <p class="small text-muted px-3 pt-3 mb-2">Enter observed ratings from 1 to 10 with remarks for direct reports. An average of {{ $settings['behaviour_full_marks_at'] }}/10 earns 100 marks. Click any employee or project badge to view associated project details.</p>

        <div class="table-responsive" data-behaviour-section data-behaviour-open="{{ old('behaviour_rating_form') ? '1' : '0' }}" data-behaviour-employee="{{ old('behaviour_rating_form') ? (int) old('employee_id') : '' }}">
            <table class="table align-middle mb-0" id="underMeListTable">
                <thead class="table-light">
                    <tr>
                        <th style="min-width:210px">Employee</th>
                        <th>Designation &amp; Level</th>
                        <th>Projects</th>
                        <th>Teamwork (1–10)</th>
                        <th>Communication (1–10)</th>
                        <th>Professional conduct (1–10)</th>
                        <th>Behaviour Score (0–100)</th>
                        <th style="min-width:210px">Conduct Remarks</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($employees as $employee)
                    @php
                        $record = $appraisals->firstWhere('employee_id', $employee->id);
                        $hasRatings = $record && $record->teamwork_score >= 1 && $record->communication_score >= 1 && $record->punctuality_score >= 1;
                        $isApproved = $record && $record->status === 'approved';
                        $roleLabel = $employee->employeeDetail?->designation?->name ?? $employee->designation ?? ucfirst($employee->role ?? 'Employee');
                        $desigLevel = app(\App\Services\EmployeeUnderMeService::class)->designationLevel($employee);
                        $levelKey = $desigLevel !== null ? (string) $desigLevel : 'none';
                        $isDirectReport = isset($directSet[$employee->id]);
                        $projStats = $projectsByUser[$employee->id] ?? ['total' => 0, 'active' => 0, 'completed' => 0, 'items' => []];
                        $searchBlob = mb_strtolower(implode(' ', array_filter([
                            $employee->name,
                            $employee->email,
                            $employee->employeeDetail?->employee_id ?? '',
                            $roleLabel,
                            $desigLevel !== null ? ('level ' . $desigLevel . ' l' . $desigLevel) : 'no level',
                        ])));
                    @endphp
                    <tr data-um-row data-um-level="{{ $levelKey }}" data-um-search="{{ $searchBlob }}">
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="avatar avatar-sm flex-shrink-0">
                                    @if(!empty($employee->profile_image))
                                        <img src="{{ asset($employee->profile_image) }}" alt="{{ $employee->name }}" class="rounded-circle" style="width: 34px; height: 34px; object-fit: cover;">
                                    @else
                                        <span class="avatar-initial rounded-circle bg-label-primary fw-bold">{{ strtoupper(substr($employee->name ?? 'E', 0, 1)) }}</span>
                                    @endif
                                </div>
                                <div>
                                    <button type="button" class="btn btn-link p-0 text-start fw-bold text-decoration-none" data-um-inspect="{{ $employee->id }}">
                                        {{ $employee->name }}
                                    </button>
                                    <div class="d-flex align-items-center gap-1 flex-wrap">
                                        <small class="text-muted">{{ $employee->email }}</small>
                                        @if(!$isDirectReport)
                                            <span class="badge bg-label-info" style="font-size:0.65rem;">Via {{ $employee->employeeDetail?->reportingTo?->name ?? 'Manager' }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="d-flex flex-column gap-1 align-items-start">
                                <span class="badge bg-label-secondary">{{ $roleLabel }}</span>
                                <span class="um-badge-level">{{ $desigLevel !== null ? 'Level ' . $desigLevel : 'No Level' }}</span>
                            </div>
                        </td>
                        <td>
                            <button type="button" class="btn btn-sm btn-outline-primary text-nowrap" data-um-inspect="{{ $employee->id }}">
                                {{ $projStats['total'] }} Total · {{ $projStats['active'] }} Active · {{ $projStats['completed'] }} Done
                            </button>
                        </td>
                        <td>{{ $hasRatings ? number_format($record->teamwork_score, 1) : 'Not rated' }}</td>
                        <td>{{ $hasRatings ? number_format($record->communication_score, 1) : 'Not rated' }}</td>
                        <td>{{ $hasRatings ? number_format($record->punctuality_score, 1) : 'Not rated' }}</td>
                        <td><span class="fw-bold text-warning">{{ $hasRatings ? number_format($record->behaviour_score, 1).' / 100' : 'Awaiting ratings' }}</span></td>
                        <td>
                            <small class="text-muted">{{ $hasRatings ? $record->behaviour_remarks : 'Reviewer feedback required.' }}</small>
                            @if($hasRatings && $record->evaluator)
                                <div class="text-muted mt-1" style="font-size: 0.72rem;">Rated by: {{ $record->evaluator->name }}</div>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex align-items-center gap-1">
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-um-inspect="{{ $employee->id }}" title="View Details & Projects">
                                    Details
                                </button>
                                @if($isApproved)
                                    <span class="badge bg-label-success">Approved</span>
                                @elseif($isDirectReport)
                                    <button type="button" class="btn btn-sm btn-purple-primary" data-bs-toggle="modal" data-bs-target="#behaviourRating-{{ $employee->id }}">
                                        {{ $hasRatings ? 'Edit ratings' : 'Add ratings' }}
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center py-5 text-muted">
                            No employees match the current filter under your reporting hierarchy.
                        </td>
                    </tr>
                @endforelse
                <tr id="underMeClientEmptyRow" class="d-none">
                    <td colspan="9" class="text-center py-5 text-muted">
                        No employees match the selected search or designation level.
                    </td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Employee Details + Associated Projects Modal --}}
<div class="modal fade" id="underMeEmployeeModal" tabindex="-1" aria-labelledby="underMeEmployeeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="underMeEmployeeModalLabel">Employee Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="underMeEmployeeModalBody"></div>
            <div class="modal-footer" id="underMeEmployeeModalFooter">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

@foreach($employees as $employee)
    @php
        $record = $appraisals->firstWhere('employee_id', $employee->id);
        $isApproved = $record && $record->status === 'approved';
        $isDirectReport = isset($directSet[$employee->id]);
    @endphp
    @if($isDirectReport && !$isApproved)
    <div class="modal fade" id="behaviourRating-{{ $employee->id }}" tabindex="-1" aria-labelledby="behaviourTitle-{{ $employee->id }}" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <form method="POST" action="{{ route('employee-under-me.behaviour.save') }}" data-behaviour-rating-form data-behaviour-target="{{ $settings['behaviour_full_marks_at'] }}">
                    @csrf
                    <input type="hidden" name="behaviour_rating_form" value="1">
                    <input type="hidden" name="employee_id" value="{{ $employee->id }}">
                    <input type="hidden" name="appraisal_period" value="{{ $selectedPeriod }}">
                    <div class="modal-header">
                        <h5 class="modal-title" id="behaviourTitle-{{ $employee->id }}">Cultural behavioural appraisal: {{ $employee->name }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-muted">{{ $selectedPeriod }} · Rate observed cultural behaviour. Saved scores feed directly into the Cultural Behaviour Table under Appraisal.</p>
                        <div class="row g-3">
                        @foreach(['teamwork_score' => 'Teamwork', 'communication_score' => 'Communication', 'punctuality_score' => 'Professional conduct'] as $field => $label)
                            <div class="col-md-4">
                                <label class="form-label" for="rating-{{ $employee->id }}-{{ $field }}">{{ $label }} (1–10)</label>
                                <input type="number" class="form-control" id="rating-{{ $employee->id }}-{{ $field }}" name="{{ $field }}" value="{{ (int) old('employee_id') === $employee->id ? old($field) : ($record?->$field ?: '') }}" min="1" max="10" step="0.1" required data-behaviour-rating>
                            </div>
                        @endforeach
                            <div class="col-12">
                                <label class="form-label" for="rating-evidence-{{ $employee->id }}">Feedback and examples</label>
                                <textarea class="form-control" id="rating-evidence-{{ $employee->id }}" name="behaviour_remarks" maxlength="5000" rows="3" required>{{ (int) old('employee_id') === $employee->id ? old('behaviour_remarks') : ($record && $record->behaviour_score > 0 ? $record->behaviour_remarks : '') }}</textarea>
                            </div>
                            <div class="col-12"><strong>Behaviour score:</strong> <output data-behaviour-preview aria-live="polite">Enter all three ratings (1–10)</output></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-purple-primary">Save ratings</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif
@endforeach

<script type="application/json" id="underMeTreeData">@json($treePayload)</script>

@push('scripts')
<script src="{{ asset('admin/assets/js/pms-appraisal-ratings.js') }}?v={{ @filemtime(public_path('admin/assets/js/pms-appraisal-ratings.js')) ?: 1 }}" defer></script>
<script>
(function () {
    const dataEl = document.getElementById('underMeTreeData');
    const treeStage = document.getElementById('underMeTreeStage');
    const treePanel = document.getElementById('underMeTreePanel');
    const listPanel = document.getElementById('underMeListPanel');
    const viewInput = document.getElementById('underMeViewInput');
    const searchInput = document.getElementById('underMeSearchInput');
    const levelSelect = document.getElementById('underMeLevelSelect');
    const zoomLabel = document.getElementById('umZoomLabel');
    const modalEl = document.getElementById('underMeEmployeeModal');
    const modalTitleEl = document.getElementById('underMeEmployeeModalLabel');
    const modalBodyEl = document.getElementById('underMeEmployeeModalBody');
    const modalFooterEl = document.getElementById('underMeEmployeeModalFooter');
    if (!dataEl || !treeStage) return;

    let payload = { root_id: null, nodes: [], levels: [] };
    try { payload = JSON.parse(dataEl.textContent || '{}'); } catch (_) {}

    const nodeMap = new Map();
    const childrenMap = new Map();
    (payload.nodes || []).forEach(n => {
        nodeMap.set(n.id, n);
        childrenMap.set(n.id, []);
    });
    (payload.nodes || []).forEach(n => {
        if (n.parent !== null && childrenMap.has(n.parent)) {
            childrenMap.get(n.parent).push(n.id);
        }
    });
    // Sort siblings designation-levelwise (highest level first, then name)
    childrenMap.forEach((ids, pid) => {
        ids.sort((a, b) => {
            const na = nodeMap.get(a), nb = nodeMap.get(b);
            const la = na && na.level !== null && na.level !== undefined ? Number(na.level) : -1;
            const lb = nb && nb.level !== null && nb.level !== undefined ? Number(nb.level) : -1;
            if (lb !== la) return lb - la;
            return String(na?.name || '').localeCompare(String(nb?.name || ''));
        });
    });

    const collapsed = new Set();
    let zoom = 1;

    function el(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined && text !== null) node.textContent = String(text);
        return node;
    }

    function matchesFilter(node, query, levelFilter) {
        if (node.is_self) return true;
        if (levelFilter && String(node.level_key || 'none') !== levelFilter) return false;
        if (query) {
            const hay = [
                node.name,
                node.email,
                node.employee_code,
                node.designation,
                node.level !== null && node.level !== undefined ? ('level ' + node.level + ' l' + node.level) : 'no level',
                node.department
            ].filter(Boolean).join(' ').toLowerCase();
            if (!hay.includes(query)) return false;
        }
        return true;
    }

    function buildTreeLi(id, query, levelFilter, hasFilter, seen) {
        const node = nodeMap.get(id);
        if (!node || seen.has(id)) return null;
        seen.add(id);

        const li = document.createElement('li');
        const childIds = childrenMap.get(id) || [];
        const hasChildren = childIds.length > 0;
        const isCollapsed = collapsed.has(id);
        const isMatch = matchesFilter(node, query, levelFilter);

        const card = el('div', 'um-node-card' + (node.is_self ? ' is-root' : '') + (hasFilter && !node.is_self ? (isMatch ? ' is-highlighted' : ' is-dimmed') : ''));
        card.setAttribute('role', 'button');
        card.setAttribute('tabindex', '0');

        const head = el('div', 'um-node-head');
        const avatar = el('span', 'um-avatar');
        if (node.photo) {
            const img = document.createElement('img');
            img.src = node.photo;
            img.alt = '';
            img.onerror = () => { img.remove(); avatar.textContent = node.initials || 'E'; };
            avatar.appendChild(img);
        } else {
            avatar.textContent = node.initials || 'E';
        }
        const meta = document.createElement('div');
        meta.appendChild(el('div', 'um-node-name', node.is_self ? (node.name + ' (You)') : node.name));
        meta.appendChild(el('div', 'um-node-desig', node.designation || 'Employee'));
        head.append(avatar, meta);
        card.appendChild(head);

        const badges = el('div', 'um-node-badges');
        badges.appendChild(el('span', 'um-badge-level', node.level_label || 'No Level'));
        if (node.department) {
            badges.appendChild(el('span', 'um-badge-dept', node.department));
        }
        if (!node.is_self && node.employee_code) {
            badges.appendChild(el('span', 'um-badge-dept', node.employee_code));
        }
        card.appendChild(badges);

        const foot = el('div', 'um-node-projects');
        if (node.is_self) {
            foot.appendChild(el('span', '', 'Direct: ' + (node.directs || 0)));
            foot.appendChild(el('span', '', 'Total Team: ' + (node.total || 0)));
        } else {
            foot.appendChild(el('span', '', 'Projects: ' + (node.projects_total || 0)));
            foot.appendChild(el('span', '', 'Active ' + (node.projects_active || 0) + ' · Done ' + (node.projects_completed || 0)));
        }
        card.appendChild(foot);

        if (!node.is_self) {
            card.addEventListener('click', () => openEmployeeDetails(node.id));
            card.addEventListener('keydown', (ev) => {
                if (ev.key === 'Enter' || ev.key === ' ') {
                    ev.preventDefault();
                    openEmployeeDetails(node.id);
                }
            });
        }

        if (hasChildren) {
            const toggle = el('button', 'um-toggle-children');
            toggle.type = 'button';
            toggle.title = isCollapsed ? 'Expand' : 'Collapse';
            toggle.innerHTML = isCollapsed ? '<i class="bx bx-chevron-down"></i>' : '<i class="bx bx-chevron-up"></i>';
            toggle.addEventListener('click', (ev) => {
                ev.stopPropagation();
                if (collapsed.has(id)) collapsed.delete(id);
                else collapsed.add(id);
                renderTree();
            });
            card.appendChild(toggle);
        }

        li.appendChild(card);

        if (hasChildren && !isCollapsed) {
            const ul = document.createElement('ul');
            childIds.forEach(cid => {
                const childLi = buildTreeLi(cid, query, levelFilter, hasFilter, seen);
                if (childLi) ul.appendChild(childLi);
            });
            if (ul.children.length > 0) li.appendChild(ul);
        }

        return li;
    }

    function renderTree() {
        const query = String(searchInput?.value || '').trim().toLowerCase();
        const levelFilter = String(levelSelect?.value || '').trim();
        const hasFilter = Boolean(query || levelFilter);
        const totalSubordinates = (payload.nodes || []).filter(n => !n.is_self).length;

        if (!payload.root_id || totalSubordinates === 0) {
            treeStage.innerHTML = '<div class="text-center py-5 text-muted">No employees currently report to you or your sub-team.</div>';
            return;
        }

        const wrap = el('div', 'um-tree');
        const ul = document.createElement('ul');
        const rootLi = buildTreeLi(payload.root_id, query, levelFilter, hasFilter, new Set());
        if (rootLi) ul.appendChild(rootLi);
        wrap.appendChild(ul);
        treeStage.replaceChildren(wrap);
        treeStage.style.transform = `scale(${zoom})`;
        if (zoomLabel) zoomLabel.textContent = Math.round(zoom * 100) + '%';
    }

    function filterListRows() {
        const query = String(searchInput?.value || '').trim().toLowerCase();
        const levelFilter = String(levelSelect?.value || '').trim();
        const rows = Array.from(document.querySelectorAll('#underMeListTable tbody tr[data-um-row]'));
        let visibleCount = 0;

        rows.forEach(row => {
            const rowLvl = row.getAttribute('data-um-level') || 'none';
            const rowSearch = row.getAttribute('data-um-search') || '';
            const okLvl = !levelFilter || rowLvl === levelFilter;
            const okSearch = !query || rowSearch.includes(query);
            const show = okLvl && okSearch;
            row.classList.toggle('d-none', !show);
            if (show) visibleCount++;
        });

        const emptyRow = document.getElementById('underMeClientEmptyRow');
        if (emptyRow) {
            emptyRow.classList.toggle('d-none', rows.length === 0 || visibleCount > 0);
        }
    }

    function openEmployeeDetails(empId) {
        const node = nodeMap.get(Number(empId));
        if (!node || !modalEl || !modalBodyEl) return;

        modalTitleEl.textContent = node.name + ' — Details & Projects';
        modalBodyEl.replaceChildren();

        const header = el('div', 'd-flex align-items-center gap-3 mb-3 pb-3 border-bottom');
        const avatar = el('span', 'um-avatar');
        avatar.style.width = '52px';
        avatar.style.height = '52px';
        avatar.style.fontSize = '1.05rem';
        if (node.photo) {
            const img = document.createElement('img');
            img.src = node.photo;
            img.alt = '';
            img.onerror = () => { img.remove(); avatar.textContent = node.initials || 'E'; };
            avatar.appendChild(img);
        } else {
            avatar.textContent = node.initials || 'E';
        }
        const titleBox = document.createElement('div');
        titleBox.appendChild(el('h6', 'fw-bold mb-1', node.name));
        const subBadges = el('div', 'd-flex flex-wrap gap-1 align-items-center');
        subBadges.appendChild(el('span', 'badge bg-label-secondary', node.designation || 'Employee'));
        subBadges.appendChild(el('span', 'um-badge-level', node.level_label || 'No Level'));
        if (node.employee_code) subBadges.appendChild(el('span', 'um-badge-dept', node.employee_code));
        titleBox.appendChild(subBadges);
        header.append(avatar, titleBox);
        modalBodyEl.appendChild(header);

        const infoGrid = el('div', 'row g-2 mb-3 small');
        [
            ['Email', node.email || '—'],
            ['Mobile', node.mobile || '—'],
            ['Department', node.department || '—'],
            ['Reporting To', node.reporting_to_name || '—'],
            ['Joined / Tenure', [node.joining_date, node.tenure].filter(Boolean).join(' · ') || '—'],
            ['Role', node.role || 'Employee']
        ].forEach(([lbl, val]) => {
            const col = el('div', 'col-sm-6');
            const box = el('div', 'p-2 rounded border');
            box.appendChild(el('div', 'text-muted', lbl));
            box.appendChild(el('div', 'fw-semibold', val));
            col.appendChild(box);
            infoGrid.appendChild(col);
        });
        modalBodyEl.appendChild(infoGrid);

        const projTitle = el('h6', 'fw-bold mb-2', 'Project Overview');
        modalBodyEl.appendChild(projTitle);

        const kpiRow = el('div', 'row g-2 mb-3 text-center');
        [
            ['Associated Projects', node.projects_total || 0, 'text-primary'],
            ['Active Projects', node.projects_active || 0, 'text-warning'],
            ['Completed Projects', node.projects_completed || 0, 'text-success']
        ].forEach(([label, count, colorCls]) => {
            const col = el('div', 'col-4');
            const box = el('div', 'p-2 rounded border');
            box.appendChild(el('div', 'fs-4 fw-bold ' + colorCls, String(count)));
            box.appendChild(el('div', 'small text-muted', label));
            col.appendChild(box);
            kpiRow.appendChild(col);
        });
        modalBodyEl.appendChild(kpiRow);

        const listHeader = el('div', 'd-flex justify-content-between align-items-center mb-2');
        listHeader.appendChild(el('h6', 'fw-bold mb-0', 'Associated Projects (Click to open Work > Projects > View Details)'));
        modalBodyEl.appendChild(listHeader);

        const projects = Array.isArray(node.projects) ? node.projects : [];
        if (projects.length === 0) {
            modalBodyEl.appendChild(el('div', 'text-muted small py-3 text-center border rounded', 'No projects are currently associated with this employee.'));
        } else {
            const listWrap = el('div', 'd-flex flex-column gap-2');
            projects.forEach(p => {
                const a = el('a', 'um-project-link');
                a.href = p.url;

                const left = document.createElement('div');
                left.appendChild(el('div', 'fw-bold', p.name));
                if (p.code) left.appendChild(el('small', 'text-muted', p.code));

                const right = el('div', 'd-flex align-items-center gap-2');
                const badgeCls = p.is_completed ? 'badge bg-label-success' : 'badge bg-label-primary';
                right.appendChild(el('span', badgeCls, p.status_label || 'Active'));
                right.appendChild(el('span', 'small fw-semibold text-primary', 'View Details →'));

                a.append(left, right);
                listWrap.appendChild(a);
            });
            modalBodyEl.appendChild(listWrap);
        }

        if (modalFooterEl) {
            const closeBtn = el('button', 'btn btn-secondary', 'Close');
            closeBtn.type = 'button';
            closeBtn.setAttribute('data-bs-dismiss', 'modal');
            modalFooterEl.replaceChildren(closeBtn);

            if (node.is_direct && node.appraisal && !node.appraisal.is_approved) {
                const rateBtn = el('button', 'btn btn-purple-primary', node.appraisal.has_ratings ? 'Edit Cultural Appraisal' : 'Add Cultural Appraisal');
                rateBtn.type = 'button';
                rateBtn.addEventListener('click', () => {
                    bootstrap.Modal.getOrCreateInstance(modalEl).hide();
                    const ratingModal = document.getElementById('behaviourRating-' + node.id);
                    if (ratingModal) {
                        bootstrap.Modal.getOrCreateInstance(ratingModal).show();
                    }
                });
                modalFooterEl.appendChild(rateBtn);
            }
        }

        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }

    function setActiveView(mode) {
        const nextMode = mode === 'list' ? 'list' : 'tree';
        if (viewInput) viewInput.value = nextMode;
        treePanel?.classList.toggle('d-none', nextMode !== 'tree');
        listPanel?.classList.toggle('d-none', nextMode !== 'list');
        if (nextMode === 'tree') {
            renderTree();
        }
        document.querySelectorAll('[data-um-view]').forEach(btn => {
            btn.classList.toggle('is-active', btn.getAttribute('data-um-view') === nextMode);
        });
        try {
            const url = new URL(window.location.href);
            url.searchParams.set('view', nextMode);
            window.history.replaceState({}, '', url.toString());
        } catch (_) {}
    }

    document.querySelectorAll('[data-um-view]').forEach(btn => {
        btn.addEventListener('click', () => setActiveView(btn.getAttribute('data-um-view')));
    });

    document.querySelectorAll('[data-level-chip]').forEach(chip => {
        chip.addEventListener('click', () => {
            const lvl = chip.getAttribute('data-level-chip') || '';
            if (levelSelect) levelSelect.value = lvl;
            document.querySelectorAll('[data-level-chip]').forEach(c => c.classList.toggle('is-active', c === chip));
            renderTree();
            filterListRows();
        });
    });

    document.querySelectorAll('[data-um-inspect]').forEach(btn => {
        btn.addEventListener('click', () => openEmployeeDetails(btn.getAttribute('data-um-inspect')));
    });

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            renderTree();
            filterListRows();
        });
    }
    if (levelSelect) {
        levelSelect.addEventListener('change', () => {
            const val = levelSelect.value || '';
            document.querySelectorAll('[data-level-chip]').forEach(c => {
                c.classList.toggle('is-active', (c.getAttribute('data-level-chip') || '') === val);
            });
            renderTree();
            filterListRows();
        });
    }

    document.getElementById('umExpandAllBtn')?.addEventListener('click', () => {
        collapsed.clear();
        renderTree();
    });
    document.getElementById('umCollapseAllBtn')?.addEventListener('click', () => {
        childrenMap.forEach((ids, pid) => {
            if (pid !== payload.root_id && ids.length > 0) collapsed.add(pid);
        });
        renderTree();
    });
    document.getElementById('umZoomInBtn')?.addEventListener('click', () => {
        zoom = Math.min(1.5, Math.round((zoom + 0.1) * 10) / 10);
        renderTree();
    });
    document.getElementById('umZoomOutBtn')?.addEventListener('click', () => {
        zoom = Math.max(0.6, Math.round((zoom - 0.1) * 10) / 10);
        renderTree();
    });
    document.getElementById('umZoomResetBtn')?.addEventListener('click', () => {
        zoom = 1;
        renderTree();
    });

    renderTree();
    filterListRows();
})();
</script>
@endpush
@endsection

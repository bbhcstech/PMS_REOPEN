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
</style>

@php
    $ratedCount = $employees->filter(function ($employee) use ($appraisals) {
        $rec = $appraisals->firstWhere('employee_id', $employee->id);
        return $rec && $rec->teamwork_score >= 1 && $rec->communication_score >= 1 && $rec->punctuality_score >= 1;
    })->count();
    $pendingCount = max(0, $employees->count() - $ratedCount);
@endphp

<div class="container-xxl flex-grow-1 container-p-y under-me-shell">
    <div class="under-me-header">
        <div>
            <h3>Employee Under me</h3>
            <p>Submit Cultural Behavioural Appraisals for employees reporting to you. Saved ratings appear in Appraisal &rarr; Cultural Behaviour Table.</p>
        </div>
        <span class="badge bg-label-primary px-3 py-2 fw-bold">
            Period: {{ $selectedPeriod }}
        </span>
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
            <form method="GET" action="{{ route('employee-under-me.index') }}" class="row g-3">
                <div class="col-xl-5 col-lg-4 col-md-4 col-12">
                    <label class="form-label fw-bold">Search Reporting Employee</label>
                    <div class="input-group input-group-merge">
                        <span class="input-group-text"><i class="bx bx-search"></i></span>
                        <input type="text" name="search" class="form-control" placeholder="Search by name, email, designation..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-xl-4 col-lg-4 col-md-4 col-12">
                    <label class="form-label fw-bold">Appraisal Period</label>
                    <select name="period" class="form-select" onchange="this.form.submit()">
                        @foreach($periods as $period)
                            <option value="{{ $period }}" @selected($selectedPeriod === $period)>{{ $period }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-xl-3 col-lg-4 col-md-4 col-12 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1 text-nowrap d-flex align-items-center justify-content-center gap-1" style="height: 38.6px;">
                        <i class="bx bx-filter-alt"></i> Filter
                    </button>
                    <a href="{{ route('employee-under-me.index') }}" class="btn btn-outline-secondary flex-grow-1 text-nowrap d-flex align-items-center justify-content-center gap-1" style="height: 38.6px;">
                        <i class="bx bx-refresh"></i> Reset
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="under-me-card overflow-hidden">
        <div class="p-3 text-white d-flex justify-content-between align-items-center flex-wrap gap-2" style="background: linear-gradient(135deg, #d97706 0%, #b45309 100%);">
            <h5 class="text-white fw-bold mb-0"><i class="bx bx-smile me-1"></i> Cultural Behavioural Appraisal</h5>
            <span class="badge bg-white text-dark fw-bold px-3 py-1.5" style="color: #b45309 !important;">Weight in Appraisal: {{ $settings['behaviour_weight'] }}%</span>
        </div>

        <p class="small text-muted px-3 pt-3 mb-2">Enter observed ratings from 1 to 10 with remarks. An average of {{ $settings['behaviour_full_marks_at'] }}/10 earns 100 marks. Your ratings sync directly to the Cultural Behaviour Table under Appraisal.</p>

        <div class="table-responsive" data-behaviour-section data-behaviour-open="{{ old('behaviour_rating_form') ? '1' : '0' }}" data-behaviour-employee="{{ old('behaviour_rating_form') ? (int) old('employee_id') : '' }}">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="min-width:210px">Employee</th>
                        <th>Designation / Role</th>
                        <th>Teamwork (1–10)</th>
                        <th>Communication (1–10)</th>
                        <th>Professional conduct (1–10)</th>
                        <th>Behaviour Score (0–100)</th>
                        <th style="min-width:230px">Conduct Remarks</th>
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
                    @endphp
                    <tr>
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
                                    <div class="fw-bold text-dark">{{ $employee->name }}</div>
                                    <small class="text-muted">{{ $employee->email }}</small>
                                </div>
                            </div>
                        </td>
                        <td><span class="badge bg-label-secondary">{{ $roleLabel }}</span></td>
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
                            @if($isApproved)
                                <span class="badge bg-label-success">Approved</span>
                            @else
                                <button type="button" class="btn btn-sm btn-purple-primary" data-bs-toggle="modal" data-bs-target="#behaviourRating-{{ $employee->id }}">
                                    {{ $hasRatings ? 'Edit ratings' : 'Add ratings' }}
                                </button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            No employees currently have you selected in their Reporting To field.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@foreach($employees as $employee)
    @php
        $record = $appraisals->firstWhere('employee_id', $employee->id);
        $isApproved = $record && $record->status === 'approved';
    @endphp
    @unless($isApproved)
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
    @endunless
@endforeach

@push('scripts')
<script src="{{ asset('admin/assets/js/pms-appraisal-ratings.js') }}?v={{ @filemtime(public_path('admin/assets/js/pms-appraisal-ratings.js')) ?: 1 }}" defer></script>
@endpush
@endsection

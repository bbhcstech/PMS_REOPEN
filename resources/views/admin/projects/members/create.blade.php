@extends('admin.layout.app')

@section('title', 'Add Member - ' . $project->name)

@section('content')
<div class="project-members-add-page">
    <div class="container-fluid px-4">

        {{-- Standardized Project Header & 13-Tab Navigation --}}
        @include('admin.projects.partials.header', [
            'project' => $project,
            'activeTab' => 'members'
        ])

        <!-- Main Content Card -->
        <div class="content-card">
            <div class="form-header">
                <div class="form-title">
                    <div class="form-title-icon">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <div>
                        <h4>Add New Member</h4>
                        <span class="muted">Assign a team member to this project</span>
                    </div>
                </div>
                <div class="form-helper">
                    <i class="fas fa-info-circle"></i>
                    <span>Fields marked with <span class="text-danger">*</span> are required</span>
                </div>
            </div>

            @if(session('error'))
                <div class="alert alert-danger m-3">{{ session('error') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger m-3">{{ $errors->first() }}</div>
            @endif

            <form action="{{ route('project-members.store', $project->id) }}" method="POST" class="member-form">
                @csrf

                <div class="form-body">
                    <!-- Project Info Card -->
                    <div class="project-info-card">
                        <div class="project-info-icon">
                            <i class="fas fa-folder-open"></i>
                        </div>
                        <div class="project-info-details">
                            <div class="project-info-label">Project</div>
                            <div class="project-info-name">{{ $project->name }}</div>
                            <div class="project-info-meta">
                                <span><i class="fas fa-code"></i> {{ $project->project_code ?: 'N/A' }}</span>
                                <span><i class="fas fa-calendar-alt"></i> {{ $project->start_date ? \Carbon\Carbon::parse($project->start_date)->format('M d, Y') : 'Not set' }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="form-grid">
                        <!-- User Selection -->
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-user"></i> Select User <span class="text-danger">*</span>
                            </label>
                            <select name="user_id" class="form-select" required>
                                <option value="">— Select a user —</option>
                                @foreach($users as $user)
                                    <option value="{{ $user->id }}">{{ $user->name }} {{ $user->employeeDetail?->employee_id ? '(' . $user->employeeDetail->employee_id . ')' : '' }}</option>
                                @endforeach
                            </select>
                            <small class="form-hint">Choose a user to assign to this project</small>
                        </div>

                        <!-- Role Selection -->
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-badge"></i> Role <span class="text-danger">*</span>
                            </label>
                            <select name="role" id="role" class="form-select" required>
                                <option value="">— Select a role —</option>
                                <option value="Project Member" {{ old('role') == 'Project Member' ? 'selected' : '' }}>Project Member</option>
                                <option value="Project Admin" {{ old('role') == 'Project Admin' ? 'selected' : '' }}>Project Admin</option>
                            </select>
                            <small class="form-hint">Admins have full access, Members have limited permissions</small>
                        </div>

                        <!-- Hourly Rate -->
                        <div class="form-group full-width">
                            <label class="form-label">
                                <i class="fas fa-dollar-sign"></i> Hourly Rate
                            </label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-coins"></i></span>
                                <input type="number" name="hourly_rate" class="form-control" step="0.01" placeholder="0.00" value="{{ old('hourly_rate') }}">
                            </div>
                            <small class="form-hint">Optional: Set a specific hourly rate for this member on this project</small>
                        </div>
                    </div>
                </div>

                <div class="form-footer">
                    <div class="footer-left">
                        <i class="fas fa-shield-alt"></i>
                        <span>All member assignments are tracked and logged</span>
                    </div>
                    <div class="footer-right">
                        <a href="{{ route('project-members.index', $project->id) }}" class="btn btn-outline">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-user-plus"></i> Add Member
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Current Members Preview -->
        <div class="preview-card">
            <div class="preview-header">
                <div class="preview-title">
                    <i class="fas fa-users"></i>
                    <div>
                        <h5>Current Team Members</h5>
                        <span class="muted">Recently added members</span>
                    </div>
                </div>
                <a href="{{ route('project-members.index', $project->id) }}" class="btn btn-sm btn-outline">
                    View All <i class="fas fa-arrow-right"></i>
                </a>
            </div>
            <div class="preview-members">
                @php
                    $recentMembers = $project->users->take(5);
                @endphp
                @forelse($recentMembers as $member)
                    <div class="preview-member">
                        <div class="member-avatar">
                            @if($member->profile_image)
                                <img src="{{ asset($member->profile_image) }}" alt="{{ $member->name }}">
                            @else
                                {{ strtoupper(mb_substr($member->name, 0, 1)) }}
                            @endif
                        </div>
                        <div class="member-info">
                            <div class="member-name">{{ $member->name }}</div>
                            <div class="member-role">{{ $member->pivot->role ?? 'Member' }}</div>
                        </div>
                    </div>
                @empty
                    <div class="preview-empty">
                        <i class="fas fa-users-slash"></i>
                        <span>No members added yet</span>
                    </div>
                @endforelse
                @if($recentMembers->count() > 0 && $project->users->count() > 5)
                    <div class="preview-more">
                        +{{ $project->users->count() - 5 }} more
                    </div>
                @endif
            </div>
        </div>

        <!-- Status Bar -->
        <div class="status-bar">
            <div class="status-item">
                <i class="fas fa-users text-primary"></i>
                <span>{{ $project->users->count() }}</span> Total Members
            </div>
            <div class="status-item">
                <i class="fas fa-user-shield text-success"></i>
                <span>{{ $project->users->filter(fn($u) => ($u->pivot->role ?? '') === 'Project Admin')->count() }}</span> Admins
            </div>
            <div class="status-item">
                <i class="fas fa-user text-info"></i>
                <span>{{ $project->users->filter(fn($u) => ($u->pivot->role ?? '') === 'Project Member')->count() }}</span> Members
            </div>
            <div class="status-item">
                <i class="fas fa-clock text-warning"></i>
                Last updated: {{ $project->updated_at->diffForHumans() }}
            </div>
        </div>
    </div>
</div>

<style>
    /* ===== PREMIUM PROJECT MEMBERS ADD PAGE - GREEN/TEAL THEME ===== */
    .project-members-add-page {
        padding: 30px 0;
        min-height: 100vh;
        background: linear-gradient(145deg, #f7fbf9, #eef7f2);
        color: #070B1A;
    }

    /* Breadcrumb */
    .breadcrumb {
        background: rgba(255, 255, 255, 0.85);
        backdrop-filter: blur(10px);
        padding: 16px 26px;
        border-radius: 18px;
        border: 1px solid rgba(47, 107, 255, .12);
        margin-bottom: 28px;
        color: #2F6BFF;
        font-weight: 600;
        font-size: 1.05rem;
    }

    .breadcrumb i {
        margin-right: 12px;
        color: #60A5FA;
        font-size: 1.1rem;
    }

    .breadcrumb a {
        color: #2F6BFF;
        text-decoration: none;
        transition: color 0.2s;
    }

    .breadcrumb a:hover {
        color: #10b981;
    }

    .breadcrumb strong {
        color: #070B1A;
    }

    /* Header Card */
    .header-card {
        background: #ffffff;
        border-radius: 24px;
        padding: 30px 36px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 24px;
        box-shadow: 0 18px 45px rgba(47, 107, 255, .09);
        border: 1px solid rgba(47, 107, 255, .12);
        margin-bottom: 28px;
    }

    .header-left {
        display: flex;
        align-items: center;
        gap: 24px;
    }

    .header-icon {
        width: 70px;
        height: 70px;
        background: linear-gradient(145deg, #60A5FA, #10b981);
        color: white;
        border-radius: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 32px;
        box-shadow: 0 10px 25px rgba(47, 107, 255, .2);
    }

    .header-card h1 {
        font-size: 34px;
        font-weight: 700;
        margin-bottom: 6px;
        color: #070B1A;
    }

    .header-card p {
        color: #52645a;
        font-size: 17px;
        margin: 0;
    }

    .header-card p strong {
        color: #2F6BFF;
    }

    .header-actions {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
    }

    .btn {
        border: none;
        padding: 12px 24px;
        border-radius: 14px;
        font-weight: 600;
        font-size: 1rem;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 10px;
        transition: all 0.25s ease;
        text-decoration: none;
        min-height: 48px;
    }

    .btn-outline {
        background: transparent;
        border: 1px solid rgba(47, 107, 255, .2);
        color: #2F6BFF;
    }

    .btn-outline:hover {
        background: #edf8f2;
        border-color: #60A5FA;
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(47, 107, 255, .1);
    }

    .btn-primary {
        background: linear-gradient(145deg, #60A5FA, #10b981);
        color: white;
        box-shadow: 0 8px 20px rgba(47, 107, 255, .25);
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 28px rgba(47, 107, 255, .35);
    }

    .btn-sm {
        padding: 8px 16px;
        min-height: 38px;
        font-size: 0.9rem;
    }

    /* Navigation Tabs */
    .nav-tabs-wrapper {
        background: white;
        border-radius: 24px;
        border: 1px solid rgba(47, 107, 255, .12);
        overflow: hidden;
        margin-bottom: 28px;
        box-shadow: 0 8px 25px rgba(47, 107, 255, .06);
    }

    .nav-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 2px;
        padding: 8px 12px;
        margin: 0;
        list-style: none;
        background: linear-gradient(135deg, #ffffff, #f5fbf7);
        border-bottom: 1px solid rgba(47, 107, 255, .08);
    }

    .nav-tabs.extra-tabs {
        border-top: 1px solid rgba(47, 107, 255, .08);
        border-bottom: none;
        padding-top: 8px;
    }

    .nav-item {
        margin: 0;
    }

    .nav-link {
        padding: 10px 20px;
        border-radius: 12px;
        font-weight: 600;
        font-size: 0.9rem;
        color: #5a6e63;
        text-decoration: none;
        transition: all 0.2s ease;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .nav-link i {
        font-size: 0.95rem;
    }

    .nav-link:hover {
        background: #edf8f2;
        color: #2F6BFF;
    }

    .nav-link.active {
        background: linear-gradient(145deg, #2F6BFF, #4F83FF);
        color: white;
        box-shadow: 0 4px 12px rgba(47, 107, 255, .25);
    }

    .nav-link.more-toggle {
        color: #2F6BFF;
        cursor: pointer;
    }

    .nav-link.more-toggle:hover {
        background: #edf8f2;
    }

    /* Content Card */
    .content-card {
        background: white;
        border-radius: 24px;
        border: 1px solid rgba(47, 107, 255, .12);
        box-shadow: 0 18px 45px rgba(47, 107, 255, .08);
        overflow: hidden;
        margin-bottom: 28px;
    }

    /* Form Header */
    .form-header {
        padding: 22px 28px;
        background: linear-gradient(135deg, #ffffff, #f5fbf7);
        border-bottom: 1px solid rgba(47, 107, 255, .1);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
    }

    .form-title {
        display: flex;
        align-items: center;
        gap: 16px;
    }

    .form-title-icon {
        width: 48px;
        height: 48px;
        background: #e7f5ee;
        color: #2F6BFF;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
    }

    .form-title h4 {
        font-size: 1.3rem;
        font-weight: 700;
        margin: 0;
        color: #070B1A;
    }

    .form-title .muted {
        font-size: 0.95rem;
        color: #64748B;
        display: block;
        margin-top: 2px;
    }

    .form-helper {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 0.9rem;
        color: #5a6e63;
        background: #F8FAFC;
        padding: 10px 18px;
        border-radius: 12px;
    }

    .form-helper i {
        color: #2F6BFF;
        font-size: 1.1rem;
    }

    .text-danger {
        color: #dc2626;
    }

    /* Form Body */
    .form-body {
        padding: 28px;
    }

    /* Project Info Card */
    .project-info-card {
        display: flex;
        align-items: center;
        gap: 20px;
        padding: 20px 24px;
        background: #F8FAFC;
        border-radius: 16px;
        border: 1px solid rgba(47, 107, 255, .1);
        margin-bottom: 28px;
    }

    .project-info-icon {
        width: 56px;
        height: 56px;
        background: #E0E7FF;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.6rem;
        color: #2F6BFF;
    }

    .project-info-details {
        flex: 1;
    }

    :is(html[data-pms-theme="dark"], html[data-bs-theme="dark"], html[data-theme="dark"], html.dark,
        body[data-pms-theme="dark"], body[data-bs-theme="dark"], body[data-theme="dark"], body.dark, body.dark-mode)
        .project-members-add-page .project-info-card .project-info-icon > i.fa-folder-open {
        color: #2F6BFF !important;
        -webkit-text-fill-color: #2F6BFF !important;
        background: transparent !important;
    }

    .project-info-label {
        font-size: 0.8rem;
        font-weight: 700;
        text-transform: uppercase;
        color: #5a6e63;
        letter-spacing: 0.5px;
        margin-bottom: 2px;
    }

    .project-info-name {
        font-size: 1.2rem;
        font-weight: 700;
        color: #070B1A;
    }

    .project-info-meta {
        display: flex;
        gap: 20px;
        margin-top: 6px;
        font-size: 0.85rem;
        color: #5a6e63;
    }

    .project-info-meta i {
        color: #2F6BFF;
        margin-right: 6px;
    }

    /* Form Grid */
    .form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 24px;
    }

    .form-group {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .form-group.full-width {
        grid-column: 1 / -1;
    }

    .form-label {
        font-weight: 600;
        font-size: 0.95rem;
        color: #070B1A;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .form-label i {
        color: #2F6BFF;
        font-size: 0.95rem;
    }

    .form-control, .form-select {
        border-radius: 12px;
        border: 1px solid rgba(47, 107, 255, .18);
        padding: 12px 16px;
        font-weight: 500;
        font-size: 1rem;
        min-height: 48px;
        transition: all 0.2s ease;
        background: #fafefb;
        width: 100%;
    }

    .form-control:focus, .form-select:focus {
        border-color: #60A5FA;
        box-shadow: 0 0 0 3px rgba(47, 107, 255, .1);
    }

    .input-group {
        display: flex;
        align-items: stretch;
    }

    .input-group-text {
        display: flex;
        align-items: center;
        padding: 0 16px;
        background: #F8FAFC;
        border: 1px solid rgba(47, 107, 255, .18);
        border-radius: 12px 0 0 12px;
        color: #2F6BFF;
        font-size: 1rem;
    }

    .input-group .form-control {
        border-radius: 0 12px 12px 0;
        border-left: none;
    }

    .form-hint {
        font-size: 0.85rem;
        color: #64748B;
        margin-top: 4px;
    }

    /* Form Footer */
    .form-footer {
        padding: 20px 28px;
        background: #F8FAFC;
        border-top: 1px solid rgba(47, 107, 255, .08);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
    }

    .footer-left {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 0.9rem;
        color: #5a6e63;
    }

    .footer-left i {
        color: #2F6BFF;
        font-size: 1.1rem;
    }

    .footer-right {
        display: flex;
        gap: 12px;
    }

    /* Preview Card */
    .preview-card {
        background: white;
        border-radius: 24px;
        border: 1px solid rgba(47, 107, 255, .12);
        box-shadow: 0 8px 25px rgba(47, 107, 255, .04);
        overflow: hidden;
        margin-bottom: 28px;
    }

    .preview-header {
        padding: 18px 24px;
        background: linear-gradient(135deg, #ffffff, #f5fbf7);
        border-bottom: 1px solid rgba(47, 107, 255, .08);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .preview-title {
        display: flex;
        align-items: center;
        gap: 14px;
    }

    .preview-title i {
        font-size: 1.4rem;
        color: #2F6BFF;
    }

    .preview-title h5 {
        font-size: 1.1rem;
        font-weight: 700;
        margin: 0;
        color: #070B1A;
    }

    .preview-title .muted {
        font-size: 0.85rem;
        color: #64748B;
        display: block;
    }

    .preview-members {
        padding: 20px 24px;
        display: flex;
        flex-wrap: wrap;
        gap: 16px;
        align-items: center;
    }

    .preview-member {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 16px;
        background: #F8FAFC;
        border-radius: 12px;
        border: 1px solid rgba(47, 107, 255, .08);
        min-width: 160px;
    }

    .member-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: #E0E7FF;
        color: #2F6BFF;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 0.9rem;
        overflow: hidden;
    }

    .member-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .member-info {
        flex: 1;
    }

    .member-name {
        font-weight: 600;
        color: #070B1A;
        font-size: 0.95rem;
    }

    .member-role {
        font-size: 0.75rem;
        color: #64748B;
    }

    .preview-empty {
        display: flex;
        align-items: center;
        gap: 12px;
        color: #64748B;
        font-size: 0.95rem;
        padding: 12px 0;
    }

    .preview-empty i {
        font-size: 1.4rem;
        color: #C7D2FE;
    }

    .preview-more {
        padding: 10px 18px;
        background: #F8FAFC;
        border-radius: 12px;
        font-weight: 600;
        color: #2F6BFF;
        font-size: 0.9rem;
        border: 1px dashed rgba(47, 107, 255, .2);
    }

    /* Status Bar */
    .status-bar {
        background: white;
        border-radius: 20px;
        padding: 18px 28px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
        border: 1px solid rgba(47, 107, 255, .1);
        box-shadow: 0 8px 25px rgba(47, 107, 255, .04);
    }

    .status-item {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 0.95rem;
        color: #5a6e63;
    }

    .status-item i {
        font-size: 1.1rem;
    }

    .status-item span {
        font-weight: 700;
        color: #070B1A;
        margin-right: 4px;
        font-size: 1.05rem;
    }

    /* Responsive */
    @media (max-width: 992px) {
        .header-card {
            flex-direction: column;
            align-items: flex-start;
        }
        .header-actions {
            width: 100%;
        }
        .form-grid {
            grid-template-columns: 1fr;
        }
        .form-group.full-width {
            grid-column: 1;
        }
        .nav-tabs {
            flex-wrap: wrap;
        }
        .nav-link {
            padding: 8px 14px;
            font-size: 0.8rem;
        }
        .project-info-card {
            flex-direction: column;
            text-align: center;
        }
        .project-info-meta {
            justify-content: center;
            flex-wrap: wrap;
        }
    }

    @media (max-width: 768px) {
        .project-members-add-page {
            padding: 16px 0;
        }
        .header-card {
            padding: 20px 24px;
        }
        .header-card h1 {
            font-size: 26px;
        }
        .header-card p {
            font-size: 15px;
        }
        .form-header {
            flex-direction: column;
            align-items: flex-start;
        }
        .form-body {
            padding: 20px;
        }
        .form-footer {
            flex-direction: column;
            align-items: stretch;
        }
        .footer-right {
            justify-content: stretch;
        }
        .footer-right .btn {
            flex: 1;
            justify-content: center;
        }
        .preview-members {
            padding: 16px;
            flex-direction: column;
            align-items: stretch;
        }
        .preview-member {
            width: 100%;
        }
        .status-bar {
            flex-direction: column;
            align-items: flex-start;
        }
        .form-helper {
            width: 100%;
            justify-content: center;
        }
        .project-info-meta {
            flex-direction: column;
            gap: 6px;
        }
    }

    /* Dark Mode Support */
    html[data-pms-theme="dark"] .project-members-add-page {
        background: linear-gradient(145deg, #070B1A, #0F1530);
    }

    html[data-pms-theme="dark"] .breadcrumb,
    html[data-pms-theme="dark"] .header-card,
    html[data-pms-theme="dark"] .content-card,
    html[data-pms-theme="dark"] .preview-card,
    html[data-pms-theme="dark"] .status-bar,
    html[data-pms-theme="dark"] .nav-tabs-wrapper {
        background: #0F1530;
        border-color: rgba(79, 131, 255, .18);
    }

    html[data-pms-theme="dark"] .header-card h1,
    html[data-pms-theme="dark"] .form-title h4,
    html[data-pms-theme="dark"] .project-info-name,
    html[data-pms-theme="dark"] .member-name {
        color: #ffffff;
    }

    html[data-pms-theme="dark"] .form-control,
    html[data-pms-theme="dark"] .form-select {
        background: #141B3D;
        color: #ffffff;
        border-color: rgba(79, 131, 255, .18);
    }

    html[data-pms-theme="dark"] .project-info-card,
    html[data-pms-theme="dark"] .preview-member,
    html[data-pms-theme="dark"] .form-helper {
        background: #141B3D;
        border-color: rgba(79, 131, 255, .1);
    }

    html[data-pms-theme="dark"] .nav-link {
        color: #EEF1FB;
    }

    html[data-pms-theme="dark"] .nav-link:hover {
        background: rgba(79, 131, 255, .1);
        color: #60A5FA;
    }

    html[data-pms-theme="dark"] .nav-link.active {
        background: linear-gradient(145deg, #2F6BFF, #4F83FF);
        color: white;
    }

    html[data-pms-theme="dark"] .form-header,
    html[data-pms-theme="dark"] .preview-header {
        background: #141B3D;
        border-color: rgba(79, 131, 255, .16);
    }

    html[data-pms-theme="dark"] .form-footer {
        background: #141B3D;
        border-color: rgba(79, 131, 255, .16);
    }

    html[data-pms-theme="dark"] .input-group-text {
        background: #141B3D;
        border-color: rgba(79, 131, 255, .18);
        color: #60A5FA;
    }

    html[data-pms-theme="dark"] .member-avatar {
        background: rgba(79, 131, 255, .15);
        color: #60A5FA;
    }
</style>

@push('scripts')
<script>
    document.getElementById('toggle-more').addEventListener('click', function(e) {
        e.preventDefault();
        const moreTabs = document.getElementById('more-tabs');
        if (moreTabs.classList.contains('d-none')) {
            moreTabs.classList.remove('d-none');
            this.innerHTML = '<i class="fas fa-ellipsis-h"></i> Less <i class="fas fa-chevron-up"></i>';
        } else {
            moreTabs.classList.add('d-none');
            this.innerHTML = '<i class="fas fa-ellipsis-h"></i> More <i class="fas fa-chevron-down"></i>';
        }
    });
</script>
@endpush
@endsection

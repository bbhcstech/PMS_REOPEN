@extends('admin.layout.app')

@section('title', 'Company Profile Settings')

@push('styles')
<style>
    .company-profile-page {
        min-height: calc(100vh - 100px);
        padding: 2rem 1.75rem;
        background: linear-gradient(135deg, #F8FAFC 0%, #EEF2FF 50%, #F8FAFC 100%);
        color: #0F172A;
    }

    .company-profile-shell {
        position: relative;
        max-width: 1400px;
        margin: 0 auto;
    }

    /* Ambient Orbs */
    .ambient-orb {
        position: absolute;
        border-radius: 50%;
        filter: blur(130px);
        opacity: 0.35;
        pointer-events: none;
        z-index: 1;
    }

    .orb-1 {
        top: -100px;
        right: -100px;
        width: 500px;
        height: 500px;
        background: radial-gradient(circle, rgba(79, 131, 255, 0.12) 0%, transparent 70%);
        animation: orbFloat 20s ease-in-out infinite;
    }

    .orb-2 {
        bottom: -100px;
        left: -100px;
        width: 450px;
        height: 450px;
        background: radial-gradient(circle, rgba(47, 107, 255, 0.1) 0%, transparent 70%);
        animation: orbFloat 25s ease-in-out infinite reverse;
    }

    @keyframes orbFloat {
        0%, 100% { transform: translate(0, 0) scale(1); }
        33% { transform: translate(40px, -30px) scale(1.05); }
        66% { transform: translate(-30px, 40px) scale(0.95); }
    }

    .content-wrapper {
        position: relative;
        z-index: 10;
    }

    /* ===== BREADCRUMB ===== */
    .breadcrumb-custom {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 0.85rem;
        font-weight: 600;
        color: #64748b;
        margin-bottom: 12px;
    }

    .breadcrumb-custom a {
        color: #2F6BFF;
        text-decoration: none;
        transition: color 0.2s ease;
    }

    .breadcrumb-custom a:hover {
        color: #1E4FCC;
    }

    /* ===== HEADER CARD ===== */
    .branches-header {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(20px);
        border-radius: 28px;
        padding: 1.75rem 2.25rem;
        margin-bottom: 2rem;
        border: 1px solid rgba(47, 107, 255, 0.15);
        box-shadow: 0 10px 30px -10px rgba(47, 107, 255, 0.08);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 1rem;
        animation: slideDown 0.5s cubic-bezier(0.16, 1, 0.3, 1);
    }

    @keyframes slideDown {
        from { opacity: 0; transform: translateY(-20px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .header-left-box {
        display: flex;
        align-items: center;
        gap: 1.25rem;
    }

    .header-icon-badge {
        width: 58px;
        height: 58px;
        border-radius: 20px;
        background: linear-gradient(145deg, #4F83FF, #2F6BFF);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.6rem;
        box-shadow: 0 8px 20px -4px rgba(47, 107, 255, 0.35);
        flex-shrink: 0;
    }

    .header-title h1 {
        font-size: 1.95rem;
        font-weight: 800;
        background: linear-gradient(135deg, #0F172A, #2F6BFF, #10b981);
        -webkit-background-clip: text;
        background-clip: text;
        color: transparent;
        margin: 0 0 0.2rem 0;
        letter-spacing: -0.03em;
    }

    .header-title p {
        color: #64748b;
        font-size: 0.9rem;
        font-weight: 500;
        margin: 0;
    }

    .badge-live-pulse {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 0.55rem 1.3rem;
        border-radius: 40px;
        background: linear-gradient(145deg, #EEF2FF, #E0E7FF);
        color: #065f46;
        font-size: 0.78rem;
        font-weight: 800;
        border: 1px solid rgba(47, 107, 255, 0.25);
        box-shadow: 0 4px 12px rgba(47, 107, 255, 0.12);
    }

    .badge-live-pulse::before {
        content: '';
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background-color: #10b981;
        box-shadow: 0 0 0 0 rgba(47, 107, 255, 0.7);
        animation: pulseGlowGreen 2s infinite;
    }

    @keyframes pulseGlowGreen {
        0% { box-shadow: 0 0 0 0 rgba(47, 107, 255, 0.7); }
        70% { box-shadow: 0 0 0 8px rgba(47, 107, 255, 0); }
        100% { box-shadow: 0 0 0 0 rgba(47, 107, 255, 0); }
    }

    /* ===== HERO BANNER ===== */
    .company-hero-banner {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(20px);
        border-radius: 28px;
        padding: 1.75rem 2.25rem;
        margin-bottom: 2rem;
        border: 1px solid rgba(47, 107, 255, 0.15);
        box-shadow: 0 10px 30px -10px rgba(47, 107, 255, 0.08);
        position: relative;
        overflow: hidden;
    }

    .company-logo-wrapper {
        position: relative;
        width: 100px;
        height: 100px;
        border-radius: 22px;
        background: #ffffff;
        box-shadow: 0 10px 25px -5px rgba(47, 107, 255, 0.25);
        padding: 8px;
        border: 1px solid rgba(47, 107, 255, 0.2);
        transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    }

    .company-logo-wrapper:hover {
        transform: scale(1.04);
        border-color: #60A5FA;
    }

    .company-logo-img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        border-radius: 14px;
    }

    /* ===== FORM CARD & INPUTS ===== */
    .address-card-elevated {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(20px);
        border-radius: 28px;
        border: 1px solid rgba(47, 107, 255, 0.15);
        box-shadow: 0 10px 30px -10px rgba(47, 107, 255, 0.08);
        overflow: hidden;
    }

    .card-header-custom {
        padding: 1.5rem 2.25rem;
        border-bottom: 1px solid rgba(47, 107, 255, 0.12);
        display: flex;
        align-items: center;
        gap: 1rem;
        background: transparent;
    }

    .card-header-avatar {
        width: 48px;
        height: 48px;
        border-radius: 16px;
        background: linear-gradient(145deg, #EEF2FF, #E0E7FF);
        color: #2F6BFF;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.35rem;
        flex-shrink: 0;
    }

    .section-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.4rem 1rem;
        border-radius: 40px;
        background: #EEF2FF;
        color: #2F6BFF;
        font-weight: 800;
        font-size: 0.82rem;
        letter-spacing: 0.03em;
        border: 1px solid rgba(47, 107, 255, 0.2);
        margin-bottom: 1.25rem;
    }

    .form-label-custom {
        font-size: 0.88rem;
        font-weight: 700;
        color: #0F172A;
        margin-bottom: 8px;
        display: flex;
        align-items: center;
        gap: 4px;
    }

    .input-group-custom {
        border-radius: 16px;
        border: 1px solid rgba(47, 107, 255, 0.2);
        background-color: #fafefb;
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        overflow: hidden;
    }

    .input-group-custom:focus-within {
        border-color: #60A5FA;
        background-color: #ffffff;
        box-shadow: 0 0 0 4px rgba(79, 131, 255, 0.15);
        transform: translateY(-1px);
    }

    .input-group-custom .input-group-text {
        background-color: transparent;
        border: none;
        color: #2F6BFF;
        padding-left: 18px;
        padding-right: 12px;
        font-size: 1.1rem;
    }

    .input-group-custom .form-control {
        border: none;
        background-color: transparent;
        font-size: 0.92rem;
        font-weight: 600;
        color: #0F172A;
        padding-right: 18px;
        height: 50px;
    }

    .input-group-custom .form-control:focus {
        box-shadow: none;
        background-color: transparent;
    }

    .logo-upload-dropzone {
        border: 2px dashed rgba(47, 107, 255, 0.35);
        background-color: rgba(47, 107, 255, 0.02);
        border-radius: 20px;
        padding: 28px;
        text-align: center;
        transition: all 0.3s ease;
        cursor: pointer;
    }

    .logo-upload-dropzone:hover, .logo-upload-dropzone.dragover {
        border-color: #2F6BFF;
        background-color: rgba(47, 107, 255, 0.08);
        transform: translateY(-2px);
    }

    .upload-icon-box {
        width: 64px;
        height: 64px;
        border-radius: 20px;
        background: linear-gradient(145deg, #EEF2FF, #E0E7FF);
        color: #2F6BFF;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.6rem;
        margin: 0 auto;
        box-shadow: 0 6px 16px -4px rgba(47, 107, 255, 0.25);
    }

    .btn-save-address {
        height: 50px;
        border-radius: 40px;
        font-weight: 700;
        font-size: 0.95rem;
        padding: 0 32px;
        background: linear-gradient(145deg, #4F83FF, #2F6BFF);
        color: white !important;
        border: none;
        box-shadow: 0 6px 20px -4px rgba(47, 107, 255, 0.35);
        transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        cursor: pointer;
    }

    .btn-save-address:hover {
        transform: translateY(-2px) scale(1.02);
        box-shadow: 0 10px 28px -4px rgba(47, 107, 255, 0.45);
        color: white !important;
    }

    .req-asterisk {
        color: #2F6BFF;
        font-weight: 800;
    }

    /* Phone and Country Code Combo */
    .phone-combo-group {
        display: flex;
        align-items: stretch;
    }

    .phone-combo-group .country-code-wrapper {
        min-width: 140px;
        max-width: 155px;
        flex-shrink: 0;
        border-right: 1px solid rgba(47, 107, 255, 0.2);
    }

    .phone-combo-group .country-code-select {
        height: 50px !important;
        border: none !important;
        background-color: transparent !important;
        font-weight: 700;
        color: #0F172A;
        font-size: 0.92rem;
        cursor: pointer;
    }

    .country-code-select-dropdown {
        min-width: 320px !important;
        max-width: 420px !important;
    }

    .phone-combo-group .select2-container--bootstrap-5 .select2-selection,
    .phone-combo-group .select2-container--default .select2-selection--single {
        height: 50px !important;
        border: none !important;
        border-radius: 0 !important;
        background: transparent !important;
        display: flex !important;
        align-items: center !important;
        padding: 0 10px !important;
        box-shadow: none !important;
    }

    .phone-combo-group .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 50px !important;
        font-weight: 700;
        color: #0F172A;
        font-size: 0.92rem;
        padding-left: 0 !important;
    }

    .phone-combo-group .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 50px !important;
        right: 8px !important;
    }

    .select2-dropdown {
        border: 1px solid rgba(47, 107, 255, 0.25) !important;
        border-radius: 16px !important;
        box-shadow: 0 14px 34px rgba(15, 23, 42, 0.12) !important;
        overflow: hidden !important;
        z-index: 1070 !important;
        background: #ffffff !important;
    }

    .select2-search--dropdown .select2-search__field {
        border-radius: 10px !important;
        border: 1px solid rgba(47, 107, 255, 0.3) !important;
        padding: 8px 12px !important;
        font-size: 0.88rem;
    }

    .select2-results__option--highlighted[aria-selected] {
        background-color: #EEF2FF !important;
        color: #065f46 !important;
    }

    .validation-feedback-pill {
        display: none;
        align-items: center;
        gap: 5px;
        font-size: 0.78rem;
        font-weight: 600;
        color: #dc2626;
        margin-top: 5px;
    }

    .validation-feedback-pill.is-visible {
        display: flex;
    }

    /* Own both foreground and background colors so shared text utilities cannot
       leave a light notice/card with white text when the theme changes. */
    .company-profile-page {
        --cp-background: #f8fafc;
        --cp-surface: #ffffff;
        --cp-field: #f1f5f9;
        --cp-text: #0f172a;
        --cp-muted: #475569;
        --cp-border: #cbd5e1;
        --cp-accent-bg: #e8f0ff;
        --cp-accent-text: #1e3a8a;
        --cp-success-bg: #ecfdf5;
        --cp-success-text: #065f46;
        --cp-danger-bg: #fef2f2;
        --cp-danger-text: #991b1b;
    }

    :is(html[data-pms-theme="dark"], html[data-theme="dark"], html[data-bs-theme="dark"], body.dark-mode) .company-profile-page {
        --cp-background: #070b1a;
        --cp-surface: #0f1530;
        --cp-field: #141b3d;
        --cp-text: #eef1fb;
        --cp-muted: #bbc5dd;
        --cp-border: #3a4765;
        --cp-accent-bg: #172b50;
        --cp-accent-text: #bfdbfe;
        --cp-success-bg: #12382e;
        --cp-success-text: #a7f3d0;
        --cp-danger-bg: #421f2b;
        --cp-danger-text: #fecaca;
    }

    html body .company-profile-page {
        background: var(--cp-background) !important;
        color: var(--cp-text) !important;
    }
    html body .company-profile-page :is(.company-hero-banner, .address-card-elevated, .company-logo-wrapper, .modal-content) {
        background: var(--cp-surface) !important;
        border-color: var(--cp-border) !important;
    }
    html body .company-profile-page :is(h3, h5, h6, .form-label-custom, .modal-body .text-dark) {
        color: var(--cp-text) !important;
        -webkit-text-fill-color: currentColor !important;
    }
    html body .company-profile-page :is(.text-muted, .breadcrumb-custom, #liveCompanyEmail, #liveCompanyPhone, #liveCompanyLocation) {
        color: var(--cp-muted) !important;
        -webkit-text-fill-color: currentColor !important;
    }
    html body .company-profile-page :is(.pms-readonly-notice, .section-badge, .card-header-avatar, .upload-icon-box, #liveCompanyWebsiteBtn, #currentLogoBadge, #fileSelectedBadge) {
        background: var(--cp-accent-bg) !important;
        color: var(--cp-accent-text) !important;
        -webkit-text-fill-color: currentColor !important;
    }
    html body .company-profile-page .pms-readonly-notice :is(strong, span, i) {
        color: var(--cp-accent-text) !important;
        -webkit-text-fill-color: currentColor !important;
    }
    html body .company-profile-page :is(.section-badge, .card-header-avatar, .upload-icon-box, #liveCompanyWebsiteBtn, #currentLogoBadge, #fileSelectedBadge) :is(span, i) {
        color: inherit !important;
        -webkit-text-fill-color: currentColor !important;
    }
    html body .company-profile-page :is(.input-group-custom, .input-group-custom .form-control, .phone-combo-group .country-code-select, .pms-readonly-status, .modal-footer, .modal-footer [data-bs-dismiss="modal"]) {
        background: var(--cp-field) !important;
        color: var(--cp-text) !important;
        border-color: var(--cp-border) !important;
        -webkit-text-fill-color: currentColor !important;
        opacity: 1;
    }
    html body .company-profile-page .form-control::placeholder {
        color: var(--cp-muted) !important;
        -webkit-text-fill-color: currentColor !important;
        opacity: 1;
    }
    html body .company-profile-page :is(.breadcrumb-custom a, .input-group-text, .req-asterisk, .text-primary) {
        color: var(--cp-accent-text) !important;
        -webkit-text-fill-color: currentColor !important;
    }
    html body .company-profile-page :is(.text-danger, .validation-feedback-pill) {
        color: var(--cp-danger-text) !important;
        -webkit-text-fill-color: currentColor !important;
    }
    html body .company-profile-page .text-success {
        color: var(--cp-success-text) !important;
        -webkit-text-fill-color: currentColor !important;
    }
    html body .company-profile-page :is(.alert-danger, .modal-header, #btnOpenResetModal) {
        background: var(--cp-danger-bg) !important;
        color: var(--cp-danger-text) !important;
    }
    html body .company-profile-page .alert-success {
        background: var(--cp-success-bg) !important;
        color: var(--cp-success-text) !important;
    }
    html body .company-profile-page :is(.alert-success, .alert-danger) :is(div, i) {
        color: inherit !important;
        -webkit-text-fill-color: currentColor !important;
    }
    html body .company-profile-page #phoneDigitCounter.badge {
        background: var(--cp-accent-bg) !important;
        color: var(--cp-accent-text) !important;
        -webkit-text-fill-color: currentColor !important;
    }
    html body .company-profile-page #phoneDigitCounter.badge:has(.text-success) {
        background: var(--cp-success-bg) !important;
        color: var(--cp-success-text) !important;
    }
    html body .company-profile-page #phoneDigitCounter.badge:has(.text-danger) {
        background: var(--cp-danger-bg) !important;
        color: var(--cp-danger-text) !important;
    }
    html body .company-profile-page #phoneDigitCounter :is(span, i) {
        color: inherit !important;
        -webkit-text-fill-color: currentColor !important;
    }
    html body .company-profile-page #btnConfirmReset {
        background: #b91c1c !important;
        color: #ffffff !important;
        -webkit-text-fill-color: currentColor !important;
    }
    html body .company-profile-page #fileSelectedBadge.d-none {
        display: none !important;
    }

    @media (max-width: 768px) {
        .company-profile-page {
            padding: 1.25rem 1rem;
        }
    }
</style>
@endpush

@section('content')
<div class="pms-settings-page company-profile-page">
    <div class="company-profile-shell">
        <div class="ambient-orb orb-1"></div>
        <div class="ambient-orb orb-2"></div>

        <div class="content-wrapper">
            <!-- Breadcrumbs -->
            <div class="breadcrumb-custom">
                <i class="fas fa-building"></i>
                <a href="{{ route('admin.settings.index') }}">Admin</a>
                <span>/</span>
                <a href="{{ route('admin.settings.index') }}">Settings</a>
                <span>/</span>
                <span>Company Profile</span>
            </div>

            <!-- Alert Notifications -->
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show d-flex align-items-center mb-4 shadow-sm rounded-4 border-0" style="background: rgba(220, 252, 231, 0.95); color: #065f46; border-left: 5px solid #10b981 !important;" role="alert">
                    <i class="fas fa-check-circle fs-4 me-2"></i>
                    <div>{{ session('success') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center mb-4 shadow-sm rounded-4 border-0" style="background: rgba(254, 226, 226, 0.95); color: #991b1b; border-left: 5px solid #ef4444 !important;" role="alert">
                    <i class="fas fa-exclamation-triangle fs-4 me-2"></i>
                    <div>{{ session('error') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <!-- Live Interactive Preview Hero Banner -->
            <div class="company-hero-banner">
                <div class="row align-items-center g-4">
                    <div class="col-auto">
                        <div class="company-logo-wrapper">
                            @php
                                $hasLogo = !empty($company->company_logo) && file_exists(public_path($company->company_logo));
                                $logoPath = $hasLogo ? asset($company->company_logo) : asset('admin/assets/img/favicon/favicon.ico');
                            @endphp
                            <img id="liveBannerLogo" src="{{ $logoPath }}" alt="Company Logo" class="company-logo-img">
                        </div>
                    </div>
                    <div class="col">
                        <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                            <h3 class="fw-bold mb-0" style="color: #0F172A; font-size: 1.8rem;" id="liveCompanyName">
                                {{ $company->company_name ?? 'Your Company Name' }}
                            </h3>
                        </div>
                        <div class="d-flex align-items-center gap-3 text-muted flex-wrap small">
                            <span id="liveCompanyEmail" class="d-flex align-items-center gap-1.5 fw-semibold" style="color: #4b5563;">
                                <i class="fas fa-envelope text-success"></i> {{ $company->company_email ?? 'email@company.com' }}
                            </span>
                            <span class="text-muted">•</span>
                            <span id="liveCompanyPhone" class="d-flex align-items-center gap-1.5 fw-semibold" style="color: #4b5563;">
                                <i class="fas fa-phone-alt text-success"></i> {{ $company->company_phone ?? '+91 98765 43210' }}
                            </span>
                            <span class="text-muted">•</span>
                            <span id="liveCompanyLocation" class="d-flex align-items-center gap-1.5 fw-semibold" style="color: #4b5563;">
                                <i class="fas fa-map-marker-alt text-success"></i> {{ $company->company_location ?? 'Location not specified' }}
                            </span>
                        </div>
                    </div>
                    @if($company && $company->company_website)
                    <div class="col-md-auto text-end">
                        <a href="{{ $company->company_website }}" target="_blank" id="liveCompanyWebsiteBtn" class="btn btn-sm rounded-pill px-3.5 py-2 fw-bold text-decoration-none" style="background: #EEF2FF; color: #2F6BFF; border: 1px solid rgba(47, 107, 255, 0.25);">
                            <i class="fas fa-external-link-alt me-1"></i> Visit Website
                        </a>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Main Settings Form Card -->
            <div class="address-card-elevated">
                <div class="card-header-custom">
                    <div class="card-header-avatar shadow-sm">
                        <i class="fas fa-id-card"></i>
                    </div>
                    <div>
                        <h5 class="mb-0 fw-bold fs-5" style="color: #0F172A;">Company Profile & Branding Details</h5>
                        <small class="text-muted">Upload organization logo and update official records</small>
                    </div>
                </div>

                <div class="p-4 p-md-5">
                    <form method="POST" action="{{ route('settings.company.store') }}" enctype="multipart/form-data" id="companyProfileForm">
                        @csrf

                        @if($company && $company->id)
                            <input type="hidden" name="id" value="{{ $company->id }}">
                        @endif

                        @if($isSettingsReadOnly)
                            <div class="alert pms-readonly-notice d-flex align-items-center mb-4 rounded-3 border-0 shadow-sm" style="border-left: 4px solid #3b82f6 !important; padding: 14px 18px;">
                                <i class="fas fa-eye me-3 fs-3 text-primary"></i>
                                <div>
                                    <strong class="d-block text-primary fw-bold" style="font-size: 14px;">View-Only Mode</strong>
                                    <span style="font-size: 13px;">You are viewing company profile settings in read-only mode. Only Administrators have permission to modify or update company settings.</span>
                                </div>
                            </div>
                        @endif

                        <!-- Section 1: Company Logo Upload -->
                        <div class="section-badge">
                            <i class="fas fa-image"></i> Company Logo & Active Branding
                        </div>

                        <div class="mb-5">
                            <label for="company_logo_input" class="logo-upload-dropzone d-block w-100 mb-0" id="logoDropzone" @if($isSettingsReadOnly) style="pointer-events: none; cursor: default;" @endif>
                                <input type="file" name="company_logo" id="company_logo_input" class="d-none" accept="image/png, image/jpeg, image/gif, image/svg+xml, image/webp" onchange="previewLogo(this)" @if($isSettingsReadOnly) disabled @endif>
                                
                                <div class="d-flex flex-column align-items-center gap-2">
                                    <div class="upload-icon-box shadow-sm">
                                        <i class="fas {{ $isSettingsReadOnly ? 'fa-shield-alt text-primary' : 'fa-cloud-upload-alt text-success' }} fs-2"></i>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold mb-1" style="color: #0F172A;">{{ $isSettingsReadOnly ? 'Company Logo (Admin Managed)' : 'Click to upload company logo or drag & drop' }}</h6>
                                        <p class="text-muted small mb-0">{{ $isSettingsReadOnly ? 'Official company logo asset' : 'Supported formats: PNG, JPG, GIF, SVG, or WEBP (Max 3MB)' }}</p>
                                    </div>
                                    
                                    @if($hasLogo)
                                        <div id="currentLogoBadge" class="badge rounded-pill mt-2 px-3 py-1.5" style="background: linear-gradient(145deg, #EEF2FF, #E0E7FF); color: #065f46; border: 1px solid rgba(47, 107, 255, 0.25);">
                                            <i class="fas fa-check-circle me-1" style="color: #2F6BFF;"></i> Logo is currently set {{ $isSettingsReadOnly ? '' : '(Click to change)' }}
                                        </div>
                                    @endif

                                    <div id="fileSelectedBadge" class="badge rounded-pill mt-2 d-none px-3 py-1.5" style="background: linear-gradient(145deg, #EEF2FF, #E0E7FF); color: #065f46; border: 1px solid rgba(47, 107, 255, 0.25);">
                                        <i class="fas fa-check me-1" style="color: #2F6BFF;"></i> <span id="fileNameText">Image ready for update</span>
                                    </div>
                                </div>
                            </label>
                            @error('company_logo')
                                <div class="text-danger small mt-2"><i class="fas fa-exclamation-circle me-1"></i>{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Section 2: Company Details -->
                        <div class="section-badge">
                            <i class="fas fa-building"></i> Company Details &amp; Organization Records
                        </div>

                        <div class="row g-4">
                            <!-- Company Name -->
                            <div class="col-md-6">
                                <label class="form-label-custom">Company Name <span class="req-asterisk">*</span></label>
                                <div class="input-group input-group-custom">
                                    <span class="input-group-text"><i class="fas fa-building"></i></span>
                                    <input type="text" name="company_name" id="input_company_name" class="form-control @error('company_name') is-invalid @enderror"
                                        placeholder="Enter company name"
                                        value="{{ old('company_name', $company->company_name ?? '') }}"
                                        {{ $isSettingsReadOnly ? 'readonly' : 'required' }}>
                                </div>
                                @error('company_name')
                                    <div class="text-danger small mt-1"><i class="fas fa-exclamation-circle me-1"></i>{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Company Email -->
                            <div class="col-md-6">
                                <label class="form-label-custom">Company Email <span class="req-asterisk">*</span></label>
                                <div class="input-group input-group-custom @error('company_email') border-danger @enderror" id="emailGroup">
                                    <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                    <input type="email" name="company_email" id="input_company_email" class="form-control @error('company_email') is-invalid @enderror"
                                        placeholder="admin@company.com"
                                        value="{{ old('company_email', $company->company_email ?? '') }}"
                                        {{ $isSettingsReadOnly ? 'readonly' : 'required' }}>
                                </div>
                                <div id="emailValidationMsg" class="validation-feedback-pill @error('company_email') is-visible @enderror">
                                    <i class="fas fa-exclamation-circle"></i> <span id="emailValidationText">{{ $errors->first('company_email') ?: 'Please enter a valid email address (e.g. info@company.com)' }}</span>
                                </div>
                            </div>

                            <!-- Company Phone with Country Code & Digit Validation -->
                            <div class="col-md-6">
                                <label class="form-label-custom">Company Phone <span class="req-asterisk">*</span></label>
                                <div class="input-group input-group-custom phone-combo-group @if($errors->has('company_phone') || $errors->has('company_phone_number') || $errors->has('company_country_code')) border-danger @endif" id="phoneGroup">
                                    <span class="input-group-text"><i class="fas fa-phone-alt"></i></span>
                                    <div class="country-code-wrapper">
                                        <select name="company_country_code" id="company_country_code" class="form-select country-code-select" {{ $isSettingsReadOnly ? 'disabled' : 'required' }}>
                                            @php
                                                $currentSelectedDial = old('company_country_code', $selectedCountryCode ?? '+91');
                                                $currentSelectedCountry = old('company_country_name', $selectedCountry ?? 'India');
                                            @endphp
                                            @foreach($countryMap as $countryName => $meta)
                                                @php
                                                    $dialCode = $meta['dial_code'];
                                                    $iso = strtolower($meta['iso']);
                                                    $flag = 'https://flagcdn.com/w20/' . $iso . '.png';
                                                    $minD = $meta['min_digits'] ?? 10;
                                                    $maxD = $meta['max_digits'] ?? 10;
                                                    $isCurrentSelected = ($countryName === $currentSelectedCountry || (!$currentSelectedCountry && $currentSelectedDial === $dialCode));
                                                @endphp
                                                <option value="{{ $dialCode }}" data-country="{{ $countryName }}" data-flag="{{ $flag }}" data-min-digits="{{ $minD }}" data-max-digits="{{ $maxD }}" data-iso="{{ $iso }}" {{ $isCurrentSelected ? 'selected' : '' }}>
                                                    {{ $countryName }} ({{ $dialCode }}) - {{ $minD === $maxD ? $minD . ' digits' : $minD . '-' . $maxD . ' digits' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <input type="hidden" name="company_country_name" id="hidden_country_name" value="{{ old('company_country_name', $selectedCountry ?? 'India') }}">
                                    <input type="text" name="company_phone_number" id="input_company_phone"
                                        class="form-control @error('company_phone_number') is-invalid @enderror @error('company_phone') is-invalid @enderror"
                                        placeholder="98765 43210 (10 digits)"
                                        value="{{ old('company_phone_number', $phoneDigits) }}"
                                        {{ $isSettingsReadOnly ? 'readonly' : 'required' }} maxlength="18">
                                    <input type="hidden" name="company_phone" id="hidden_company_phone" value="{{ old('company_phone', $company->company_phone ?? '') }}">
                                </div>
                                <div class="d-flex align-items-center justify-content-between mt-1 px-1">
                                    <small id="phoneRuleHint" class="text-muted" style="font-size: 0.78rem; font-weight: 500;">
                                        <i class="fas fa-info-circle me-1 text-primary"></i> <span id="phoneRuleText">Required: 10 digits for India (+91)</span>
                                    </small>
                                    <small id="phoneDigitCounter" class="badge rounded-pill" style="font-size: 0.72rem; background: #EEF2FF; color: #2F6BFF; border: 1px solid rgba(47, 107, 255, 0.2); transition: all 0.2s ease;">
                                        <span id="currentDigitCount">0</span>/<span id="requiredDigitCount">10</span> digits
                                    </small>
                                </div>
                                <div id="phoneValidationMsg" class="validation-feedback-pill @if($errors->has('company_phone') || $errors->has('company_phone_number') || $errors->has('company_country_code')) is-visible @endif">
                                    <i class="fas fa-exclamation-circle"></i> <span id="phoneValidationText">{{ $errors->first('company_phone_number') ?: ($errors->first('company_phone') ?: ($errors->first('company_country_code') ?: 'Please enter a valid phone number.')) }}</span>
                                </div>
                            </div>

                            <!-- Company Website -->
                            <div class="col-md-6">
                                <label class="form-label-custom">Company Website</label>
                                <div class="input-group input-group-custom @error('company_website') border-danger @enderror" id="websiteGroup">
                                    <span class="input-group-text"><i class="fas fa-globe"></i></span>
                                    <input type="text" name="company_website" id="input_company_website" class="form-control @error('company_website') is-invalid @enderror"
                                        placeholder="https://company.com"
                                        value="{{ old('company_website', $company->company_website ?? '') }}"
                                        {{ $isSettingsReadOnly ? 'readonly' : '' }}>
                                </div>
                                <div id="websiteValidationMsg" class="validation-feedback-pill @error('company_website') is-visible @enderror">
                                    <i class="fas fa-exclamation-circle"></i> <span id="websiteValidationText">{{ $errors->first('company_website') ?: 'Please enter a valid website URL (e.g. https://company.com)' }}</span>
                                </div>
                            </div>

                            <!-- Company Location -->
                            <div class="col-md-12">
                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-1">
                                    <label class="form-label-custom mb-0">Company Location / Address</label>
                                    @if(!$isSettingsReadOnly)
                                        <button type="button" id="btnDetectOfficeLocation" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1 fw-semibold">
                                            <i class="fas fa-location-crosshairs me-1"></i>Use Current Office Location
                                        </button>
                                    @endif
                                </div>
                                <div class="input-group input-group-custom">
                                    <span class="input-group-text"><i class="fas fa-map-marker-alt"></i></span>
                                    <input type="text" name="company_location" id="input_company_location" class="form-control @error('company_location') is-invalid @enderror"
                                        placeholder="Enter physical location or office address (e.g. 100 Main St, New York, NY)"
                                        value="{{ old('company_location', $company->company_location ?? '') }}"
                                        {{ $isSettingsReadOnly ? 'readonly' : '' }}>
                                </div>
                                @if(!$isSettingsReadOnly)
                                    <small class="text-muted d-block mt-1">
                                        <i class="fas fa-magic text-primary me-1"></i>
                                        Entering your company address automatically fills Office Latitude &amp; Longitude below.
                                    </small>
                                @endif
                                @error('company_location')
                                    <div class="text-danger small mt-1"><i class="fas fa-exclamation-circle me-1"></i>{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Office Latitude -->
                            <div class="col-md-6">
                                <label class="form-label-custom">Office Latitude</label>
                                <div id="latitudeGroup" class="input-group input-group-custom @error('company_latitude') border-danger @enderror">
                                    <span class="input-group-text"><i class="fas fa-compass"></i></span>
                                    <input type="number" step="any" min="-90" max="90" name="company_latitude" id="input_company_latitude"
                                        class="form-control @error('company_latitude') is-invalid @enderror"
                                        placeholder="e.g. 22.572646"
                                        value="{{ old('company_latitude', $company->company_latitude ?? '') }}"
                                        {{ $isSettingsReadOnly ? 'readonly' : '' }}>
                                </div>
                                <div id="latitudeValidationMsg" class="validation-feedback-pill @error('company_latitude') is-visible @enderror">
                                    <i class="fas fa-exclamation-circle"></i> <span id="latitudeValidationText">{{ $errors->first('company_latitude') ?: 'Office latitude must be between -90 and 90.' }}</span>
                                </div>
                            </div>

                            <!-- Office Longitude -->
                            <div class="col-md-6">
                                <label class="form-label-custom">Office Longitude</label>
                                <div id="longitudeGroup" class="input-group input-group-custom @error('company_longitude') border-danger @enderror">
                                    <span class="input-group-text"><i class="fas fa-compass"></i></span>
                                    <input type="number" step="any" min="-180" max="180" name="company_longitude" id="input_company_longitude"
                                        class="form-control @error('company_longitude') is-invalid @enderror"
                                        placeholder="e.g. 88.363895"
                                        value="{{ old('company_longitude', $company->company_longitude ?? '') }}"
                                        {{ $isSettingsReadOnly ? 'readonly' : '' }}>
                                </div>
                                <div id="longitudeValidationMsg" class="validation-feedback-pill @error('company_longitude') is-visible @enderror">
                                    <i class="fas fa-exclamation-circle"></i> <span id="longitudeValidationText">{{ $errors->first('company_longitude') ?: 'Office longitude must be between -180 and 180.' }}</span>
                                </div>
                            </div>

                            <div class="col-md-12 mt-1">
                                <small id="officeCoordsStatus" class="text-muted d-block">
                                    <i class="fas fa-shield-alt text-primary me-1"></i>
                                    Employees, HR, Managers, and staff must be within <strong>{{ \App\Services\OfficeGeofence::radiusMeters() }} meters</strong> of these office coordinates to clock in (configurable in Attendance Settings), unless assigned <strong>Work From Home</strong>.
                                </small>
                            </div>
                        </div>

                        <!-- Form Action Buttons -->
                        <div class="mt-5 pt-4 border-top d-flex align-items-center justify-content-between flex-wrap gap-2">
                            @if($isSettingsReadOnly)
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge pms-readonly-status rounded-pill px-3.5 py-2 fw-bold" style="background: #f1f5f9; color: #64748b; font-size: 13px; border: 1px solid #cbd5e1;">
                                        <i class="fas fa-lock me-1.5 text-muted"></i> Read-Only (Admin Managed)
                                    </span>
                                </div>
                            @else
                                <div class="d-flex align-items-center gap-2">
                                    <button type="submit" class="btn-save-address">
                                        <i class="fas fa-save me-1.5"></i> {{ ($company && $company->id) ? 'Update Settings' : 'Save Settings' }}
                                    </button>
                                </div>

                                <button type="button" id="btnOpenResetModal" class="btn rounded-pill px-3.5 py-2 fw-bold" style="background: #fef2f2; color: #b91c1c; border: 1px solid rgba(220, 38, 38, 0.25);" data-bs-toggle="modal" data-bs-target="#deleteModal">
                                    <i class="fas fa-trash-alt me-1"></i> Reset Settings
                                </button>
                            @endif
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Reset Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
           <form method="POST" action="{{ route('settings.company.destroy') }}" id="resetSettingsForm">
                @csrf
                @method('DELETE')

                <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                    <div class="modal-header border-bottom py-3 px-4" style="background: #fef2f2;">
                        <h5 class="modal-title fw-bold text-danger d-flex align-items-center" id="deleteModalLabel">
                            <i class="fas fa-exclamation-triangle me-2 fs-4"></i>Confirm Reset Settings
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <p class="mb-2 text-dark fw-semibold">Are you sure you want to reset all company settings?</p>
                        <p class="mb-0 text-muted small">This action will remove your uploaded company logo, reset official contact phone, website, and office address, and restore default profile details.</p>
                    </div>
                    <div class="modal-footer border-top p-3" style="background: #fafefb;">
                        <button type="button" class="btn rounded-pill px-3.5 fw-bold" style="background: #f1f5f9; color: #475569;" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" id="btnConfirmReset" class="btn btn-danger rounded-pill px-4 fw-bold">
                            <i class="fas fa-trash-alt me-1.5"></i> Yes, Reset Settings
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Format Select2 country code options with flag, country name, dial code, and digit badge
    function formatCountryCodeOption(state) {
        if (!state.id) return state.text;
        const el = state.element;
        const flag = (el ? $(el).data("flag") : null) || 'https://flagcdn.com/w20/in.png';
        const country = (el ? $(el).data("country") : null) || state.text;
        const code = state.id;
        const minDigits = el ? $(el).data("min-digits") : null;
        const maxDigits = el ? $(el).data("max-digits") : null;
        const digitBadge = minDigits ? ('<span class="badge bg-light text-secondary ms-auto" style="font-size: 0.72rem; border: 1px solid #e2e8f0; font-weight: 600;">' + (minDigits === maxDigits ? minDigits + ' digits' : minDigits + '-' + maxDigits + ' digits') + '</span>') : '';

        return $('<div class="d-flex align-items-center justify-content-between py-1 w-100" style="gap: 8px;"><span><img src="' + flag + '" width="20" height="14" style="object-fit: cover; border-radius: 2px; margin-right: 8px; vertical-align: middle; box-shadow: 0 1px 3px rgba(0,0,0,0.1);"/> ' + country + ' <strong style="color: #2F6BFF;">(' + code + ')</strong></span>' + digitBadge + '</div>');
    }

    function formatCountryCodeSelection(state) {
        if (!state.id) return state.text;
        let el = state.element || document.querySelector('#company_country_code option:checked');
        let flag = (el ? $(el).data("flag") : null);
        if (!flag) {
            const opt = $('#company_country_code option[value="' + state.id + '"]');
            flag = opt.data('flag') || 'https://flagcdn.com/w20/in.png';
        }
        const code = state.id || '+91';
        return $('<span><img src="' + flag + '" width="18" height="12" style="object-fit: cover; border-radius: 2px; margin-right: 6px; vertical-align: middle; box-shadow: 0 1px 2px rgba(0,0,0,0.1);"/> <strong>' + code + '</strong></span>');
    }

    // Live logo preview function
    function previewLogo(input) {
        if (input.files && input.files[0]) {
            const file = input.files[0];
            const reader = new FileReader();
            
            reader.onload = function(e) {
                const liveLogo = document.getElementById('liveBannerLogo');
                if (liveLogo) {
                    liveLogo.src = e.target.result;
                    liveLogo.parentElement.style.animation = 'pulseGlow 1s ease';
                }

                const badge = document.getElementById('fileSelectedBadge');
                const badgeText = document.getElementById('fileNameText');
                const currentBadge = document.getElementById('currentLogoBadge');

                if (currentBadge) {
                    currentBadge.classList.add('d-none');
                }

                if (badge && badgeText) {
                    badgeText.innerText = file.name + ' (' + Math.round(file.size / 1024) + ' KB)';
                    badge.classList.remove('d-none');
                }
            }
            
            reader.readAsDataURL(file);
        }
    }

    // Drag and Drop interaction for logo dropzone
    const dropzone = document.getElementById('logoDropzone');
    const fileInput = document.getElementById('company_logo_input');

    if (dropzone && fileInput) {
        ['dragenter', 'dragover'].forEach(eventName => {
            dropzone.addEventListener(eventName, (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.add('dragover');
            }, false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropzone.addEventListener(eventName, (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.remove('dragover');
            }, false);
        });

        dropzone.addEventListener('drop', (e) => {
            const dt = e.dataTransfer;
            const files = dt.files;
            if (files && files.length > 0) {
                const dataTransfer = new DataTransfer();
                dataTransfer.items.add(files[0]);
                fileInput.files = dataTransfer.files;
                previewLogo(fileInput);
            }
        }, false);
    }

    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('companyProfileForm');
        const nameInput = document.getElementById('input_company_name');
        const emailInput = document.getElementById('input_company_email');
        const phoneInput = document.getElementById('input_company_phone');
        const countryCodeSelect = document.getElementById('company_country_code');
        const hiddenPhoneInput = document.getElementById('hidden_company_phone');
        const websiteInput = document.getElementById('input_company_website');
        const locationInput = document.getElementById('input_company_location');
        const latitudeInput = document.getElementById('input_company_latitude');
        const longitudeInput = document.getElementById('input_company_longitude');
        const detectOfficeBtn = document.getElementById('btnDetectOfficeLocation');
        const officeCoordsStatus = document.getElementById('officeCoordsStatus');

        const emailGroup = document.getElementById('emailGroup');
        const emailMsg = document.getElementById('emailValidationMsg');
        const emailText = document.getElementById('emailValidationText');

        const phoneGroup = document.getElementById('phoneGroup');
        const phoneMsg = document.getElementById('phoneValidationMsg');
        const phoneText = document.getElementById('phoneValidationText');

        const websiteGroup = document.getElementById('websiteGroup');
        const websiteMsg = document.getElementById('websiteValidationMsg');
        const websiteText = document.getElementById('websiteValidationText');

        const latitudeGroup = document.getElementById('latitudeGroup');
        const latitudeMsg = document.getElementById('latitudeValidationMsg');
        const latitudeText = document.getElementById('latitudeValidationText');

        const longitudeGroup = document.getElementById('longitudeGroup');
        const longitudeMsg = document.getElementById('longitudeValidationMsg');
        const longitudeText = document.getElementById('longitudeValidationText');

        function getSelectedCountryDigitRules() {
            const selectEl = document.getElementById('company_country_code');
            if (!selectEl) {
                return { minDigits: 10, maxDigits: 10, country: 'India', code: '+91' };
            }
            let selectedOption = null;
            if (selectEl.selectedIndex >= 0) {
                selectedOption = selectEl.options[selectEl.selectedIndex];
            }
            if (!selectedOption) {
                selectedOption = selectEl.querySelector('option[value="+91"]') || selectEl.options[0];
            }

            const minDigits = selectedOption ? (parseInt(selectedOption.getAttribute('data-min-digits')) || 10) : 10;
            const maxDigits = selectedOption ? (parseInt(selectedOption.getAttribute('data-max-digits')) || 10) : 10;
            const country = selectedOption ? (selectedOption.getAttribute('data-country') || 'India') : 'India';
            const code = selectedOption ? (selectedOption.value || '+91') : '+91';

            return { minDigits, maxDigits, country, code };
        }

        function updatePhoneInputAttributes() {
            const rules = getSelectedCountryDigitRules();
            const expectedDesc = (rules.minDigits === rules.maxDigits)
                ? `${rules.minDigits} digits`
                : `${rules.minDigits}-${rules.maxDigits} digits`;

            if (phoneInput) {
                phoneInput.placeholder = (rules.code === '+91')
                    ? '98765 43210 (10 digits)'
                    : `e.g. ${expectedDesc} for ${rules.country}`;
                phoneInput.maxLength = rules.maxDigits + 3; // allow formatting spaces/dashes
            }

            const ruleText = document.getElementById('phoneRuleText');
            if (ruleText) {
                ruleText.textContent = `Required: ${expectedDesc} for ${rules.country} (${rules.code})`;
            }

            const reqCount = document.getElementById('requiredDigitCount');
            if (reqCount) {
                reqCount.textContent = (rules.minDigits === rules.maxDigits) ? rules.minDigits : `${rules.minDigits}-${rules.maxDigits}`;
            }

            updateDigitCounter();
        }

        function updateDigitCounter() {
            const rawDigits = phoneInput ? phoneInput.value : '';
            const digitsOnly = rawDigits.replace(/\D/g, '');
            const rules = getSelectedCountryDigitRules();
            const countEl = document.getElementById('currentDigitCount');
            const counterBadge = document.getElementById('phoneDigitCounter');

            const isValidLength = (digitsOnly.length >= rules.minDigits && digitsOnly.length <= rules.maxDigits && !/^0+$/.test(digitsOnly));
            const reqDisplay = (rules.minDigits === rules.maxDigits) ? rules.minDigits : (rules.minDigits + '-' + rules.maxDigits);

            if (counterBadge) {
                if (digitsOnly.length === 0) {
                    counterBadge.style.background = '#EEF2FF';
                    counterBadge.style.color = '#2F6BFF';
                    counterBadge.style.borderColor = 'rgba(47, 107, 255, 0.2)';
                    counterBadge.innerHTML = '<span id="currentDigitCount">0</span>/<span id="requiredDigitCount">' + reqDisplay + '</span> digits';
                } else if (isValidLength) {
                    counterBadge.style.background = '#ECFDF5';
                    counterBadge.style.color = '#059669';
                    counterBadge.style.borderColor = 'rgba(16, 185, 129, 0.3)';
                    counterBadge.innerHTML = '<i class="fas fa-check-circle me-1 text-success"></i> <span id="currentDigitCount">' + digitsOnly.length + '</span>/<span id="requiredDigitCount">' + reqDisplay + '</span> digits';
                } else {
                    counterBadge.style.background = '#FEF2F2';
                    counterBadge.style.color = '#DC2626';
                    counterBadge.style.borderColor = 'rgba(220, 38, 38, 0.3)';
                    counterBadge.innerHTML = '<i class="fas fa-info-circle me-1 text-danger"></i> <span id="currentDigitCount">' + digitsOnly.length + '</span>/<span id="requiredDigitCount">' + reqDisplay + '</span> digits';
                }
            } else if (countEl) {
                countEl.textContent = digitsOnly.length;
            }
        }

        // Initialize Select2 on Country Code
        if (window.jQuery && $('#company_country_code').length && $.fn.select2) {
            $('#company_country_code').select2({
                theme: "bootstrap-5",
                templateResult: formatCountryCodeOption,
                templateSelection: formatCountryCodeSelection,
                width: '100%',
                dropdownAutoWidth: true,
                dropdownCssClass: 'country-code-select-dropdown',
                dropdownParent: $(document.body)
            }).on('change select2:select', function () {
                const rules = getSelectedCountryDigitRules();
                const hiddenName = document.getElementById('hidden_country_name');
                if (hiddenName) {
                    hiddenName.value = rules.country;
                }
                updatePhoneInputAttributes();
                syncFullPhone();
                if (phoneInput && phoneInput.value.trim().length > 0) {
                    validatePhoneField();
                }
            });
        } else if (countryCodeSelect) {
            countryCodeSelect.addEventListener('change', function() {
                const rules = getSelectedCountryDigitRules();
                const hiddenName = document.getElementById('hidden_country_name');
                if (hiddenName) {
                    hiddenName.value = rules.country;
                }
                updatePhoneInputAttributes();
                syncFullPhone();
                if (phoneInput && phoneInput.value.trim().length > 0) {
                    validatePhoneField();
                }
            });
        }

        // Phone Sync helper
        function syncFullPhone() {
            const rules = getSelectedCountryDigitRules();
            const code = rules.code || '+91';
            const digits = (phoneInput ? phoneInput.value.trim() : '');
            if (hiddenPhoneInput) {
                hiddenPhoneInput.value = digits ? (code + ' ' + digits) : '';
            }
            const livePhone = document.getElementById('liveCompanyPhone');
            if (livePhone) {
                livePhone.innerHTML = '<i class="fas fa-phone-alt text-success"></i> ' + (digits ? (code + ' ' + digits) : '+91 98765 43210');
            }
        }

        // Validation helper functions
        function validateEmailField() {
            const val = emailInput ? emailInput.value.trim() : '';
            const emailRegex = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
            if (!val) {
                showError(emailGroup, emailMsg, emailText, 'Company email is required.');
                return false;
            } else if (!emailRegex.test(val)) {
                showError(emailGroup, emailMsg, emailText, 'Please enter a valid email address with a domain (e.g. info@company.com).');
                return false;
            } else {
                clearError(emailGroup, emailMsg);
                return true;
            }
        }

        function validatePhoneField() {
            const rawVal = phoneInput ? phoneInput.value.trim() : '';
            const digits = rawVal.replace(/\D/g, '');
            const rules = getSelectedCountryDigitRules();

            updateDigitCounter();

            if (!rawVal) {
                showError(phoneGroup, phoneMsg, phoneText, 'Company phone number is required.');
                return false;
            }

            const expectedDesc = (rules.minDigits === rules.maxDigits)
                ? `exactly ${rules.minDigits} digits`
                : `between ${rules.minDigits} and ${rules.maxDigits} digits`;

            if (digits.length === 0 || /^0+$/.test(digits)) {
                showError(phoneGroup, phoneMsg, phoneText, `Please enter a valid phone number for ${rules.country} (${rules.code}).`);
                return false;
            }

            if (digits.length < rules.minDigits || digits.length > rules.maxDigits) {
                showError(phoneGroup, phoneMsg, phoneText, `Phone number for ${rules.country} (${rules.code}) must have ${expectedDesc} (currently entered ${digits.length} digits).`);
                return false;
            } else {
                clearError(phoneGroup, phoneMsg);
                return true;
            }
        }

        function validateWebsiteField() {
            let val = websiteInput ? websiteInput.value.trim() : '';
            if (!val) {
                clearError(websiteGroup, websiteMsg);
                return true;
            }
            // Auto prepend https:// if protocol missing and domain is valid
            if (!/^https?:\/\//i.test(val) && /^([a-zA-Z0-9-]+\.)+[a-zA-Z]{2,}/i.test(val)) {
                val = 'https://' + val;
                websiteInput.value = val;
            }
            const urlRegex = /^(https?:\/\/)?([a-zA-Z0-9]([a-zA-Z0-9-]*[a-zA-Z0-9])?\.)+[a-zA-Z]{2,}(\/.*)?$/i;
            if (!urlRegex.test(val)) {
                showError(websiteGroup, websiteMsg, websiteText, 'Please enter a valid website URL (e.g. https://example.com).');
                return false;
            } else {
                clearError(websiteGroup, websiteMsg);
                return true;
            }
        }

        function showError(groupEl, msgEl, textEl, message) {
            if (groupEl) {
                groupEl.classList.add('border-danger');
            }
            if (msgEl) {
                msgEl.classList.add('is-visible');
            }
            if (textEl) {
                textEl.innerText = message;
            }
        }

        function clearError(groupEl, msgEl) {
            if (groupEl) {
                groupEl.classList.remove('border-danger');
            }
            if (msgEl) {
                msgEl.classList.remove('is-visible');
            }
        }

        function validateCoordinatePair() {
            if (!latitudeInput || !longitudeInput) {
                return true;
            }
            const rawLat = latitudeInput.value.trim();
            const rawLng = longitudeInput.value.trim();

            clearError(latitudeGroup, latitudeMsg);
            clearError(longitudeGroup, longitudeMsg);

            if (rawLat === '' && rawLng === '') {
                return true;
            }

            let valid = true;
            if (rawLat === '') {
                showError(latitudeGroup, latitudeMsg, latitudeText, 'Please enter office latitude along with longitude.');
                valid = false;
            } else {
                const latNum = Number(rawLat);
                if (!Number.isFinite(latNum) || latNum < -90 || latNum > 90) {
                    showError(latitudeGroup, latitudeMsg, latitudeText, 'Office latitude must be between -90 and 90.');
                    valid = false;
                }
            }

            if (rawLng === '') {
                showError(longitudeGroup, longitudeMsg, longitudeText, 'Please enter office longitude along with latitude.');
                valid = false;
            } else {
                const lngNum = Number(rawLng);
                if (!Number.isFinite(lngNum) || lngNum < -180 || lngNum > 180) {
                    showError(longitudeGroup, longitudeMsg, longitudeText, 'Office longitude must be between -180 and 180.');
                    valid = false;
                }
            }

            return valid;
        }

        // Live input listeners
        if (nameInput) {
            nameInput.addEventListener('input', function() {
                document.getElementById('liveCompanyName').innerText = this.value.trim() || 'Your Company Name';
            });
        }

        if (emailInput) {
            emailInput.addEventListener('input', function() {
                const liveEmail = document.getElementById('liveCompanyEmail');
                if (liveEmail) {
                    liveEmail.innerHTML = '<i class="fas fa-envelope text-success"></i> ' + (this.value.trim() || 'email@company.com');
                }
            });
            emailInput.addEventListener('blur', validateEmailField);
        }

        if (phoneInput) {
            // Auto strip country code if user pasted a number with country code like +91 9876543210
            phoneInput.addEventListener('paste', function(e) {
                setTimeout(function() {
                    let val = phoneInput.value.trim();
                    if (val.startsWith('+')) {
                        const rules = getSelectedCountryDigitRules();
                        if (val.startsWith(rules.code)) {
                            phoneInput.value = val.substring(rules.code.length).trim();
                        } else {
                            const selectEl = document.getElementById('company_country_code');
                            if (selectEl) {
                                for (let i = 0; i < selectEl.options.length; i++) {
                                    const dCode = selectEl.options[i].value;
                                    if (val.startsWith(dCode)) {
                                        $(selectEl).val(dCode).trigger('change');
                                        phoneInput.value = val.substring(dCode.length).trim();
                                        break;
                                    }
                                }
                            }
                        }
                    }
                    phoneInput.value = phoneInput.value.replace(/[^0-9\s\-()]/g, '');
                    syncFullPhone();
                    updateDigitCounter();
                    validatePhoneField();
                }, 10);
            });

            // Allow only digits, space, hyphen, parentheses
            phoneInput.addEventListener('input', function() {
                this.value = this.value.replace(/[^0-9\s\-()]/g, '');
                syncFullPhone();
                updateDigitCounter();
                if (phoneMsg && phoneMsg.classList.contains('is-visible')) {
                    validatePhoneField();
                } else {
                    const rawVal = this.value.trim();
                    const digits = rawVal.replace(/\D/g, '');
                    const rules = getSelectedCountryDigitRules();
                    if (digits.length >= rules.minDigits) {
                        validatePhoneField();
                    }
                }
            });

            phoneInput.addEventListener('blur', function() {
                if (this.value.trim().length > 0) {
                    validatePhoneField();
                }
            });
        }

        if (websiteInput) {
            websiteInput.addEventListener('input', function() {
                const liveBtn = document.getElementById('liveCompanyWebsiteBtn');
                if (liveBtn) {
                    liveBtn.href = this.value.trim() || '#';
                }
            });
            websiteInput.addEventListener('blur', validateWebsiteField);
        }

        const isReadOnlyLocation = {{ $isSettingsReadOnly ? 'true' : 'false' }};
        const geocodeEndpoint = @json(\Illuminate\Support\Facades\Route::has('settings.company.geocode') ? route('settings.company.geocode') : url('/settings/company/geocode'));
        const defaultOfficeRadius = {{ (int) \App\Services\OfficeGeofence::radiusMeters() }};
        let lastGeocodedAddress = (locationInput && latitudeInput && longitudeInput && latitudeInput.value.trim() !== '' && longitudeInput.value.trim() !== '')
            ? locationInput.value.trim()
            : '';
        let addressGeocodeTimer = null;
        let addressGeocodeController = null;
        let addressGeocodeInFlight = null;
        let suppressAutoGeocode = false;
        let pendingSubmitAfterGeocode = false;

        function setOfficeCoordsMessage(toneClass, iconClass, text) {
            if (!officeCoordsStatus) return;
            officeCoordsStatus.className = toneClass + ' d-block';
            const icon = document.createElement('i');
            icon.className = iconClass + ' me-1';
            officeCoordsStatus.replaceChildren(icon, document.createTextNode(text));
        }

        function resetDefaultCoordsStatus() {
            if (!officeCoordsStatus) return;
            officeCoordsStatus.className = 'text-muted d-block';
            officeCoordsStatus.innerHTML = '<i class="fas fa-shield-alt text-primary me-1"></i> Employees, HR, Managers, and staff must be within <strong>' + defaultOfficeRadius + ' meters</strong> of these office coordinates to clock in (configurable in Attendance Settings), unless assigned <strong>Work From Home</strong>.';
        }

        async function geocodeCompanyAddress(rawAddress) {
            if (isReadOnlyLocation || !locationInput || !latitudeInput || !longitudeInput) {
                return false;
            }

            const address = (rawAddress || '').trim();
            if (address.length < 4) {
                if (addressGeocodeController) {
                    addressGeocodeController.abort();
                    addressGeocodeController = null;
                }
                if (address === '') {
                    lastGeocodedAddress = '';
                    resetDefaultCoordsStatus();
                }
                return false;
            }

            if (address === lastGeocodedAddress && latitudeInput.value.trim() !== '' && longitudeInput.value.trim() !== '') {
                return true;
            }

            if (addressGeocodeController) {
                addressGeocodeController.abort();
            }
            addressGeocodeController = new AbortController();
            const currentController = addressGeocodeController;

            setOfficeCoordsMessage('text-primary', 'fas fa-spinner fa-spin', 'Finding latitude & longitude for this address...');

            try {
                const res = await fetch(geocodeEndpoint + '?address=' + encodeURIComponent(address), {
                    method: 'GET',
                    credentials: 'same-origin',
                    pmsBackground: true,
                    signal: currentController.signal,
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (!res.ok) {
                    throw new Error('Geocode lookup failed');
                }

                const data = await res.json();
                if (currentController.signal.aborted || locationInput.value.trim() !== address) {
                    return false;
                }

                if (data && data.found === true && data.lat !== undefined && data.lng !== undefined) {
                    const lat = Number(data.lat).toFixed(7);
                    const lng = Number(data.lng).toFixed(7);
                    latitudeInput.value = lat;
                    longitudeInput.value = lng;
                    lastGeocodedAddress = address;
                    validateCoordinatePair();
                    const matched = data.matched_address ? ' (' + data.matched_address + ')' : '';
                    setOfficeCoordsMessage('text-success', 'fas fa-check-circle', 'Auto-filled coordinates: ' + lat + ', ' + lng + matched + '. Click Update Settings to save.');
                    return true;
                }

                setOfficeCoordsMessage('text-warning', 'fas fa-exclamation-triangle', 'Could not auto-detect exact coordinates for this address. Refine with city/postal code, click "Use Current Office Location", or enter them manually.');
                return false;
            } catch (err) {
                if (err && err.name === 'AbortError') {
                    return false;
                }
                setOfficeCoordsMessage('text-muted', 'fas fa-info-circle', 'Unable to auto-fetch coordinates right now. You can enter Latitude & Longitude manually or click "Use Current Office Location".');
                return false;
            } finally {
                if (addressGeocodeController === currentController) {
                    addressGeocodeController = null;
                }
            }
        }

        function scheduleAddressGeocode(delayMs) {
            if (isReadOnlyLocation || !locationInput || suppressAutoGeocode) {
                return;
            }
            if (addressGeocodeTimer) {
                clearTimeout(addressGeocodeTimer);
                addressGeocodeTimer = null;
            }
            const currentVal = locationInput.value.trim();
            if (currentVal.length < 4) {
                if (currentVal === '') {
                    lastGeocodedAddress = '';
                    resetDefaultCoordsStatus();
                }
                return;
            }
            if (currentVal === lastGeocodedAddress && latitudeInput?.value.trim() !== '' && longitudeInput?.value.trim() !== '') {
                return;
            }
            if (delayMs <= 0) {
                addressGeocodeInFlight = geocodeCompanyAddress(currentVal);
                return;
            }
            addressGeocodeTimer = setTimeout(function() {
                addressGeocodeTimer = null;
                addressGeocodeInFlight = geocodeCompanyAddress(locationInput.value);
            }, delayMs);
        }

        if (locationInput) {
            locationInput.addEventListener('input', function() {
                const liveLoc = document.getElementById('liveCompanyLocation');
                if (liveLoc) {
                    liveLoc.innerHTML = '<i class="fas fa-map-marker-alt text-success"></i> ';
                    liveLoc.appendChild(document.createTextNode(this.value.trim() || 'Location not specified'));
                }
                scheduleAddressGeocode(550);
            });
            locationInput.addEventListener('paste', function() {
                setTimeout(function() {
                    scheduleAddressGeocode(100);
                }, 10);
            });
            locationInput.addEventListener('change', function() {
                scheduleAddressGeocode(0);
            });
            locationInput.addEventListener('blur', function() {
                scheduleAddressGeocode(0);
            });

            if (!isReadOnlyLocation && locationInput.value.trim().length >= 4 && (!latitudeInput?.value.trim() || !longitudeInput?.value.trim())) {
                scheduleAddressGeocode(0);
            }
        }

        if (latitudeInput) {
            latitudeInput.addEventListener('blur', validateCoordinatePair);
            latitudeInput.addEventListener('input', function() {
                if (latitudeMsg && latitudeMsg.classList.contains('is-visible')) {
                    validateCoordinatePair();
                }
            });
        }

        if (longitudeInput) {
            longitudeInput.addEventListener('blur', validateCoordinatePair);
            longitudeInput.addEventListener('input', function() {
                if (longitudeMsg && longitudeMsg.classList.contains('is-visible')) {
                    validateCoordinatePair();
                }
            });
        }

        if (detectOfficeBtn) {
            detectOfficeBtn.addEventListener('click', function() {
                if (!navigator.geolocation) {
                    setOfficeCoordsMessage('text-danger', 'fas fa-exclamation-triangle', 'Browser geolocation is not supported here. Enter latitude and longitude manually.');
                    return;
                }

                const originalHtml = detectOfficeBtn.innerHTML;
                detectOfficeBtn.disabled = true;
                detectOfficeBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Detecting...';

                navigator.geolocation.getCurrentPosition(function(pos) {
                    const lat = pos.coords.latitude.toFixed(7);
                    const lng = pos.coords.longitude.toFixed(7);
                    if (latitudeInput) latitudeInput.value = lat;
                    if (longitudeInput) longitudeInput.value = lng;
                    if (locationInput) lastGeocodedAddress = locationInput.value.trim();
                    validateCoordinatePair();

                    if (locationInput && !locationInput.value.trim()) {
                        fetch('https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=' + encodeURIComponent(lat) + '&lon=' + encodeURIComponent(lng), { pmsBackground: true })
                            .then(function(res) { return res.ok ? res.json() : null; })
                            .then(function(data) {
                                if (data && data.display_name && locationInput && !locationInput.value.trim()) {
                                    suppressAutoGeocode = true;
                                    locationInput.value = data.display_name.substring(0, 255);
                                    lastGeocodedAddress = locationInput.value.trim();
                                    locationInput.dispatchEvent(new Event('input'));
                                    suppressAutoGeocode = false;
                                }
                            })
                            .catch(function() {});
                    }

                    setOfficeCoordsMessage('text-success', 'fas fa-check-circle', 'Detected office coordinates: ' + lat + ', ' + lng + '. Click Save Settings to apply.');
                    detectOfficeBtn.disabled = false;
                    detectOfficeBtn.innerHTML = originalHtml;
                }, function() {
                    setOfficeCoordsMessage('text-danger', 'fas fa-exclamation-circle', 'Unable to access GPS location. Please allow location permission or enter latitude and longitude manually.');
                    detectOfficeBtn.disabled = false;
                    detectOfficeBtn.innerHTML = originalHtml;
                }, {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 0
                });
            });
        }

        // Form submission client validation
        if (form) {
            form.addEventListener('submit', function(e) {
                if (pendingSubmitAfterGeocode) {
                    pendingSubmitAfterGeocode = false;
                    return;
                }

                syncFullPhone();
                const isEmailValid = validateEmailField();
                const isPhoneValid = validatePhoneField();
                const isWebsiteValid = validateWebsiteField();
                const areCoordsValid = validateCoordinatePair();

                if (!isEmailValid || !isPhoneValid || !isWebsiteValid || !areCoordsValid) {
                    e.preventDefault();
                    if (!isEmailValid && emailInput) {
                        emailInput.focus();
                    } else if (!isPhoneValid && phoneInput) {
                        phoneInput.focus();
                    } else if (!isWebsiteValid && websiteInput) {
                        websiteInput.focus();
                    } else if (!areCoordsValid) {
                        if (latitudeMsg && latitudeMsg.classList.contains('is-visible') && latitudeInput) {
                            latitudeInput.focus();
                        } else if (longitudeInput) {
                            longitudeInput.focus();
                        }
                    }
                    return;
                }

                const pendingAddress = (!isReadOnlyLocation && locationInput) ? locationInput.value.trim() : '';
                if (pendingAddress.length >= 4 && pendingAddress !== lastGeocodedAddress) {
                    e.preventDefault();
                    if (addressGeocodeTimer) {
                        clearTimeout(addressGeocodeTimer);
                        addressGeocodeTimer = null;
                    }
                    const lookupPromise = addressGeocodeInFlight || geocodeCompanyAddress(pendingAddress);
                    Promise.race([
                        Promise.resolve(lookupPromise),
                        new Promise(function(resolve) { setTimeout(resolve, 2500); })
                    ]).finally(function() {
                        pendingSubmitAfterGeocode = true;
                        form.submit();
                    });
                }
            });
        }

        // Initial setup on load
        updatePhoneInputAttributes();
        syncFullPhone();

        // Ensure Reset Modal is attached to body and opens reliably
        const resetBtn = document.getElementById('btnOpenResetModal');
        const deleteModalEl = document.getElementById('deleteModal');

        if (deleteModalEl && deleteModalEl.parentElement !== document.body) {
            document.body.appendChild(deleteModalEl);
        }

        if (resetBtn) {
            resetBtn.addEventListener('click', function(e) {
                e.preventDefault();
                if (deleteModalEl) {
                    if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                        const modal = bootstrap.Modal.getOrCreateInstance(deleteModalEl);
                        modal.show();
                    } else if (window.jQuery && $(deleteModalEl).modal) {
                        $(deleteModalEl).modal('show');
                    } else {
                        if (confirm('Are you sure you want to reset all company settings? This action will remove your uploaded company logo and restore default profile details.')) {
                            document.getElementById('resetSettingsForm').submit();
                        }
                    }
                }
            });
        }

        const resetForm = document.getElementById('resetSettingsForm');
        if (resetForm) {
            resetForm.addEventListener('submit', function() {
                const btn = document.getElementById('btnConfirmReset');
                if (btn) {
                    btn.disabled = true;
                    btn.textContent = 'Resetting...';
                }
            });
        }
    });
</script>
@endpush

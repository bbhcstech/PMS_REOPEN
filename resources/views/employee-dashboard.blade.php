@extends('admin.layout.app')

@section('title', 'Employee Dashboard')

@section('content')
@include('partials.company-employee-total')
@php
    use Carbon\Carbon;
    use Carbon\CarbonPeriod;

    $clockInLabel = $attendance && $attendance->clock_in ? Carbon::parse($attendance->clock_in)->format('h:i A') : 'Not Clocked In';
    $clockOutLabel = $attendance && $attendance->clock_out ? Carbon::parse($attendance->clock_out)->format('h:i A') : 'Pending';
    $todayStatus = $attendance && $attendance->status ? str_replace('_', ' ', ucfirst($attendance->status)) : 'No Entry';
    $workedDurationLabel = $attendance && $attendance->clock_in && $attendance->clock_out ? $attendance->total_duration : '00:00:00';

    // Built by DashboardController from the My Attendance calendar (same records, leaves, holidays and working days).
    $weekDays = $weekDays ?? collect();
    $weekAttendance = $weekAttendance ?? ['labels' => [], 'hours' => [], 'summary' => [], 'totalHours' => 0, 'percent' => 0];
    $weeklyLabels = $weekAttendance['labels'];
    $weeklyHours = $weekAttendance['hours'];
    $attendanceSummary = array_merge(['Present' => 0, 'Absent' => 0, 'On Leave' => 0, 'Work From Home' => 0, 'Half Day' => 0], $weekAttendance['summary']);

    $taskChart = [
        max(0, (int) $pendingTasksCount),
        max(0, (int) $overdueTasksCount),
        max(0, (int) $openTasksCount - (int) $pendingTasksCount),
    ];
    $projectChart = [
        max(0, (int) $inProgressCount),
        max(0, (int) $overdueCount),
        max(0, (int) $totalProjects - (int) $inProgressCount - (int) $overdueCount),
    ];
    $resolvedTickets = $myTickets->filter(fn ($ticket) => strtolower((string) $ticket->status) === 'resolved')->count();
    $ticketChart = [max(0, (int) $openTicketsCount), max(0, (int) $resolvedTickets)];
    $weeklyTotalHours = $weekAttendance['totalHours'];
    $attendancePercent = $weekAttendance['percent'];
    $officeLatitude = $officeLatitude ?? null;
    $officeLongitude = $officeLongitude ?? null;
    $officeRadiusMeters = $officeRadiusMeters ?? \App\Services\OfficeGeofence::RADIUS_METERS;
    $officeAddress = $officeAddress ?? 'Company Office';
    $isWfhToday = $isWfhToday ?? false;
    $attendancePolicy = $attendancePolicy ?? null;
    $lateTime = $attendancePolicy?->late_time ?? '09:30:00';
    $halfDayMinutes = (int) ($attendancePolicy?->half_day_threshold_minutes ?? 510);
    $dayOffMinutes = (int) ($attendancePolicy?->day_off_threshold_minutes ?? 270);
    $formatPolicyTime = function ($time) {
        try {
            return Carbon::parse($time)->format('h:i A');
        } catch (\Throwable $e) {
            return '09:30 AM';
        }
    };
    $formatPolicyDuration = function (int $minutes) {
        $hours = intdiv($minutes, 60);
        $mins = $minutes % 60;
        return $mins > 0 ? $hours . ':' . str_pad((string) $mins, 2, '0', STR_PAD_LEFT) . ' h' : $hours . ' h';
    };
    $lateTimeLabel = $formatPolicyTime($lateTime);
    $halfDayLabel = $formatPolicyDuration($halfDayMinutes);
    $dayOffLabel = $formatPolicyDuration($dayOffMinutes);
@endphp

<style>
    :root {
        --employee-primary: #2F6BFF;
        --employee-success: #10B981;
        --employee-warning: #F59E0B;
        --employee-danger: #EF4444;
        --employee-info: #22D3EE;
        --employee-ink: #10142C;
        --employee-muted: #545D82;
        --employee-border: rgba(16, 20, 44, 0.08);
        --employee-surface: rgba(255, 255, 255, 0.94);
        --employee-shadow: 0 12px 32px rgba(16, 24, 60, 0.06);
    }

    html[data-pms-theme="dark"],
    html[data-theme="dark"] {
        --employee-primary: #2F6BFF;
        --employee-success: #10B981;
        --employee-warning: #F59E0B;
        --employee-danger: #EF4444;
        --employee-info: #22D3EE;
        --employee-ink: #EEF1FB;
        --employee-muted: #9AA3C7;
        --employee-border: rgba(238, 241, 251, 0.09);
        --employee-surface: #0F1530;
        --employee-shadow: 0 18px 45px rgba(0, 0, 0, 0.45);
    }

    .employee-dashboard {
        min-height: 100vh;
        padding: 28px;
        background:
            linear-gradient(135deg, rgba(47, 107, 255, 0.04), rgba(139, 92, 246, 0.03) 38%, rgba(34, 211, 238, 0.03)),
            #f6f7fc;
        color: var(--employee-ink);
    }

    html[data-pms-theme="dark"] .employee-dashboard,
    html[data-theme="dark"] .employee-dashboard {
        background:
            linear-gradient(135deg, rgba(47, 107, 255, 0.06), rgba(139, 92, 246, 0.04) 38%, rgba(34, 211, 238, 0.03)),
            #070B1A;
    }

    .employee-dashboard a {
        color: inherit;
    }

    .employee-hero,
    .employee-card,
    .employee-panel,
    .employee-table-card {
        background: var(--employee-surface);
        border: 1px solid var(--employee-border);
        border-radius: 18px;
        box-shadow: var(--employee-shadow);
        animation: employeeFadeUp 0.55s ease both;
    }

    .employee-hero {
        position: relative;
        overflow: hidden;
        padding: 28px;
        color: white !important;
        background:
            linear-gradient(135deg, #1E4FCC 0%, #2F6BFF 48%, #8B5CF6 100%);
    }

    .employee-hero::after {
        content: "";
        position: absolute;
        inset: auto 0 0 0;
        height: 6px;
        background: linear-gradient(90deg, #22D3EE, #2F6BFF, #8B5CF6);
    }

    .employee-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 7px 12px;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.22);
        color: white !important;
        font-size: 0.9rem;
        font-weight: 800;
    }

    .employee-title {
        margin: 16px 0 8px;
        font-size: clamp(2rem, 4vw, 3.25rem);
        color: white !important;
        font-weight: 900;
        letter-spacing: 0;
        line-height: 1.08;
    }

    .employee-subtitle,
    .employee-muted {
        color: var(--employee-muted);
    }

    .employee-hero .employee-subtitle {
        max-width: 680px;
        color: #fff !important;
        font-size: 1.12rem;
        font-weight: 800;
    }

    .employee-hero .employee-eyebrow,
    .employee-hero .employee-eyebrow i,
    .employee-hero .employee-title {
        color: white  !important;
    }

    .employee-hero .col-lg-8,
    .employee-hero .col-lg-8 *,
    .employee-hero .col-lg-8 p,
    .employee-hero .col-lg-8 span,
    .employee-hero .col-lg-8 h1 {
        color: white !important;
        font-weight: 800;
    }

    main#main .employee-dashboard .employee-hero,
    main#main .employee-dashboard .employee-hero *,
    main#main .employee-dashboard .employee-hero h1,
    main#main .employee-dashboard .employee-hero p,
    main#main .employee-dashboard .employee-hero span,
    main#main .employee-dashboard .employee-hero i,
    main#main .employee-dashboard .employee-hero div {
        color: white !important;
        -webkit-text-fill-color: white !important;
    }

    .employee-clock {
        min-width: 0;
        overflow-wrap: anywhere;
        display: grid;
        gap: 12px;
        justify-items: end;
    }

    .employee-time {
        font-size: 2rem;
        color: #fff;
        font-weight: 900;
        line-height: 1;
        font-variant-numeric: tabular-nums;
    }

    .employee-hero .employee-clock,
    .employee-hero .employee-clock div {
        color: #fff;
        font-weight: 800;
    }

    .employee-action-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        border: 0;
        border-radius: 12px;
        padding: 11px 16px;
        color: #fff;
        font-weight: 800;
        box-shadow: 0 12px 24px rgba(0, 0, 0, 0.18);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .employee-action-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 16px 30px rgba(0, 0, 0, 0.22);
    }

    .employee-action-btn.is-in {
        background: var(--employee-success);
    }

    .employee-action-btn.is-out {
        background: var(--employee-danger);
    }

    .employee-complete {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        border-radius: 12px;
        padding: 11px 16px;
        color: #fff !important;
        -webkit-text-fill-color: #fff !important;
        background: rgba(18, 166, 106, 0.92);
        border: 1px solid rgba(255, 255, 255, 0.42);
        box-shadow: 0 14px 30px rgba(18, 166, 106, 0.28);
        font-weight: 800;
    }

    .clock-requirements {
        margin-top: 12px;
        max-width: 360px;
        padding: 0;
        background: transparent;
        border: 0;
        color: #fff;
        font-size: 0.92rem;
        font-weight: 800;
    }

    .clock-status-line {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 6px;
        color: #fff;
    }

    .clock-status-line.is-error {
        color: #ff3b3b !important;
        -webkit-text-fill-color: #ff3b3b !important;
    }

    .clock-status-line:last-child {
        margin-bottom: 0;
    }

    .clock-attendance-card {
        margin-top: 14px;
        width: min(360px, 100%);
        padding: 12px;
        border-radius: 16px;
        background: rgba(255, 255, 255, 0.18);
        border: 1px solid rgba(255, 255, 255, 0.32);
        color: #fff;
    }

    .clock-attendance-card img {
        width: 100%;
        max-height: 220px;
        object-fit: cover;
        border-radius: 12px;
        border: 2px solid rgba(255, 255, 255, 0.45);
    }

    .clock-live-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
        margin-top: 12px;
    }

    .clock-live-box {
        padding: 10px;
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.16);
        color: #fff;
    }

    .clock-live-box strong {
        display: block;
        font-size: 1.05rem;
    }

    .clock-location-note {
        margin-top: 12px;
        padding: 11px 12px;
        border-radius: 12px;
        font-weight: 800;
        line-height: 1.35;
    }

    .clock-location-note {
        background: rgba(255, 255, 255, 0.16);
        border: 1px solid rgba(255, 255, 255, 0.28);
        color: #fff;
    }

    .clock-location-note span {
        display: block;
        margin-bottom: 3px;
        font-size: 0.76rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        opacity: 0.82;
    }

    .clock-policy-warning-text {
        margin: 10px 0 0;
        color: #ff2d2d !important;
        -webkit-text-fill-color: #ff2d2d !important;
        font-weight: 900;
        line-height: 1.35;
        text-shadow: none;
    }

    .clock-camera-modal {
        position: fixed;
        inset: 0;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 18px;
        background: rgba(8, 15, 30, 0.72);
        z-index: 9999;
    }

    .clock-camera-modal.is-open {
        display: flex;
    }

    .clock-camera-panel {
        width: min(620px, 100%);
        background: #fff;
        border-radius: 18px;
        box-shadow: 0 28px 80px rgba(0, 0, 0, 0.35);
        overflow: hidden;
    }

    .clock-camera-header,
    .clock-camera-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 14px 16px;
        border-bottom: 1px solid var(--employee-border);
    }

    .clock-camera-footer {
        border-top: 1px solid var(--employee-border);
        border-bottom: 0;
        flex-wrap: wrap;
    }

    .clock-camera-body {
        padding: 16px;
        background: #f3f6fb;
    }

    .clock-camera-preview {
        position: relative;
        width: 100%;
        aspect-ratio: 4 / 3;
        background: #111827;
        border-radius: 14px;
        overflow: hidden;
    }

    .clock-camera-preview video,
    .clock-camera-preview img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .clock-camera-preview canvas,
    #clockCameraCanvas {
        display: none !important;
        visibility: hidden !important;
        position: absolute !important;
        width: 0 !important;
        height: 0 !important;
        pointer-events: none !important;
        opacity: 0 !important;
    }

    .clock-camera-preview img {
        display: none;
    }

    .clock-camera-preview.has-photo video {
        display: none !important;
    }

    .clock-camera-preview.has-photo img {
        display: block !important;
    }

    .clock-modal-btn {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        border: 0;
        border-radius: 10px;
        padding: 9px 13px;
        font-weight: 800;
        color: #fff;
        background: #0b66c3;
    }

    .clock-modal-btn.secondary {
        background: #475467;
    }

    .clock-modal-btn.success {
        background: #12a66a;
    }

    .clock-modal-btn.danger {
        background: #e5484d;
    }

    .employee-welcome-overlay {
        position: fixed;
        inset: 0;
        z-index: 10050;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 22px;
        overflow: hidden;
        background: linear-gradient(135deg, rgba(8, 47, 73, 0.96), rgba(14, 116, 144, 0.94), rgba(22, 163, 74, 0.92));
        color: #fff;
    }

    .employee-welcome-overlay.is-hidden {
        display: none;
    }

    .employee-welcome-card {
        position: relative;
        width: min(760px, 100%);
        min-height: 520px;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 34px;
        border-radius: 26px;
        border: 1px solid rgba(255, 255, 255, 0.32);
        background: rgba(255, 255, 255, 0.12);
        box-shadow: 0 32px 90px rgba(0, 0, 0, 0.34);
        backdrop-filter: blur(16px);
        text-align: center;
        overflow: hidden;
    }

    .employee-welcome-stage,
    .employee-policy-stage {
        position: relative;
        z-index: 2;
        width: 100%;
    }

    .employee-policy-stage {
        display: none;
        text-align: left;
    }

    .employee-welcome-card.show-policy .employee-welcome-stage {
        display: none;
    }

    .employee-welcome-card.show-policy .employee-policy-stage {
        display: block;
    }

    .employee-welcome-logo {
        width: 132px;
        height: 132px;
        object-fit: contain;
        padding: 16px;
        border-radius: 28px;
        background: rgba(255, 255, 255, 0.96);
        box-shadow: 0 18px 46px rgba(0, 0, 0, 0.22);
        animation: welcomeLogoPop 1.1s ease both, welcomeLogoFloat 4s ease-in-out 1.2s infinite;
    }

    .employee-welcome-title {
        margin: 24px 0 10px;
        color: #fff;
        font-size: clamp(2rem, 5vw, 3.6rem);
        font-weight: 900;
        line-height: 1.05;
    }

    .employee-welcome-message {
        max-width: 610px;
        margin: 0 auto;
        color: #fff;
        font-size: 1.22rem;
        font-weight: 800;
        line-height: 1.55;
    }

    .employee-welcome-countdown {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        margin-top: 22px;
        padding: 10px 14px;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.18);
        color: #fff;
        font-weight: 900;
    }

    .welcome-progress {
        width: min(420px, 100%);
        height: 8px;
        margin: 22px auto 0;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.22);
        overflow: hidden;
    }

    .welcome-progress span {
        display: block;
        width: 0;
        height: 100%;
        border-radius: inherit;
        background: linear-gradient(90deg, #bbf7d0, #38bdf8, #fff);
        transition: width 1s linear;
    }

    .welcome-balloon {
        position: absolute;
        bottom: -120px;
        width: 54px;
        height: 70px;
        border-radius: 50% 50% 45% 45%;
        opacity: 0.88;
        animation: balloonRise 9s linear infinite;
    }

    .welcome-balloon::after {
        content: "";
        position: absolute;
        left: 50%;
        top: 68px;
        width: 2px;
        height: 86px;
        background: rgba(255, 255, 255, 0.62);
    }

    .welcome-balloon:nth-child(1) { left: 8%; background: #22c55e; animation-delay: 0s; }
    .welcome-balloon:nth-child(2) { left: 24%; background: #38bdf8; animation-delay: 1.2s; }
    .welcome-balloon:nth-child(3) { left: 78%; background: #f59e0b; animation-delay: 2.4s; }
    .welcome-balloon:nth-child(4) { left: 90%; background: #ec4899; animation-delay: 3.5s; }

    .welcome-confetti {
        position: absolute;
        inset: 0;
        pointer-events: none;
        overflow: hidden;
    }

    .welcome-confetti i {
        position: absolute;
        top: -18px;
        width: 10px;
        height: 18px;
        border-radius: 3px;
        animation: confettiFall 4.8s linear infinite;
    }

    .welcome-policy-title {
        color: #fff;
        font-size: clamp(1.65rem, 3vw, 2.4rem);
        font-weight: 900;
        margin-bottom: 16px;
    }

    .welcome-policy-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
    }

    .welcome-policy-item {
        min-height: 108px;
        padding: 16px;
        border-radius: 16px;
        background: rgba(255, 255, 255, 0.16);
        border: 1px solid rgba(255, 255, 255, 0.26);
        color: #fff;
    }

    .welcome-policy-item strong {
        display: block;
        margin-bottom: 8px;
        color: #fff;
        font-size: 1.05rem;
    }

    .welcome-policy-item span {
        color: rgba(255, 255, 255, 0.86);
        font-weight: 700;
    }

    .welcome-close-btn {
        position: absolute;
        top: 16px;
        right: 16px;
        display: none;
        align-items: center;
        justify-content: center;
        width: 42px;
        height: 42px;
        border: 0;
        border-radius: 50%;
        background: #fff;
        color: #0f3d91;
        font-size: 1.35rem;
        font-weight: 900;
        box-shadow: 0 12px 30px rgba(0, 0, 0, 0.24);
    }

    .employee-welcome-card.show-policy .welcome-close-btn {
        display: inline-flex;
    }

    @keyframes welcomeLogoPop {
        from { opacity: 0; transform: scale(0.55) rotate(-8deg); }
        to { opacity: 1; transform: scale(1) rotate(0deg); }
    }

    @keyframes welcomeLogoFloat {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-10px); }
    }

    @keyframes balloonRise {
        0% { transform: translateY(0) translateX(0); opacity: 0; }
        10% { opacity: 0.9; }
        100% { transform: translateY(-115vh) translateX(34px); opacity: 0; }
    }

    @keyframes confettiFall {
        0% { transform: translateY(-20px) rotate(0deg); opacity: 0; }
        10% { opacity: 1; }
        100% { transform: translateY(110vh) rotate(720deg); opacity: 0; }
    }

    .employee-card,
    .employee-panel,
    .employee-table-card {
        padding: 22px;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .employee-card:hover,
    .employee-panel:hover,
    .employee-table-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 22px 52px rgba(28, 37, 65, 0.16);
    }

    .employee-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 16px;
    }

    .employee-card-title {
        margin: 0;
        font-size: 1.12rem;
        font-weight: 800;
    }

    .employee-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 44px;
        height: 44px;
        border-radius: 14px;
        font-size: 1.35rem;
    }

    .employee-icon.primary { background: rgba(91, 92, 226, 0.12); color: var(--employee-primary); }
    .employee-icon.success { background: rgba(18, 166, 106, 0.12); color: var(--employee-success); }
    .employee-icon.warning { background: rgba(245, 158, 11, 0.14); color: var(--employee-warning); }
    .employee-icon.danger { background: rgba(229, 72, 77, 0.12); color: var(--employee-danger); }
    .employee-icon.info { background: rgba(22, 138, 173, 0.12); color: var(--employee-info); }

    .employee-metric {
        font-size: 2.35rem;
        font-weight: 850;
        line-height: 1;
    }

    .employee-label {
        color: var(--employee-muted);
        font-size: 0.95rem;
        font-weight: 650;
    }

    .employee-profile {
        display: grid;
        grid-template-columns: auto 1fr;
        gap: 18px;
        align-items: center;
    }

    .employee-profile-meta {
        display: grid;
        grid-template-columns: 1fr;
        gap: 10px;
        margin-top: 18px;
    }

    .employee-profile-meta-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 14px;
        border: 1px solid var(--employee-border);
        border-radius: 14px;
        background: #f8fafc;
    }

    .employee-profile-meta-item i {
        width: 38px;
        height: 38px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 38px;
        border-radius: 12px;
        background: rgba(91, 92, 226, 0.12);
        color: var(--employee-primary);
        font-size: 1.25rem;
    }

    .employee-profile-meta-item span {
        display: block;
        color: var(--employee-muted);
        font-size: 0.72rem;
        font-weight: 850;
        text-transform: uppercase;
    }

    .employee-profile-meta-item strong {
        display: block;
        color: var(--employee-text);
        font-size: 0.96rem;
        font-weight: 850;
        line-height: 1.25;
    }

    .employee-avatar {
        width: 112px;
        height: 112px;
        min-width: 112px;
        min-height: 112px;
        max-width: 112px;
        max-height: 112px;
        border-radius: 50%;
        object-fit: cover;
        object-position: center;
        border: 4px solid #fff;
        box-shadow: 0 16px 28px rgba(23, 32, 51, 0.16);
    }

    .employee-quick-actions {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
    }

    .employee-quick-action {
        display: flex;
        align-items: center;
        gap: 10px;
        min-height: 54px;
        padding: 12px;
        border: 1px solid var(--employee-border);
        border-radius: 14px;
        background: #fff;
        font-weight: 800;
        text-decoration: none;
        transition: transform 0.2s ease, border-color 0.2s ease;
    }

    .employee-quick-action:hover {
        border-color: rgba(91, 92, 226, 0.45);
        transform: translateY(-2px);
    }

    .employee-rule {
        display: flex;
        gap: 12px;
        align-items: flex-start;
        padding: 14px;
        border-radius: 14px;
        background: #fff;
        border: 1px solid var(--employee-border);
        min-height: 78px;
    }

    .employee-rule-text {
        color: #334155;
        font-size: 0.88rem;
        line-height: 1.45;
    }

    .employee-rule-bold {
        color: #0f172a;
        font-weight: 700;
    }

    .employee-chart {
        min-height: 260px;
    }

    .employee-chart.small {
        min-height: 220px;
    }

    /* Wrapped donut legends were clipped into a scroll box (stray scrollbar beside the legend). */
    #employeeAttendanceChart .apexcharts-legend {
        overflow: visible !important;
        max-height: none !important;
        justify-content: center !important;
    }
    #employeeAttendanceChart .apexcharts-datalabel,
    #employeeAttendanceChart .apexcharts-pie-label {
        fill: #ffffff !important;
    }
    #employeeWeeklyHoursChart,
    #employeeAttendanceChart {
        min-height: 300px;
    }
    :is(html[data-pms-theme="dark"], html[data-bs-theme="dark"], html[data-theme="dark"], body.dark-mode) #employeeAttendanceChart .apexcharts-legend-text {
        color: #cbd5e1 !important;
        -webkit-text-fill-color: #cbd5e1 !important;
        opacity: 1 !important;
    }
    :is(html[data-pms-theme="dark"], html[data-bs-theme="dark"], html[data-theme="dark"], body.dark-mode) #employeeAttendanceChart .apexcharts-datalabel-value {
        fill: #eef1fb !important;
    }
    .dashboard-status-chart { --chart-center: #fff; --chart-label: #64748b; padding: 12px 0; }
    .dashboard-status-ring { width: 190px; height: 190px; border-radius: 50%; margin: 0 auto 24px; display: grid; place-items: center; }
    .dashboard-status-center { width: 132px; height: 132px; border-radius: 50%; background: var(--chart-center); display: flex; flex-direction: column; align-items: center; justify-content: center; }
    .dashboard-status-center strong { font-size: 1.8rem; line-height: 1.2; color: var(--employee-text, #172033); }
    .dashboard-status-center span { font-size: 0.75rem; color: var(--chart-label); margin-top: 5px; }
    .dashboard-status-legend { list-style: none; margin: 0; padding: 0; display: grid; gap: 10px; }
    .dashboard-status-legend li { display: grid; grid-template-columns: 10px minmax(0, 1fr) auto 48px; align-items: center; gap: 10px; font-size: 0.82rem; }
    .dashboard-status-dot { width: 9px; height: 9px; border-radius: 50%; }
    .dashboard-status-legend small { color: var(--chart-label); text-align: right; }
    .dashboard-status-empty { min-height: 220px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 10px; text-align: center; }
    .dashboard-status-empty span { color: var(--chart-label); font-size: 0.82rem; }
    :is([data-pms-theme="dark"], [data-theme="dark"], [data-bs-theme="dark"], .dark, .dark-mode) .dashboard-status-chart { --chart-center: #10152f; --chart-label: #a5b4ce; --employee-text: #eef1fb; color: #eef1fb; }

    .employee-status-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 12px;
    }

    .employee-status-chip {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 12px;
        border-radius: 14px;
        background: #fff;
        border: 1px solid var(--employee-border);
        font-weight: 800;
    }

    .employee-status-chip span:last-child {
        margin-left: auto;
        font-size: 1.15rem;
    }

    .employee-table-card {
        overflow: hidden;
        padding: 0;
    }

    .employee-table-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 18px 20px;
        border-bottom: 1px solid var(--employee-border);
    }

    .employee-table {
        margin: 0;
        font-size: 0.98rem;
    }

    .employee-table thead th {
        background: #f3f6fb;
        color: #344054;
        border-bottom: 0;
        font-weight: 800;
    }

    .employee-table td,
    .employee-table th {
        padding: 14px 16px;
        vertical-align: middle;
    }

    .employee-calendar-list {
        display: grid;
        gap: 10px;
    }

    .employee-calendar-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 13px 14px;
        border: 1px solid var(--employee-border);
        border-radius: 14px;
        background: #fff;
    }

    .employee-people-list {
        display: grid;
        gap: 10px;
    }

    .employee-people-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 12px 0;
        border-bottom: 1px solid var(--employee-border);
    }

    .employee-people-item:last-child {
        border-bottom: 0;
    }

    .employee-empty {
        margin: 0;
        color: var(--employee-muted);
        font-weight: 650;
    }

    .employee-animate-1 { animation-delay: 0.04s; }
    .employee-animate-2 { animation-delay: 0.08s; }
    .employee-animate-3 { animation-delay: 0.12s; }
    .employee-animate-4 { animation-delay: 0.16s; }

    @keyframes employeeFadeUp {
        from {
            opacity: 0;
            transform: translateY(18px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @media (max-width: 1199px) {
        .employee-quick-actions,
        .employee-status-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 767px) {
        .employee-dashboard {
            padding: 16px;
        }

        .employee-hero {
            padding: 22px;
        }

        .employee-clock {
            justify-items: start;
            margin-top: 20px;
        }

        .employee-profile {
            grid-template-columns: 1fr;
        }

        .employee-avatar {
            width: 96px;
            height: 96px;
            min-width: 96px;
            min-height: 96px;
            max-width: 96px;
            max-height: 96px;
        }

        .employee-profile-meta {
            margin-top: 14px;
        }

        .employee-quick-actions,
        .employee-status-grid {
            grid-template-columns: 1fr;
        }

        .employee-calendar-row {
            align-items: flex-start;
            flex-direction: column;
        }
    }

    /* ===== EMPLOYEE DASHBOARD DARK MODE ===== */
    html[data-pms-theme="dark"] .employee-dashboard,
    body[data-pms-theme="dark"] .employee-dashboard,
    [data-pms-theme="dark"] .employee-dashboard,
    body.dark .employee-dashboard,
    html.dark .employee-dashboard,
    [data-bs-theme="dark"] .employee-dashboard {
        background: #070B1A !important;
        color: #EEF1FB !important;
    }

    html[data-pms-theme="dark"] .employee-card,
    body[data-pms-theme="dark"] .employee-card,
    [data-pms-theme="dark"] .employee-card,
    html[data-pms-theme="dark"] .employee-panel,
    body[data-pms-theme="dark"] .employee-panel,
    [data-pms-theme="dark"] .employee-panel,
    html[data-pms-theme="dark"] .employee-table-card,
    body[data-pms-theme="dark"] .employee-table-card,
    [data-pms-theme="dark"] .employee-table-card,
    body.dark .employee-card,
    body.dark .employee-panel,
    body.dark .employee-table-card {
        background: #0F1530 !important;
        border-color: rgba(238, 241, 251, 0.09) !important;
        box-shadow: 0 18px 45px rgba(0, 0, 0, 0.45) !important;
        color: #EEF1FB !important;
    }

    html[data-pms-theme="dark"] .employee-card-title,
    body[data-pms-theme="dark"] .employee-card-title,
    [data-pms-theme="dark"] .employee-card-title,
    body.dark .employee-card-title {
        color: #F8FAFC !important;
    }

    html[data-pms-theme="dark"] .employee-muted,
    body[data-pms-theme="dark"] .employee-muted,
    [data-pms-theme="dark"] .employee-muted,
    body.dark .employee-muted {
        color: #94A3B8 !important;
    }

    html[data-pms-theme="dark"] .employee-metric,
    body[data-pms-theme="dark"] .employee-metric,
    [data-pms-theme="dark"] .employee-metric {
        color: #EEF1FB !important;
    }

    html[data-pms-theme="dark"] .employee-label,
    body[data-pms-theme="dark"] .employee-label,
    [data-pms-theme="dark"] .employee-label {
        color: #9AA3C7 !important;
    }

    html[data-pms-theme="dark"] .employee-profile-meta-item,
    body[data-pms-theme="dark"] .employee-profile-meta-item,
    [data-pms-theme="dark"] .employee-profile-meta-item {
        background: #141B3D !important;
        border-color: rgba(238, 241, 251, 0.1) !important;
    }

    html[data-pms-theme="dark"] .employee-profile-meta-item strong,
    body[data-pms-theme="dark"] .employee-profile-meta-item strong,
    [data-pms-theme="dark"] .employee-profile-meta-item strong {
        color: #EEF1FB !important;
    }

    html[data-pms-theme="dark"] .employee-profile-meta-item span,
    body[data-pms-theme="dark"] .employee-profile-meta-item span,
    [data-pms-theme="dark"] .employee-profile-meta-item span {
        color: #9AA3C7 !important;
    }

    /* My Projects table: progress column (status + % above a full-width bar) and readable client text. */
    .employee-table td.employee-project-progress > .d-flex { gap: 10px; }
    .employee-table td.employee-project-progress .progress {
        display: flex !important;
        width: 100% !important;
        height: 6px !important;
        overflow: hidden;
        border-radius: 999px;
        background: rgba(148, 163, 184, 0.28) !important;
    }
    .employee-table td.employee-project-progress .progress-bar { border-radius: 999px; }
    :is(html[data-pms-theme="dark"], html[data-bs-theme="dark"], html[data-theme="dark"]) body .employee-table td.employee-project-progress .progress,
    html body.dark-mode .employee-table td.employee-project-progress .progress { background: rgba(148, 163, 184, 0.22) !important; }
    :is(html[data-pms-theme="dark"], html[data-bs-theme="dark"], html[data-theme="dark"], body.dark-mode, [data-pms-theme="dark"]) .employee-table .employee-project-client,
    :is(html[data-pms-theme="dark"], html[data-bs-theme="dark"], html[data-theme="dark"], body.dark-mode, [data-pms-theme="dark"]) .employee-dashboard .employee-table .employee-project-client,
    :is(html[data-pms-theme="dark"], html[data-bs-theme="dark"], html[data-theme="dark"], body.dark-mode, [data-pms-theme="dark"]) .employee-table td.employee-project-progress small {
        color: #EEF1FB !important;
        -webkit-text-fill-color: #EEF1FB !important;
        opacity: 1 !important;
    }
    /* Summary Attendance counts (Present, Absent, ...): dimmed by theme-wide text-fill rules in dark mode. */
    :is(html[data-pms-theme="dark"], html[data-bs-theme="dark"], html[data-theme="dark"]) body .employee-status-grid .employee-status-chip > span:last-child,
    html body.dark-mode .employee-status-grid .employee-status-chip > span:last-child {
        color: #EEF1FB !important;
        -webkit-text-fill-color: #EEF1FB !important;
        opacity: 1 !important;
        font-weight: 800;
    }

    /* Designation / Department labels and values: theme-wide text-fill rules dimmed them in dark mode. */
    :is(html[data-pms-theme="dark"], html[data-bs-theme="dark"], html[data-theme="dark"]) body .employee-profile-meta .employee-profile-meta-item span,
    html body.dark-mode .employee-profile-meta .employee-profile-meta-item span {
        color: #B4BEDF !important;
        -webkit-text-fill-color: #B4BEDF !important;
        opacity: 1 !important;
    }

    :is(html[data-pms-theme="dark"], html[data-bs-theme="dark"], html[data-theme="dark"]) body .employee-profile-meta .employee-profile-meta-item strong,
    html body.dark-mode .employee-profile-meta .employee-profile-meta-item strong {
        color: #EEF1FB !important;
        -webkit-text-fill-color: #EEF1FB !important;
        opacity: 1 !important;
    }

    html[data-pms-theme="dark"] .employee-quick-action,
    body[data-pms-theme="dark"] .employee-quick-action,
    [data-pms-theme="dark"] .employee-quick-action {
        background: #141B3D !important;
        border-color: rgba(238, 241, 251, 0.12) !important;
        color: #EEF1FB !important;
    }

    html[data-pms-theme="dark"] .employee-quick-action:hover,
    body[data-pms-theme="dark"] .employee-quick-action:hover,
    [data-pms-theme="dark"] .employee-quick-action:hover {
        background: #1A2247 !important;
        border-color: #2F6BFF !important;
        color: #60A5FA !important;
    }

    html[data-pms-theme="dark"] .employee-rule,
    body[data-pms-theme="dark"] .employee-rule,
    [data-pms-theme="dark"] .employee-rule,
    body.dark .employee-rule,
    html.dark .employee-rule,
    [data-bs-theme="dark"] .employee-rule,
    .dark .employee-rule,
    .dark-mode .employee-rule {
        background: #141B3D !important;
        border: 1px solid rgba(238, 241, 251, 0.2) !important;
        color: #ffffff !important;
    }

    html[data-pms-theme="dark"] .employee-rule .employee-rule-text,
    body[data-pms-theme="dark"] .employee-rule .employee-rule-text,
    [data-pms-theme="dark"] .employee-rule .employee-rule-text,
    body.dark .employee-rule .employee-rule-text,
    html.dark .employee-rule .employee-rule-text,
    [data-bs-theme="dark"] .employee-rule .employee-rule-text,
    .dark .employee-rule .employee-rule-text,
    .dark-mode .employee-rule .employee-rule-text,
    html[data-pms-theme="dark"] .employee-dashboard .employee-rule-text,
    body[data-pms-theme="dark"] .employee-dashboard .employee-rule-text,
    [data-pms-theme="dark"] .employee-dashboard .employee-rule-text,
    body.dark-mode .employee-dashboard .employee-rule-text,
    html[data-pms-theme="dark"] .employee-rule-text,
    body[data-pms-theme="dark"] .employee-rule-text,
    [data-pms-theme="dark"] .employee-rule-text,
    body.dark .employee-rule-text,
    html.dark .employee-rule-text,
    [data-bs-theme="dark"] .employee-rule-text,
    .dark .employee-rule-text,
    .dark-mode .employee-rule-text {
        color: #CBD5E1 !important;
        -webkit-text-fill-color: #CBD5E1 !important;
        font-weight: 400 !important;
    }

    html[data-pms-theme="dark"] .employee-rule .employee-rule-bold,
    body[data-pms-theme="dark"] .employee-rule .employee-rule-bold,
    [data-pms-theme="dark"] .employee-rule .employee-rule-bold,
    body.dark .employee-rule .employee-rule-bold,
    html.dark .employee-rule .employee-rule-bold,
    [data-bs-theme="dark"] .employee-rule .employee-rule-bold,
    .dark .employee-rule .employee-rule-bold,
    .dark-mode .employee-rule .employee-rule-bold,
    html[data-pms-theme="dark"] .employee-dashboard .employee-rule-bold,
    body[data-pms-theme="dark"] .employee-dashboard .employee-rule-bold,
    [data-pms-theme="dark"] .employee-dashboard .employee-rule-bold,
    body.dark-mode .employee-dashboard .employee-rule-bold,
    html[data-pms-theme="dark"] .employee-rule strong,
    body[data-pms-theme="dark"] .employee-rule strong,
    [data-pms-theme="dark"] .employee-rule strong,
    body.dark .employee-rule strong,
    html.dark .employee-rule strong,
    [data-bs-theme="dark"] .employee-rule strong,
    .dark .employee-rule strong,
    .dark-mode .employee-rule strong,
    html[data-pms-theme="dark"] .employee-rule-bold,
    body[data-pms-theme="dark"] .employee-rule-bold,
    [data-pms-theme="dark"] .employee-rule-bold,
    body.dark .employee-rule-bold,
    html.dark .employee-rule-bold,
    [data-bs-theme="dark"] .employee-rule-bold,
    .dark .employee-rule-bold,
    .dark-mode .employee-rule-bold {
        color: #ffffff !important;
        -webkit-text-fill-color: #ffffff !important;
        font-weight: 700 !important;
    }

    :is(html[data-pms-theme="dark"], html[data-theme="dark"], html[data-bs-theme="dark"], body.dark-mode, [data-pms-theme="dark"]) .employee-rule i.text-warning {
        color: #f59e0b !important;
        -webkit-text-fill-color: #f59e0b !important;
    }
    :is(html[data-pms-theme="dark"], html[data-theme="dark"], html[data-bs-theme="dark"], body.dark-mode, [data-pms-theme="dark"]) .employee-rule i.text-primary {
        color: #2f6bff !important;
        -webkit-text-fill-color: #2f6bff !important;
    }
    :is(html[data-pms-theme="dark"], html[data-theme="dark"], html[data-bs-theme="dark"], body.dark-mode, [data-pms-theme="dark"]) .employee-rule i.text-danger {
        color: #ef4444 !important;
        -webkit-text-fill-color: #ef4444 !important;
    }
    :is(html[data-pms-theme="dark"], html[data-theme="dark"], html[data-bs-theme="dark"], body.dark-mode, [data-pms-theme="dark"]) .employee-rule i.text-info {
        color: #22d3ee !important;
        -webkit-text-fill-color: #22d3ee !important;
    }

    html[data-pms-theme="dark"] .employee-status-chip,
    body[data-pms-theme="dark"] .employee-status-chip,
    [data-pms-theme="dark"] .employee-status-chip {
        background: #141B3D !important;
        border-color: rgba(238, 241, 251, 0.1) !important;
        color: #EEF1FB !important;
    }

    html[data-pms-theme="dark"] .employee-table-head,
    body[data-pms-theme="dark"] .employee-table-head,
    [data-pms-theme="dark"] .employee-table-head {
        border-bottom-color: rgba(238, 241, 251, 0.1) !important;
    }

    html[data-pms-theme="dark"] .employee-table thead th,
    body[data-pms-theme="dark"] .employee-table thead th,
    [data-pms-theme="dark"] .employee-table thead th {
        background: #141B3D !important;
        color: #9AA3C7 !important;
    }

    html[data-pms-theme="dark"] .employee-table td,
    body[data-pms-theme="dark"] .employee-table td,
    [data-pms-theme="dark"] .employee-table td {
        border-bottom-color: rgba(238, 241, 251, 0.06) !important;
        color: #CBD5E1 !important;
    }

    html[data-pms-theme="dark"] .employee-calendar-row,
    body[data-pms-theme="dark"] .employee-calendar-row,
    [data-pms-theme="dark"] .employee-calendar-row {
        background: #141B3D !important;
        border-color: rgba(238, 241, 251, 0.1) !important;
        color: #EEF1FB !important;
    }

    html[data-pms-theme="dark"] .employee-people-item,
    body[data-pms-theme="dark"] .employee-people-item,
    [data-pms-theme="dark"] .employee-people-item {
        border-bottom-color: rgba(238, 241, 251, 0.08) !important;
        color: #EEF1FB !important;
    }

    html[data-pms-theme="dark"] .clock-camera-panel,
    body[data-pms-theme="dark"] .clock-camera-panel,
    [data-pms-theme="dark"] .clock-camera-panel {
        background: #0F1530 !important;
        border: 1px solid rgba(238, 241, 251, 0.14) !important;
        color: #EEF1FB !important;
    }

    html[data-pms-theme="dark"] .clock-camera-body,
    body[data-pms-theme="dark"] .clock-camera-body,
    [data-pms-theme="dark"] .clock-camera-body {
        background: #141B3D !important;
    }

    html[data-pms-theme="dark"] .clock-camera-header,
    body[data-pms-theme="dark"] .clock-camera-header,
    [data-pms-theme="dark"] .clock-camera-header,
    html[data-pms-theme="dark"] .clock-camera-footer,
    body[data-pms-theme="dark"] .clock-camera-footer,
    [data-pms-theme="dark"] .clock-camera-footer {
        border-color: rgba(238, 241, 251, 0.1) !important;
    }
    :is([data-pms-theme="dark"], [data-theme="dark"], [data-bs-theme="dark"], .dark, .dark-mode) .employee-calendar-list .employee-calendar-row > span:first-child {
        color: #eef1fb !important;
        -webkit-text-fill-color: #eef1fb !important;
    }
    :is([data-pms-theme="dark"], [data-theme="dark"], [data-bs-theme="dark"], .dark, .dark-mode) .employee-joinings-anniversaries .employee-people-item > span {
        color: #eef1fb !important;
        -webkit-text-fill-color: #eef1fb !important;
    }
</style>

@if($showEmployeeWelcome ?? false)
    @php
        $welcomeCompanyName = $currentCompany?->display_name ?? ($currentCompany?->name ?? 'our company');
        $welcomeCompanyLogo = $currentCompany?->logoUrl() ?? ($currentCompany?->logo ? asset($currentCompany->logo) : asset('logo.png'));
    @endphp
    <div class="employee-welcome-overlay" id="employeeWelcomeOverlay" data-live-preserve data-seen-url="{{ route('dashboard.employeeWelcomeSeen') }}">
        <div class="welcome-balloon"></div>
        <div class="welcome-balloon"></div>
        <div class="welcome-balloon"></div>
        <div class="welcome-balloon"></div>
        <div class="welcome-confetti" id="welcomeConfetti"></div>
        <audio id="welcomeCelebrationSound" src="{{ asset('sound/celebration sound.mp3') }}" preload="auto"></audio>

        <div class="employee-welcome-card" id="employeeWelcomeCard">
            <button type="button" class="welcome-close-btn" id="employeeWelcomeClose" aria-label="Close welcome policy">
                <i class="bx bx-x"></i>
            </button>

            <div class="employee-welcome-stage">
                <img src="{{ $welcomeCompanyLogo }}" alt="{{ $welcomeCompanyName }}" class="employee-welcome-logo">
                <h2 class="employee-welcome-title">{{ $currentCompany?->greeting_message ?: 'Welcome to' }} {{ $welcomeCompanyName }}, {{ $user->name }}</h2>
                <p class="employee-welcome-message">
                    We are delighted to have you with us. Wishing you a confident start, meaningful growth, strong teamwork, and a successful journey with our organization.
                </p>
                <div class="employee-welcome-countdown">
                    <i class="bx bx-time-five"></i>
                    Policy briefing starts in <span id="welcomeCountdown">01:00</span>
                </div>
                <div class="welcome-progress"><span id="welcomeProgressBar"></span></div>
            </div>

            <div class="employee-policy-stage">
                <h2 class="welcome-policy-title">Clock In & Timing Policy</h2>
                <div class="welcome-policy-grid">
                    <div class="welcome-policy-item">
                        <strong><i class="bx bx-map-pin me-1"></i> Location Required</strong>
                        <span>Clock in requires your current location within {{ $officeRadiusMeters }}m of the office (Work From Home employees can clock in from anywhere).</span>
                    </div>
                    <div class="welcome-policy-item">
                        <strong><i class="bx bx-current-location me-1"></i> Office Radius</strong>
                        <span>You must be within {{ $officeRadiusMeters }}m of {{ $officeAddress }} to clock in, unless assigned Work From Home.</span>
                    </div>
                    <div class="welcome-policy-item">
                        <strong><i class="bx bx-camera me-1"></i> Photo Capture</strong>
                        <span>A live camera photo is required for manual clock-in and clock-out.</span>
                    </div>
                    <div class="welcome-policy-item">
                        <strong><i class="bx bx-time-five me-1"></i> Attendance Timing</strong>
                        <span>Clock-in after {{ $lateTimeLabel }} is marked late. Working time below {{ $halfDayLabel }} is half day, and below {{ $dayOffLabel }} is day off.</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif

<main id="main" class="main">
    <div class="employee-dashboard" data-live-key="employee-dashboard">
        <div class="container-fluid">
            @if(session('success'))
                <div class="alert alert-success border-0 shadow-sm" data-live-key="employee-success">{{ session('success') }}</div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger border-0 shadow-sm" data-live-key="employee-error">{{ session('error') }}</div>
            @endif

            <section class="employee-hero mb-4" data-live-key="employee-hero">
                <div class="row align-items-center">
                    <div class="col-lg-8 text-white" style="color: white !important;">
                        <span class="employee-eyebrow" style="color: white !important;"><i class="bx bx-home-smile" style="color: white !important;"></i> Employee Dashboard</span>
                        <h1 class="employee-title" style="color: white !important;">Welcome {{ $user->name }}</h1>
                        <p class="employee-subtitle mb-0" style="color: white !important;">
                            Your attendance, work, tickets, projects, and weekly performance are ready from one place.
                        </p>
                    </div>
                    <div class="col-lg-4">
                        <div class="employee-clock">
                            <div class="text-lg-end" data-live-key="employee-clock-display">
                                <div class="employee-time" id="employeeLiveTime" data-live-preserve>{{ now($employeeTimezone)->format('h:i A') }}</div>
                                <div id="employeeLiveDate" data-live-preserve>{{ now($employeeTimezone)->format('l, d M Y') }}</div>
                            </div>

                            @if ($attendance && $attendance->clock_in && !$attendance->clock_out)
                                <form method="POST" action="{{ route('dashboard.clockout') }}" id="employeeClockOutForm">
                                    @csrf
                                    <input type="hidden" name="clock_out_timezone" id="clockOutTimezone">
                                    <input type="hidden" name="clock_out_selfie" id="clockOutSelfie">
                                    <button class="employee-action-btn is-out" type="submit" id="employeeClockOutButton">
                                        <i class="bx bx-log-out-circle"></i> Clock Out
                                    </button>
                                </form>
                            @elseif ($attendance && $attendance->clock_out)
                                <span class="employee-complete mb-2" role="status"><i class="bx bx-check-circle"></i> Shift Completed</span>
                            @else
                                <form method="POST" action="{{ route('dashboard.clockin') }}" id="employeeClockInForm" data-user-wfh="{{ $isWfhToday ? '1' : '0' }}">
                                    @csrf
                                    <input type="hidden" name="clock_in_latitude" id="clockInLatitude">
                                    <input type="hidden" name="clock_in_longitude" id="clockInLongitude">
                                    <input type="hidden" name="clock_in_accuracy" id="clockInAccuracy">
                                    <input type="hidden" name="clock_in_address" id="clockInAddress">
                                    <input type="hidden" name="clock_in_selfie" id="clockInSelfie">
                                    <input type="hidden" name="clock_in_timezone" id="clockInTimezone">
                                    <button class="employee-action-btn is-in" type="submit" id="employeeClockInButton">
                                        <i class="bx bx-log-in-circle"></i> Clock In
                                    </button>
                                </form>
                                @include('admin.partials.clock-window-note')
                                <div class="clock-requirements" id="clockRequirementStatus">
                                    <div class="clock-status-line"><i class="bx bx-map-pin"></i><span>{{ $isWfhToday ? 'Work From Home assigned: you can clock in from any location.' : 'Must be within ' . $officeRadiusMeters . 'm of office location to clock in.' }}</span></div>
                                    <div class="clock-status-line"><i class="bx bx-camera"></i><span>Capture photo to complete clock in.</span></div>
                                </div>
                            @endif

                            @if($attendance && $attendance->clock_in)
                                <div class="clock-attendance-card" data-live-key="employee-clock-attendance">
                                    @if($attendance->clock_in_photo && !$attendance->clock_out)
                                        <img src="{{ asset($attendance->clock_in_photo) }}" alt="Clock in photo">
                                    @endif
                                    @php
                                        $clockInLocationText = $attendance->clock_in_address
                                            ?: $attendance->location
                                            ?: (
                                                $attendance->clock_in_latitude && $attendance->clock_in_longitude
                                                    ? 'Current location: ' . $attendance->clock_in_latitude . ', ' . $attendance->clock_in_longitude
                                                    : null
                                            );
                                        $clockedInOutsideOffice = strtolower((string) $attendance->work_from_type) === 'field';
                                        $attendanceDateStr = ($attendance->date instanceof \Carbon\Carbon ? $attendance->date->format('Y-m-d') : (string) $attendance->date);
                                        $defaultTz = $employeeTimezone ?? ((config('app.timezone') && config('app.timezone') !== 'UTC') ? config('app.timezone') : 'Asia/Kolkata');
                                        $clockInIsoString = $attendance->clock_in ? \Carbon\Carbon::parse($attendanceDateStr . ' ' . $attendance->clock_in, $defaultTz)->toIso8601String() : '';
                                        $clockOutIsoString = $attendance->clock_out ? \Carbon\Carbon::parse($attendanceDateStr . ' ' . $attendance->clock_out, $defaultTz)->toIso8601String() : '';
                                    @endphp
                                    @if($clockInLocationText)
                                        <div class="clock-location-note" data-live-key="employee-clock-location">
                                            <span>Clock-in location</span>
                                            {{ $clockInLocationText }}
                                        </div>
                                    @endif
                                    @if($clockedInOutsideOffice)
                                        <p class="clock-policy-warning-text" data-live-key="employee-clock-warning">
                                            <i class="bx bx-error-circle me-1"></i>
                                            You did not clock in from the organization area. This may affect your appraisal later. Please maintain the office policy properly.
                                        </p>
                                    @endif
                                    <div class="clock-live-grid" data-live-key="employee-clock-timers">
                                        <div class="clock-live-box">
                                            <span id="employeeClockZoneLabel" data-live-preserve>Current Time</span>
                                            <strong id="employeeIstClock" data-live-preserve>{{ now($defaultTz)->format('h:i:s A') }}</strong>
                                        </div>
                                        <div class="clock-live-box">
                                            <span>{{ $attendance->clock_out ? 'Worked Time' : 'Working Time' }}</span>
                                            <strong
                                                id="employeeWorkTimer"
                                                data-clock-in="{{ $clockInIsoString }}"
                                                data-clock-out="{{ $clockOutIsoString }}"
                                                data-raw-time="{{ $attendance->clock_in }}"
                                                data-raw-date="{{ $attendanceDateStr }}"
                                                data-fixed-duration="{{ $attendance->clock_out ? $workedDurationLabel : '' }}"
                                            >{{ $attendance->clock_out ? $workedDurationLabel : '00:00:00' }}</strong>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </section>

            <div class="clock-camera-modal" id="clockCameraModal" aria-hidden="true">
                <div class="clock-camera-panel">
                    <div class="clock-camera-header">
                        <h5 class="mb-0 fw-bold">Capture Attendance Photo</h5>
                        <button type="button" class="clock-modal-btn danger" id="clockCameraClose"><i class="bx bx-x"></i> Close</button>
                    </div>
                    <div class="clock-camera-body">
                        <div class="clock-camera-preview" id="clockCameraPreview">
                            <video id="clockCameraVideo" autoplay playsinline muted></video>
                            <canvas id="clockCameraCanvas" style="display: none !important; position: absolute; width: 0; height: 0; pointer-events: none;"></canvas>
                            <img id="clockCameraPhoto" alt="Captured attendance photo">
                        </div>
                        <p class="employee-muted mt-3 mb-0">Take a clear face photo. Capture starts your shift automatically. Clock-out completes your attendance and saves your worked time.</p>
                    </div>
                    <div class="clock-camera-footer">
                        <button type="button" class="clock-modal-btn secondary" id="clockCameraFlip"><i class="bx bx-refresh"></i> Flip</button>
                        <button type="button" class="clock-modal-btn" id="clockCameraCapture"><i class="bx bx-camera"></i> Capture</button>
                        <button type="button" class="clock-modal-btn secondary" id="clockCameraRetake"><i class="bx bx-undo"></i> Retake</button>
                        <button type="button" class="clock-modal-btn success" id="clockCameraUse"><i class="bx bx-check"></i> Use Photo & Confirm</button>
                    </div>
                </div>
            </div>

            <div class="row g-4 mb-4" data-live-key="employee-metrics">
                <div class="col-xl-4 col-lg-6">
                    <div class="employee-card employee-animate-1 h-100">
                        <div class="employee-profile">
                            <img
                                src="{{ $user && $user->profile_image ? asset($user->profile_image) : asset('admin/assets/img/avatars/1.png') }}"
                                alt="User Profile"
                                class="employee-avatar"
                            />
                            <div>
                                <h2 class="h4 fw-bold mb-1">{{ strtoupper($user->name) }}</h2>
                                <p class="employee-muted mb-1">{{ ucfirst($user->role) }}</p>
                                <p class="employee-muted mb-0">Employee Id: {{ $user->employeeDetail?->employee_id ?? $user->id }}</p>
                            </div>
                        </div>
                        <div class="employee-profile-meta">
                            <div class="employee-profile-meta-item">
                                <i class="bx bx-briefcase"></i>
                                <div>
                                    <span>Designation</span>
                                    <strong>{{ $user->employeeDetail?->designation?->name ?? $user->designation ?? 'Employee' }}</strong>
                                </div>
                            </div>
                            <div class="employee-profile-meta-item">
                                <i class="bx bx-buildings"></i>
                                <div>
                                    <span>Department</span>
                                    <strong>{{ $user->employeeDetail?->department?->dpt_name ?? 'Not Assigned' }}</strong>
                                </div>
                            </div>
                        </div>
                        <div class="row g-3 mt-3">
                            <div class="col-4">
                                <a href="{{ route('tasks.index') }}" class="text-decoration-none">
                                    <div class="employee-metric">{{ $openTasksCount }}</div>
                                    <div class="employee-label">Open Tasks</div>
                                </a>
                            </div>
                            <div class="col-4">
                                <a href="{{ route('projects.index') }}" class="text-decoration-none">
                                    <div class="employee-metric">{{ $projectsCount }}</div>
                                    <div class="employee-label">Projects</div>
                                </a>
                            </div>
                            <div class="col-4">
                                <a href="{{ route('tickets.index') }}" class="text-decoration-none">
                                    <div class="employee-metric">{{ $openTicketsCount }}</div>
                                    <div class="employee-label">Tickets</div>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-2 col-lg-6 col-md-6">
                    <a href="{{ route('tasks.index') }}" class="employee-card employee-animate-2 h-100 d-block text-decoration-none">
                        <div class="employee-card-header">
                            <span class="employee-icon primary"><i class="bx bx-task"></i></span>
                        </div>
                        <div class="employee-metric">{{ $pendingTasksCount }}</div>
                        <div class="employee-label">Pending Tasks</div>
                        <div class="text-danger fw-bold mt-2">{{ $overdueTasksCount }} Overdue</div>
                    </a>
                </div>

                <div class="col-xl-2 col-lg-6 col-md-6">
                    <a href="{{ route('projects.index') }}" class="employee-card employee-animate-3 h-100 d-block text-decoration-none">
                        <div class="employee-card-header">
                            <span class="employee-icon success"><i class="bx bx-briefcase-alt-2"></i></span>
                        </div>
                        <div class="employee-metric">{{ $totalProjects }}</div>
                        <div class="employee-label">My Projects</div>
                        <div class="text-success fw-bold mt-2">{{ $inProgressCount }} In Progress</div>
                    </a>
                </div>

                <div class="col-xl-2 col-lg-6 col-md-6">
                    <a href="{{ route('tickets.index') }}" class="employee-card employee-animate-4 h-100 d-block text-decoration-none">
                        <div class="employee-card-header">
                            <span class="employee-icon warning"><i class="bx bx-support"></i></span>
                        </div>
                        <div class="employee-metric">{{ $openTicketsCount }}</div>
                        <div class="employee-label">Open Tickets</div>
                        <div class="text-muted fw-bold mt-2">{{ $resolvedTickets }} Recent Resolved</div>
                    </a>
                </div>

                <div class="col-xl-2 col-lg-6 col-md-6">
                    <a href="{{ Route::has('attendance.report') ? route('attendance.report') : '#' }}" class="employee-card employee-animate-4 h-100 d-block text-decoration-none">
                        <div class="employee-card-header">
                            <span class="employee-icon info"><i class="bx bx-calendar-check"></i></span>
                        </div>
                        <div class="employee-metric">{{ $attendancePercent }}%</div>
                        <div class="employee-label">Weekly Present</div>
                        <div class="text-muted fw-bold mt-2">{{ number_format($weeklyTotalHours, 1) }} Hours</div>
                    </a>
                </div>
            </div>

            <div class="employee-panel mb-4" data-live-key="employee-quick-actions">
                <div class="employee-card-header">
                    <div>
                        <h3 class="employee-card-title">Quick Actions</h3>
                        <p class="employee-muted mb-0">Open your daily work areas directly.</p>
                    </div>
                </div>
                <div class="employee-quick-actions">
                    <a href="{{ route('my-documents.index') }}" class="employee-quick-action"><span class="employee-icon success" style="background: rgba(47, 107, 255, 0.15); color: #2F6BFF;"><i class="bx bx-file"></i></span> My Documents</a>
                    <a href="{{ route('tasks.index') }}" class="employee-quick-action"><span class="employee-icon primary"><i class="bx bx-list-check"></i></span> Tasks</a>
                    <a href="{{ route('projects.index') }}" class="employee-quick-action"><span class="employee-icon success"><i class="bx bx-folder-open"></i></span> Projects</a>
                    <a href="{{ route('tickets.index') }}" class="employee-quick-action"><span class="employee-icon warning"><i class="bx bx-message-square-detail"></i></span> Tickets</a>
                    <a href="{{ Route::has('attendance.report') ? route('attendance.report') : '#' }}" class="employee-quick-action"><span class="employee-icon info"><i class="bx bx-bar-chart-alt-2"></i></span> Attendance</a>
                </div>
            </div>

            <div class="row g-4 mb-4" data-live-key="employee-attendance-charts">
                <div class="col-xl-8">
                    <div class="employee-panel h-100">
                        <div class="employee-card-header">
                            <div>
                                <h3 class="employee-card-title">Weekly Timelog Graph</h3>
                                <p class="employee-muted mb-0">Clocked hours from Monday to Sunday.</p>
                            </div>
                            <span class="employee-icon info"><i class="bx bx-line-chart"></i></span>
                        </div>
                        <div id="employeeWeeklyHoursChart" class="employee-chart"
                            data-chart-labels="{{ json_encode($weeklyLabels) }}"
                            data-chart-series="{{ json_encode($weeklyHours) }}"></div>
                    </div>
                </div>
                <div class="col-xl-4">
                    <div class="employee-panel h-100">
                        <div class="employee-card-header">
                            <div>
                                <h3 class="employee-card-title">Attendance Pie Chart</h3>
                                <p class="employee-muted mb-0">This week's days from My Attendance.</p>
                            </div>
                            <span class="employee-icon success"><i class="bx bx-pie-chart-alt-2"></i></span>
                        </div>
                        <div id="employeeAttendanceChart" class="employee-chart"
                            data-chart-labels="{{ json_encode(array_keys($attendanceSummary)) }}"
                            data-chart-series="{{ json_encode(array_values($attendanceSummary)) }}"></div>
                    </div>
                </div>
            </div>

            <div class="employee-panel mb-4" data-live-key="employee-attendance-summary">
                <div class="employee-card-header">
                    <div>
                        <h3 class="employee-card-title">Summary Attendance</h3>
                        <p class="employee-muted mb-0">Clear icons for every attendance status this week.</p>
                    </div>
                </div>
                <div class="employee-status-grid">
                    <div class="employee-status-chip"><i class="bx bx-check-circle text-success fs-4"></i> Present <span>{{ $attendanceSummary['Present'] }}</span></div>
                    <div class="employee-status-chip"><i class="bx bx-x-circle text-danger fs-4"></i> Absent <span>{{ $attendanceSummary['Absent'] }}</span></div>
                    <div class="employee-status-chip"><i class="bx bx-calendar-minus text-warning fs-4"></i> On Leave <span>{{ $attendanceSummary['On Leave'] }}</span></div>
                    <div class="employee-status-chip"><i class="bx bx-home-heart text-info fs-4"></i> Work From Home <span>{{ $attendanceSummary['Work From Home'] }}</span></div>
                    <div class="employee-status-chip"><i class="bx bx-time-five text-primary fs-4"></i> Half Day <span>{{ $attendanceSummary['Half Day'] }}</span></div>
                </div>
            </div>

            <div class="row g-4 mb-4" data-live-key="employee-work-charts">
                <div class="col-xl-4 col-lg-6">
                    <div class="employee-panel h-100">
                        <div class="employee-card-header">
                            <h3 class="employee-card-title">Tasks Pie Chart</h3>
                            <span class="employee-icon primary"><i class="bx bx-task"></i></span>
                        </div>
                        <div id="employeeTaskChart" class="employee-chart small">@include('partials.dashboard-status-chart', ['counts' => $dashboardStatusCharts['tasks'] ?? [], 'subject' => 'tasks'])</div>
                    </div>
                </div>
                <div class="col-xl-4 col-lg-6">
                    <div class="employee-panel h-100">
                        <div class="employee-card-header">
                            <h3 class="employee-card-title">Projects Pie Chart</h3>
                            <span class="employee-icon success"><i class="bx bx-briefcase"></i></span>
                        </div>
                        <div id="employeeProjectChart" class="employee-chart small">@include('partials.dashboard-status-chart', ['counts' => $dashboardStatusCharts['projects'] ?? [], 'subject' => 'projects'])</div>
                    </div>
                </div>
                <div class="col-xl-4 col-lg-12">
                    <div class="employee-panel h-100">
                        <div class="employee-card-header">
                            <h3 class="employee-card-title">Tickets Pie Chart</h3>
                            <span class="employee-icon warning"><i class="bx bx-support"></i></span>
                        </div>
                        <div id="employeeTicketChart" class="employee-chart small">@include('partials.dashboard-status-chart', ['counts' => $dashboardStatusCharts['tickets'] ?? [], 'subject' => 'tickets'])</div>
                    </div>
                </div>
            </div>

            <div class="employee-panel mb-4" data-live-key="employee-attendance-rules">
                <div class="employee-card-header">
                    <div>
                        <h3 class="employee-card-title">Attendance Rules & Regulations</h3>
                        <p class="employee-muted mb-0">Readable rules for daily attendance status.</p>
                    </div>
                    <span class="employee-icon success"><i class="bx bx-clipboard"></i></span>
                </div>
                <div class="row g-3">
                    <div class="col-lg-3 col-md-6">
                        <div class="employee-rule">
                            <i class="bx bx-time-five text-warning fs-3 me-2"></i>
                            <span class="employee-rule-text">Clock-in after <strong class="employee-rule-bold">{{ $lateTimeLabel }}</strong> is marked as <strong class="employee-rule-bold">Late</strong>.</span>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="employee-rule">
                            <i class="bx bx-star text-primary fs-3 me-2"></i>
                            <span class="employee-rule-text">Working time below <strong class="employee-rule-bold">{{ $halfDayLabel }}</strong> is marked as <strong class="employee-rule-bold">Half Day</strong>.</span>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="employee-rule">
                            <i class="bx bx-calendar-x text-danger fs-3 me-2"></i>
                            <span class="employee-rule-text">Working time below <strong class="employee-rule-bold">{{ $dayOffLabel }}</strong> is marked as <strong class="employee-rule-bold">Day Off</strong>.</span>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="employee-rule">
                            <i class="bx bxs-plane-alt text-info fs-3 me-2"></i>
                            <span class="employee-rule-text">Approved leave is shown automatically from the leave table.</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ============ MY PROJECTS SECTION ============ -->
            <div class="employee-panel mb-4" data-live-key="employee-projects">
                <div class="employee-card-header d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h3 class="employee-card-title mb-1"><i class="bx bx-folder-open text-primary me-2"></i>My Projects</h3>
                        <p class="employee-muted mb-0">Overview of all assigned projects. Click the action menu (⋮) to view and edit your tasks.</p>
                    </div>
                    <span class="badge bg-primary rounded-pill px-3 py-2 fs-6">{{ ($myProjects ?? collect())->count() }} Projects</span>
                </div>
                <div class="table-responsive">
                    <table class="table employee-table align-middle">
                        <thead>
                            <tr>
                                <th>Project</th>
                                <th>Client / Category</th>
                                <th>Timeline</th>
                                <th>Project Progress</th>
                                <th>My Assigned Tasks</th>
                                <th class="text-center" width="80">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($myProjects ?? [] as $project)
                                @php
                                    $assignedTasks = $project->tasks ?? collect();
                                    $totalAssigned = $assignedTasks->count();
                                    $completedAssigned = $assignedTasks->where('status', 'Completed')->count();
                                    $projStatusClass = match(strtolower((string) $project->status)) {
                                        'completed' => 'bg-success',
                                        'in progress' => 'bg-primary',
                                        'on hold' => 'bg-warning text-dark',
                                        'delayed' => 'bg-danger',
                                        default => 'bg-secondary',
                                    };
                                @endphp
                                <tr data-project-id="{{ $project->id }}">
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar avatar-sm me-2 rounded p-2 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; background: rgba(91, 92, 226, 0.1);">
                                                <i class="bx bx-briefcase text-primary fs-4"></i>
                                            </div>
                                            <div>
                                                <a href="{{ route('projects.show', $project->id) }}" class="fw-bold text-dark text-decoration-none d-block">
                                                    {{ $project->name }}
                                                </a>
                                                <small class="text-muted">{{ $project->project_code ?? 'PROJ-' . $project->id }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="text-dark employee-project-client">{{ $project->client->company_name ?? ($project->client->name ?? 'Internal Project') }}</span>
                                    </td>
                                    <td>
                                        <small class="d-block text-muted">
                                            <i class="bx bx-calendar me-1"></i>{{ $project->start_date ? Carbon::parse($project->start_date)->format('d M, Y') : '--' }}
                                        </small>
                                        <small class="d-block text-dark fw-semibold">
                                            <i class="bx bx-flag me-1 text-danger"></i>{{ $project->deadline ? Carbon::parse($project->deadline)->format('d M, Y') : 'No Deadline' }}
                                        </small>
                                    </td>
                                    <td class="employee-project-progress" style="min-width: 170px;">
                                        <div class="d-flex align-items-center justify-content-between mb-1">
                                            <span class="badge {{ $projStatusClass }} text-capitalize" style="font-size: 0.75rem;">
                                                {{ $project->status ?? 'Not Started' }}
                                            </span>
                                            <small class="fw-bold text-dark">{{ $project->completion_percent ?? 0 }}%</small>
                                        </div>
                                        <div class="progress" style="height: 6px;">
                                            <div class="progress-bar {{ $projStatusClass }}" role="progressbar" style="width: {{ max(0, min(100, $project->completion_percent ?? 0)) }}%;" aria-valuenow="{{ $project->completion_percent ?? 0 }}" aria-valuemin="0" aria-valuemax="100"></div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="badge bg-light text-primary border fs-7 fw-semibold">
                                                {{ $totalAssigned }} {{ Str::plural('Task', $totalAssigned) }}
                                            </span>
                                            @if($totalAssigned > 0)
                                                <small class="text-muted">({{ $completedAssigned }} completed)</small>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-light border rounded-circle shadow-none p-0 d-inline-flex align-items-center justify-content-center" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="width: 32px; height: 32px;" title="Project Options">
                                                <i class="bx bx-dots-vertical-rounded fs-4 text-secondary"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow border-0 py-1" style="border-radius: 12px; min-width: 150px; z-index: 1050;">
                                                <li>
                                                    <button type="button" class="dropdown-item d-flex align-items-center py-2 text-primary fw-semibold" data-bs-toggle="modal" data-bs-target="#projectTasksModal_{{ $project->id }}">
                                                        <i class="bx bx-task me-2 fs-5"></i> My Tasks
                                                    </button>
                                                </li>
                                            </ul>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-5">
                                        <div class="text-muted">
                                            <i class="bx bx-folder fs-1 text-secondary mb-2"></i>
                                            <p class="mb-0">No assigned projects found.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <!-- ============ END MY PROJECTS SECTION ============ -->

            <div class="row g-4 mb-4" data-live-key="employee-work-tables">
                <div class="col-xl-6">
                    <div class="employee-table-card h-100">
                        <div class="employee-table-head">
                            <a href="{{ route('tasks.index') }}" class="text-decoration-none"><h3 class="employee-card-title mb-0">My Tasks</h3></a>
                            <span class="employee-icon primary"><i class="bx bx-list-check"></i></span>
                        </div>
                        <div class="table-responsive">
                            <table class="table employee-table">
                                <thead>
                                    <tr>
                                        <th>Task#</th>
                                        <th>Task</th>
                                        <th>Status</th>
                                        <th>Due Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($myTasks as $task)
                                        <tr>
                                            <td>#{{ $task->id }}</td>
                                            <td class="fw-semibold">{{ $task->title }}</td>
                                            <td>
                                                @if($task->status == 'completed')
                                                    <span class="badge bg-success">Completed</span>
                                                @elseif($task->status == 'Doing')
                                                    <span class="badge bg-primary">Doing</span>
                                                @elseif($task->status == 'Incomplete')
                                                    <span class="badge bg-danger">Incomplete</span>
                                                @else
                                                    <span class="badge bg-warning">{{ $task->status }}</span>
                                                @endif
                                            </td>
                                            <td>{{ $task->due_date ? Carbon::parse($task->due_date)->format('d-m-Y') : 'NA' }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center py-4">No tasks assigned</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-xl-6">
                    <div class="employee-table-card h-100">
                        <div class="employee-table-head d-flex align-items-center justify-content-between">
                            <a href="{{ route('tickets.index') }}" class="text-decoration-none"><h3 class="employee-card-title mb-0">Support Tickets</h3></a>
                            <span class="employee-icon warning"><i class="bx bx-message-detail"></i></span>
                        </div>
                        <div class="table-responsive">
                            <table class="table employee-table align-middle">
                                <thead>
                                    <tr>
                                        <th>Ticket#</th>
                                        <th>Subject & Project</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($myTickets as $ticket)
                                        <tr>
                                            <td class="fw-bold">#{{ $ticket->id }}</td>
                                            <td>
                                                <div class="fw-semibold text-dark">{{ Str::limit($ticket->subject, 32) }}</div>
                                                <small class="text-muted"><i class="bx bx-folder"></i> {{ $ticket->project?->name ?? 'General Support' }}</small>
                                            </td>
                                            <td>
                                                @if(strtolower((string)$ticket->status) == 'open')
                                                    <span class="badge bg-warning text-dark">Open</span>
                                                @elseif(strtolower((string)$ticket->status) == 'reopened')
                                                    <span class="badge bg-danger">REOPENED</span>
                                                @elseif(strtolower((string)$ticket->status) == 'resolved')
                                                    <span class="badge bg-success">Resolved</span>
                                                @elseif(strtolower((string)$ticket->status) == 'closed')
                                                    <span class="badge bg-secondary">Closed</span>
                                                @else
                                                    <span class="badge bg-info">{{ ucfirst($ticket->status) }}</span>
                                                @endif
                                            </td>
                                            <td>
                                                <a href="{{ route('tickets.show', $ticket->id) }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                                    <i class="bx bx-show-alt me-1"></i> View
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center py-4 text-muted">No assigned tickets found</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4 mb-4" data-live-key="employee-attendance-calendar">
                <div class="col-xl-5">
                    <div class="employee-panel h-100">
                        <div class="employee-card-header">
                            <div>
                                <h3 class="employee-card-title">Today Attendance</h3>
                                <p class="employee-muted mb-0">Current day clock details.</p>
                            </div>
                            <span class="employee-icon info"><i class="bx bx-time"></i></span>
                        </div>
                        <div class="row g-3">
                            <div class="col-sm-4">
                                <div class="employee-label">Clock In</div>
                                <div class="fw-bold fs-5">{{ $clockInLabel }}</div>
                            </div>
                            <div class="col-sm-4">
                                <div class="employee-label">Clock Out</div>
                                <div class="fw-bold fs-5">{{ $clockOutLabel }}</div>
                            </div>
                            <div class="col-sm-4">
                                <div class="employee-label">Status</div>
                                <div class="fw-bold fs-5">{{ $todayStatus }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-7">
                    <div class="employee-panel h-100">
                        <div class="employee-card-header">
                            <div>
                                <h3 class="employee-card-title">My Calendar</h3>
                                <p class="employee-muted mb-0">{{ ($weekDays->first()['date'] ?? now()->startOfWeek())->format('M d') }} - {{ ($weekDays->last()['date'] ?? now()->endOfWeek())->format('M d, Y') }}</p>
                            </div>
                            <span class="employee-icon primary"><i class="bx bx-calendar"></i></span>
                        </div>
                        <div class="employee-calendar-list">
                            @php
                                $calendarBadges = ['present' => 'bg-success', 'late' => 'bg-warning', 'half_day' => 'bg-primary', 'absent' => 'bg-danger', 'holiday' => 'bg-info', 'leave' => 'bg-warning', 'unpaid_leave' => 'bg-warning', 'day_off' => 'bg-secondary'];
                            @endphp
                            @foreach($weekDays as $day)
                                @php
                                    $entry = $day['daily']->last();
                                    $calendarStatus = $day['status'] === 'not_marked' ? 'No Entry' : ($day['status'] === 'not_joined' ? 'Before joining' : ucfirst(str_replace('_', ' ', $day['status'])));
                                @endphp
                                <div class="employee-calendar-row" data-live-key="employee-calendar-{{ $day['key'] }}">
                                    <span class="fw-bold">{{ $day['date']->format('l, F d, Y') }}</span>
                                    <span>
                                        <span class="badge {{ $calendarBadges[$day['status']] ?? 'bg-secondary' }}">{{ $calendarStatus }}</span>
                                        @if($day['wfh'])<span class="badge bg-info ms-1">WFH</span>@endif
                                        @if ($entry)
                                            <small class="text-muted ms-2">In: {{ $entry->clock_in ?? 'NA' }} | Out: {{ $entry->clock_out ?? 'NA' }}</small>
                                        @endif
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4" data-live-key="employee-people">
                <div class="col-xl-3 col-md-6">
                    <div class="employee-panel h-100">
                        <div class="employee-card-header">
                            <h3 class="employee-card-title">Birthdays Today</h3>
                            <span class="employee-icon warning"><i class="bx bx-cake"></i></span>
                        </div>
                        <div class="employee-people-list">
                            @forelse($birthdaysToday as $emp)
                                <div class="employee-people-item"><span>{{ $emp->user->name ?? 'N/A' }}</span><strong>{{ Carbon::parse($emp->dob)->format('d M') }}</strong></div>
                            @empty
                                <p class="employee-empty">No record found.</p>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6">
                    <div class="employee-panel h-100">
                        <div class="employee-card-header">
                            <h3 class="employee-card-title">Appreciations</h3>
                            <span class="employee-icon success"><i class="bx bx-award"></i></span>
                        </div>
                        <div class="employee-people-list">
                            @forelse($appreciations as $award)
                                <div class="employee-people-item"><span>{{ $award->user->name ?? 'N/A' }}</span><strong>{{ $award->title }}</strong></div>
                            @empty
                                <p class="employee-empty">No record found.</p>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6">
                    <div class="employee-panel h-100">
                        <div class="employee-card-header">
                            <h3 class="employee-card-title">On Leave Today</h3>
                            <span class="employee-icon info"><i class="bx bx-calendar-minus"></i></span>
                        </div>
                        <div class="employee-people-list">
                            @forelse($onLeaveToday as $leave)
                                <div class="employee-people-item"><span>{{ $leave->user->name ?? 'N/A' }}</span><strong>{{ $leave->type }}</strong></div>
                            @empty
                                <p class="employee-empty">No record found.</p>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6">
                    <div class="employee-panel h-100">
                        <div class="employee-card-header">
                            <h3 class="employee-card-title">Joinings & Anniversaries</h3>
                            <span class="employee-icon danger"><i class="bx bx-party"></i></span>
                        </div>
                        <div class="employee-joinings-anniversaries">
                        <p class="fw-bold mb-2">Today's Joinings</p>
                        @forelse($todaysJoinings as $emp)
                            <div class="employee-people-item"><span>{{ $emp->user->name ?? 'N/A' }}</span></div>
                        @empty
                            <p class="employee-empty mb-3">No record found.</p>
                        @endforelse

                        <p class="fw-bold mt-3 mb-2">Work Anniversaries</p>
                        @forelse($workAnniversaries as $emp)
                            <div class="employee-people-item"><span>{{ $emp->user->name ?? 'N/A' }}</span><strong>{{ number_format(Carbon::parse($emp->joining_date)->diffInYears(), 3, '.', '') }} year(s)</strong></div>
                        @empty
                            <p class="employee-empty">No record found.</p>
                        @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- ============ PROJECT TASKS MODALS FOR EMPLOYEE ============ -->
<script>
window.saveEmployeeTask = function(submitBtn, taskId) {
    try {
        var form = submitBtn ? submitBtn.closest('form') : document.querySelector('form[data-task-id="' + taskId + '"]');
        if (!form) return;

        var originalHtml = submitBtn ? submitBtn.innerHTML : 'Save';
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Saving...';
        }

        var tokenMeta = document.querySelector('meta[name="csrf-token"]');
        var csrfToken = tokenMeta ? tokenMeta.getAttribute('content') : (form.querySelector('input[name="_token"]')?.value || '{{ csrf_token() }}');
        var statusVal = form.querySelector('select[name="status"]')?.value || 'To Do';
        var progressVal = form.querySelector('input[name="progress"]')?.value || 0;
        var remarksVal = form.querySelector('input[name="remarks"]')?.value || '';

        fetch('/tasks/' + taskId + '/update-status', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({
                status: statusVal,
                progress: progressVal,
                remarks: remarksVal
            })
        })
        .then(function(res) {
            return res.json().then(function(data) {
                return { ok: res.ok, status: res.status, data: data };
            }).catch(function() {
                return { ok: res.ok, status: res.status, data: { success: false, message: 'Server response error (' + res.status + ')' } };
            });
        })
        .then(function(result) {
            var data = result.data;
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalHtml;
            }

                if (result.ok && data && data.success) {
                    var taskCard = document.getElementById('task_card_' + taskId);
                    if (taskCard) {
                        var badge = taskCard.querySelector('.task-current-status-badge');
                        if (badge) badge.textContent = data.status || statusVal;
                        var disp = taskCard.querySelector('.task-progress-display');
                        if (disp) disp.textContent = (data.progress !== undefined ? data.progress : progressVal) + '%';
                    }

                    // Update project row in table
                    if (data.project_id) {
                        var projRow = document.querySelector('tr[data-project-id="' + data.project_id + '"]');
                        if (projRow) {
                            if (data.project_progress !== undefined) {
                                var pBar = projRow.querySelector('.progress-bar');
                                if (pBar) pBar.style.width = data.project_progress + '%';
                                var pSmall = projRow.querySelector('small.fw-bold');
                                if (pSmall) pSmall.textContent = data.project_progress + '%';
                            }
                            if (data.project_status) {
                                var sBadge = projRow.querySelector('.badge');
                                if (sBadge) {
                                    sBadge.textContent = data.project_status.replace(/\b\w/g, function(l) { return l.toUpperCase(); });
                                }
                            }
                        }
                    }

                    if (submitBtn) {
                        submitBtn.classList.remove('btn-primary');
                        submitBtn.classList.add('btn-success');
                        submitBtn.innerHTML = '<i class="bx bx-check me-1"></i> Saved!';
                        setTimeout(function() {
                            submitBtn.classList.remove('btn-success');
                            submitBtn.classList.add('btn-primary');
                            submitBtn.innerHTML = originalHtml;
                        }, 2000);
                    }
                } else {
                var errMsg = (data && data.message) ? data.message : ('Failed to update task (status ' + result.status + ').');
                alert(errMsg);
            }
        })
        .catch(function(err) {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalHtml;
            }
            console.error("Task update error:", err);
            alert('Network error while updating task: ' + err.message);
        });
    } catch (ex) {
        console.error("Save task exception:", ex);
        alert('Exception: ' + ex.message);
        if (submitBtn) submitBtn.disabled = false;
    }
};
</script>
@foreach($myProjects ?? [] as $project)
<div class="modal fade" id="projectTasksModal_{{ $project->id }}" tabindex="-1" aria-labelledby="projectTasksModalLabel_{{ $project->id }}" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
            <div class="modal-header bg-light border-bottom py-3 px-4">
                <div>
                    <h5 class="modal-title fw-bold text-dark mb-0" id="projectTasksModalLabel_{{ $project->id }}">
                        <i class="bx bx-folder text-primary me-2"></i>My Tasks &mdash; {{ $project->name }}
                    </h5>
                    <small class="text-muted">{{ $project->project_code ?? 'PROJ-' . $project->id }} &bull; Update status and progress for your assigned deliverables</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                @php
                    $pTasks = $project->tasks ?? collect();
                @endphp
                @if($pTasks->isEmpty())
                    <div class="text-center py-5">
                        <i class="bx bx-check-circle fs-1 text-success mb-2"></i>
                        <p class="mb-0 text-muted">You have no tasks assigned in this project yet.</p>
                    </div>
                @else
                    <div class="d-flex flex-column gap-3">
                        @foreach($pTasks as $pTask)
                            <div class="p-3 border rounded-3 bg-white shadow-sm task-item-card" id="task_card_{{ $pTask->id }}" data-task-id="{{ $pTask->id }}">
                                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                    <div class="flex-grow-1">
                                        <div class="d-flex align-items-center gap-2 mb-1">
                                            <span class="badge bg-primary text-white font-monospace">{{ $pTask->task_short_code ?? '#TASK-' . $pTask->id }}</span>
                                            <h6 class="fw-bold text-dark mb-0">{{ $pTask->title }}</h6>
                                        </div>
                                        @if($pTask->description)
                                            <p class="text-muted small mb-2 text-truncate" style="max-width: 500px;" title="{{ strip_tags($pTask->description) }}">
                                                {{ Str::limit(strip_tags($pTask->description), 100) }}
                                            </p>
                                        @endif
                                        <div class="d-flex flex-wrap align-items-center gap-3 text-muted" style="font-size: 0.8rem;">
                                            <span><i class="bx bx-calendar me-1"></i>Due: <strong>{{ $pTask->due_date ? Carbon::parse($pTask->due_date)->format('d M, Y') : 'No due date' }}</strong></span>
                                            <span>Priority: <span class="badge bg-light text-dark border text-capitalize">{{ $pTask->priority ?? 'Medium' }}</span></span>
                                            <span>Current Status: <span class="badge bg-info text-white task-current-status-badge">{{ $pTask->status ?? 'To Do' }}</span></span>
                                        </div>
                                    </div>
                                </div>

                                <div class="p-3 rounded-2 bg-light border mt-2">
                                    <form class="employee-task-update-form" data-task-id="{{ $pTask->id }}" method="POST" action="javascript:void(0);" onsubmit="event.preventDefault(); return false;">
                                        @csrf
                                        <div class="row g-3 align-items-center">
                                            <!-- Status Select -->
                                            <div class="col-md-4">
                                                <label class="form-label small fw-bold mb-1">Task Status</label>
                                                <select name="status" class="form-select form-select-sm task-status-select" required>
                                                    @foreach(['Incomplete', 'To Do', 'Doing', 'Waiting for Approval', 'Completed'] as $st)
                                                        <option value="{{ $st }}" {{ ($pTask->status ?? 'To Do') === $st ? 'selected' : '' }}>{{ $st }}</option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <!-- Progress Slider & Value -->
                                            <div class="col-md-5">
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <label class="form-label small fw-bold mb-0">Progress</label>
                                                    <span class="badge bg-primary rounded-pill task-progress-display fw-bold px-2 py-1 fs-7">{{ $pTask->progress ?? 0 }}%</span>
                                                </div>
                                                <div class="d-flex align-items-center gap-2">
                                                    <input type="range" class="form-range task-progress-range" min="0" max="100" step="5" value="{{ $pTask->progress ?? 0 }}" name="progress" oninput="const d = this.closest('.col-md-5')?.querySelector('.task-progress-display'); if (d) d.textContent = this.value + '%';">
                                                </div>
                                            </div>

                                            <!-- Save Button -->
                                            <div class="col-md-3 d-flex align-items-end">
                                                <button type="button" class="btn btn-sm btn-primary w-100 py-1 save-task-btn" onclick="saveEmployeeTask(this, {{ $pTask->id }})">
                                                    <i class="bx bx-check me-1"></i> Save Changes
                                                </button>
                                            </div>

                                            <!-- Remarks input -->
                                            <div class="col-12 mt-2">
                                                <input type="text" name="remarks" class="form-control form-control-sm task-remarks-input" placeholder="Add optional remarks / deliverables note..." value="{{ $pTask->remarks ?? '' }}">
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="modal-footer bg-light border-top py-2 px-4">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endforeach
<!-- ============ END PROJECT TASKS MODALS ============ -->
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const welcomeOverlay = document.getElementById('employeeWelcomeOverlay');
        const welcomeCard = document.getElementById('employeeWelcomeCard');
        const welcomeClose = document.getElementById('employeeWelcomeClose');
        const welcomeCountdown = document.getElementById('welcomeCountdown');
        const welcomeProgressBar = document.getElementById('welcomeProgressBar');
        const welcomeConfetti = document.getElementById('welcomeConfetti');
        const welcomeCelebrationSound = document.getElementById('welcomeCelebrationSound');

        if (welcomeOverlay && welcomeCard) {
            const welcomeDuration = 60;
            let remaining = welcomeDuration;
            let countdownTimer = null;
            let welcomeSeenMarked = false;

            const formatCountdown = seconds => {
                const minutes = String(Math.floor(seconds / 60)).padStart(2, '0');
                const secs = String(seconds % 60).padStart(2, '0');
                return `${minutes}:${secs}`;
            };

            const createConfetti = () => {
                if (!welcomeConfetti) {
                    return;
                }

                const colors = ['#ffffff', '#bbf7d0', '#38bdf8', '#facc15', '#fb7185', '#C7D2FE'];
                for (let i = 0; i < 72; i++) {
                    const piece = document.createElement('i');
                    piece.style.left = `${Math.random() * 100}%`;
                    piece.style.background = colors[i % colors.length];
                    piece.style.animationDelay = `${Math.random() * 4}s`;
                    piece.style.animationDuration = `${3.6 + Math.random() * 3.2}s`;
                    welcomeConfetti.appendChild(piece);
                }
            };

            const playCelebrationSound = () => {
                if (!welcomeCelebrationSound) {
                    return;
                }

                welcomeCelebrationSound.loop = false;
                welcomeCelebrationSound.volume = 0.45;
                welcomeCelebrationSound.play().catch(() => {});
            };

            const stopCelebrationSound = () => {
                if (!welcomeCelebrationSound) {
                    return;
                }

                welcomeCelebrationSound.pause();
                welcomeCelebrationSound.currentTime = 0;
            };

            const showPolicy = () => {
                welcomeCard.classList.add('show-policy');
                if (welcomeCountdown) {
                    welcomeCountdown.textContent = '00:00';
                }
                if (welcomeProgressBar) {
                    welcomeProgressBar.style.width = '100%';
                }
                stopCelebrationSound();
            };

            const markWelcomeSeen = () => {
                if (welcomeSeenMarked || !welcomeOverlay.dataset.seenUrl) {
                    return Promise.resolve();
                }

                welcomeSeenMarked = true;

                return fetch(welcomeOverlay.dataset.seenUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                    },
                    body: JSON.stringify({})
                }).catch(() => {});
            };

            const closeWelcome = () => {
                welcomeOverlay.classList.add('is-hidden');
                if (countdownTimer) {
                    clearInterval(countdownTimer);
                    countdownTimer = null;
                }
                stopCelebrationSound();
                markWelcomeSeen();
            };

            createConfetti();
            markWelcomeSeen();
            playCelebrationSound();
            welcomeCelebrationSound?.addEventListener('ended', stopCelebrationSound);

            countdownTimer = setInterval(() => {
                remaining -= 1;
                if (welcomeCountdown) {
                    welcomeCountdown.textContent = formatCountdown(Math.max(remaining, 0));
                }
                if (welcomeProgressBar) {
                    welcomeProgressBar.style.width = `${((welcomeDuration - remaining) / welcomeDuration) * 100}%`;
                }

                if (remaining <= 0) {
                    clearInterval(countdownTimer);
                    countdownTimer = null;
                    showPolicy();
                }
            }, 1000);

            welcomeClose?.addEventListener('click', closeWelcome);
            document.addEventListener('keydown', event => {
                if (event.key === 'Escape' && !welcomeOverlay.classList.contains('is-hidden')) {
                    closeWelcome();
                }
            });
            window.addEventListener('pagehide', stopCelebrationSound);
            document.addEventListener('visibilitychange', () => {
                if (document.hidden) {
                    stopCelebrationSound();
                }
            });
        }

        const officeLocation = {
            lat: @json($officeLatitude),
            lng: @json($officeLongitude),
            radius: @json($officeRadiusMeters),
            address: @json($officeAddress)
        };

        const clockInForm = document.getElementById('employeeClockInForm');
        const isWfhUser = clockInForm?.dataset?.userWfh === '1';
        const clockInButton = document.getElementById('employeeClockInButton');
        const requirementStatus = document.getElementById('clockRequirementStatus');
        const modal = document.getElementById('clockCameraModal');
        const video = document.getElementById('clockCameraVideo');
        const canvas = document.getElementById('clockCameraCanvas');
        const photo = document.getElementById('clockCameraPhoto');
        const preview = document.getElementById('clockCameraPreview');
        const closeCamera = document.getElementById('clockCameraClose');
        const flipCamera = document.getElementById('clockCameraFlip');
        const captureCamera = document.getElementById('clockCameraCapture');
        const retakeCamera = document.getElementById('clockCameraRetake');
        const useCamera = document.getElementById('clockCameraUse');
        const latitudeInput = document.getElementById('clockInLatitude');
        const longitudeInput = document.getElementById('clockInLongitude');
        const accuracyInput = document.getElementById('clockInAccuracy');
        const addressInput = document.getElementById('clockInAddress');
        const selfieInput = document.getElementById('clockInSelfie');
        const timezoneInput = document.getElementById('clockInTimezone');
        let cameraStream = null;
        let cameraFacingMode = 'user';
        let capturedSelfie = '';
        let canSubmitClockIn = false;

        const setClockStatus = (message, type = 'info') => {
            if (!requirementStatus) {
                return;
            }

            const icon = type === 'success' ? 'bx-check-circle' : (type === 'error' ? 'bx-error-circle' : 'bx-info-circle');
            const className = type === 'error' ? 'clock-status-line is-error' : 'clock-status-line';
            requirementStatus.innerHTML = `<div class="${className}"><i class="bx ${icon}"></i><span>${message}</span></div>`;
        };

        const stopCamera = () => {
            if (cameraStream) {
                cameraStream.getTracks().forEach(track => track.stop());
                cameraStream = null;
            }
        };

        const startCamera = async () => {
            stopCamera();
            capturedSelfie = '';
            preview?.classList.remove('has-photo');
            if (photo) {
                photo.removeAttribute('src');
                photo.style.display = 'none';
            }
            if (video) {
                video.style.display = 'block';
                video.style.transform = cameraFacingMode === 'user' ? 'scaleX(-1)' : 'scaleX(1)';
            }
            if (canvas) {
                canvas.style.display = 'none';
            }

            const constraintsList = [
                { video: { facingMode: { exact: cameraFacingMode }, width: { ideal: 1280 }, height: { ideal: 960 } }, audio: false },
                { video: { facingMode: cameraFacingMode, width: { ideal: 1280 }, height: { ideal: 960 } }, audio: false },
                { video: { facingMode: cameraFacingMode }, audio: false },
                { video: true, audio: false }
            ];

            let stream = null;
            for (const constraints of constraintsList) {
                try {
                    stream = await window.PMSClockCapture.camera(constraints, () => modal?.classList.contains('is-open'));
                    if (stream) break;
                } catch (e) {
                    if (['NotAllowedError', 'SecurityError', 'NotReadableError', 'TimeoutError', 'Error'].includes(e.name)) throw e;
                    // Retry only a different camera constraint.
                }
            }

            if (!stream) {
                throw new Error('Unable to access camera');
            }

            cameraStream = stream;
            if (video) {
                video.srcObject = cameraStream;
                try {
                    await window.PMSClockCapture.play(video);
                } catch (e) {}
            }
        };

        const openCamera = async () => {
            if (!modal) {
                return;
            }

            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
            await startCamera();
        };

        const closeCameraModal = () => {
            stopCamera();
            modal?.classList.remove('is-open');
            modal?.setAttribute('aria-hidden', 'true');
            preview?.classList.remove('has-photo');
            if (photo) {
                photo.removeAttribute('src');
                photo.style.display = 'none';
            }
            if (video) {
                video.style.display = 'block';
            }
            if (canvas) {
                canvas.style.display = 'none';
            }
        };

        const requestLocation = () => window.PMSClockCapture.location();

        const compactAddress = address => {
            if (!address || typeof address !== 'object') {
                return '';
            }

            const parts = [
                address.road,
                address.neighbourhood || address.suburb || address.quarter,
                address.city || address.town || address.village || address.municipality,
                address.county || address.state_district,
                address.state,
                address.postcode
            ];

            return [...new Set(parts.filter(Boolean))]
                .join(', ')
                .slice(0, 180);
        };

        const reverseGeocodeLocation = async (lat, lng) => {
            const url = new URL('https://nominatim.openstreetmap.org/reverse');
            url.searchParams.set('format', 'jsonv2');
            url.searchParams.set('lat', lat);
            url.searchParams.set('lon', lng);
            url.searchParams.set('zoom', '18');
            url.searchParams.set('addressdetails', '1');

            const data = await window.PMSClockCapture.json(url.toString(), {
                headers: {
                    'Accept': 'application/json'
                }
            });
            return compactAddress(data.address) || (data.display_name || '').slice(0, 180);
        };



        if (clockInForm) {
            clockInForm.addEventListener('submit', async event => {
                if (canSubmitClockIn) {
                    return;
                }

                event.preventDefault();

                try {
                    if (!isWfhUser && (officeLocation.lat === null || officeLocation.lng === null || officeLocation.lat === '' || officeLocation.lng === '')) {
                        setClockStatus(window.PMSClockCapture.checkClockLocation(officeLocation, false, null).message, 'error');
                        return;
                    }

                    clockInButton.disabled = true;
                    if (useCamera) useCamera.disabled = true;
                    let locationRejected = false;
                    const cameraReady = openCamera();
                    cameraReady.catch(error => {
                        if (locationRejected) return;
                        closeCameraModal();
                        setClockStatus(window.PMSClockCapture.cameraError(error), 'error');
                    });
                    setClockStatus('Detecting location...', 'info');

                    let currentLat = null;
                    let currentLng = null;
                    let positionAccuracy = 0;
                    let locationLabel = isWfhUser ? 'Work From Home' : (officeLocation.address || 'Company Office');
                    let coords = null;

                    try {
                        const position = await requestLocation();
                        coords = position.coords;
                        currentLat = coords.latitude;
                        currentLng = coords.longitude;
                        positionAccuracy = Math.round(coords.accuracy || 0);
                    } catch (locErr) {
                        console.warn('Geolocation permission error or unavailable:', locErr);
                    }

                    const geoCheck = window.PMSClockCapture.checkClockLocation(officeLocation, isWfhUser, coords);
                    if (!geoCheck.allowed) {
                        locationRejected = true;
                        closeCameraModal();
                        selfieInput.value = '';
                        canSubmitClockIn = false;
                        setClockStatus(geoCheck.message, 'error');
                        return;
                    }

                    if (coords) {
                        const distText = geoCheck.distance !== null ? ` (${geoCheck.distance.toFixed(1)}m from office)` : '';
                        const coordinateLabel = `${currentLat.toFixed(8)}, ${currentLng.toFixed(8)}${distText}`;
                        try {
                            const placeName = await reverseGeocodeLocation(currentLat, currentLng);
                            locationLabel = placeName ? `${placeName} | ${coordinateLabel}` : `Current location: ${coordinateLabel}`;
                        } catch (lookupError) {
                            locationLabel = `Current location: ${coordinateLabel}`;
                        }
                        latitudeInput.value = currentLat.toFixed(8);
                        longitudeInput.value = currentLng.toFixed(8);
                        accuracyInput.value = positionAccuracy;
                    } else {
                        latitudeInput.value = '';
                        longitudeInput.value = '';
                        accuracyInput.value = '';
                    }
                    addressInput.value = locationLabel;

                    // 2. Open the camera; permission errors must not clock in
                    try {
                        setClockStatus('Opening camera for selfie photo...', 'info');
                        await cameraReady; if (useCamera) useCamera.disabled = false;
                        if (capturedSelfie && modal?.classList.contains('is-open')) useCamera?.click();
                    } catch (camErr) {
                        console.warn('Camera permission error or unavailable:', camErr);
                        closeCameraModal();
                        setClockStatus(window.PMSClockCapture.cameraError(camErr), 'error');
                        selfieInput.value = '';
                        canSubmitClockIn = false;
                    }
                } catch (error) {
                    console.error('Clock in error:', error);
                    selfieInput.value = '';
                    canSubmitClockIn = false;
                    setClockStatus('Camera access and a captured photo are required to clock in.', 'error');
                } finally {
                    if (!canSubmitClockIn) clockInButton.disabled = false;
                }
            });
        }

        closeCamera?.addEventListener('click', closeCameraModal);

        flipCamera?.addEventListener('click', async () => {
            cameraFacingMode = cameraFacingMode === 'user' ? 'environment' : 'user';
            try {
                await startCamera();
            } catch (error) {
                cameraFacingMode = cameraFacingMode === 'user' ? 'environment' : 'user';
                setClockStatus('Camera flip failed. Switched to primary camera.', 'error');
            }
        });

        captureCamera?.addEventListener('click', () => {
            if (!video || !canvas || !photo) {
                return;
            }

            const width = video.videoWidth || 960;
            const height = video.videoHeight || 720;
            canvas.width = width;
            canvas.height = height;

            const ctx = canvas.getContext('2d');
            ctx.clearRect(0, 0, width, height);

            if (cameraFacingMode === 'user') {
                ctx.translate(width, 0);
                ctx.scale(-1, 1);
            }

            ctx.drawImage(video, 0, 0, width, height);
            capturedSelfie = canvas.toDataURL('image/jpeg', 0.92);
            photo.src = capturedSelfie;
            preview?.classList.add('has-photo');
            if (video) {
                video.style.display = 'none';
            }
            if (photo) {
                photo.style.display = 'block';
            }
            if (canvas) {
                canvas.style.display = 'none';
            }
            // Location preparation submits an early photo once its fields are ready.
            if (clockAction === 'in' && useCamera && !useCamera.disabled) useCamera.click();
        });

        retakeCamera?.addEventListener('click', () => {
            capturedSelfie = '';
            if (photo) {
                photo.removeAttribute('src');
                photo.style.display = 'none';
            }
            if (video) {
                video.style.display = 'block';
            }
            if (canvas) {
                canvas.style.display = 'none';
            }
            preview?.classList.remove('has-photo');
        });



        const clockOutForm = document.getElementById('employeeClockOutForm');
        let clockAction = 'in';
        let openingClockOutCamera = false;
        clockOutForm?.addEventListener('submit', async event => {
            event.preventDefault();
            if (openingClockOutCamera) return;
            openingClockOutCamera = true;
            clockAction = 'out';
            const button = clockOutForm.querySelector('button[type="submit"]');
            if (button) button.disabled = true;
            try {
                document.getElementById('clockOutSelfie').value = '';
                setClockStatus('Capture your photo to complete clock out.', 'info');
                await openCamera();
            } catch (error) {
                closeCameraModal();
                setClockStatus('Allow camera access and capture a photo to clock out.', 'error');
                alert('Allow camera access and capture a photo to clock out.');
            } finally {
                openingClockOutCamera = false;
                if (button) button.disabled = false;
            }
        });

        useCamera?.addEventListener('click', () => {
            if (clockAction === 'out') {
                if (!capturedSelfie) {
                    alert('Capture your photo before clocking out.');
                    return;
                }
                document.getElementById('clockOutSelfie').value = capturedSelfie;
                document.getElementById('clockOutTimezone').value = window.PMSTime.timeZone;
                closeCameraModal();
                window.PMSClockCapture.submit(clockOutForm);
                return;
            }

            if (!capturedSelfie) {
                setClockStatus('Capture your attendance photo before continuing.', 'error');
                return;
            }
            selfieInput.value = capturedSelfie;

            if (timezoneInput) {
                timezoneInput.value = window.PMSTime.timeZone;
            }
            canSubmitClockIn = true;
            setClockStatus('Photo ready. Completing clock in...', 'success');
            closeCameraModal();
            window.PMSClockCapture.submit(clockInForm).then(saved => {
                if (!saved) { canSubmitClockIn = false; clockInButton.disabled = false; }
            });
        });



        const istClock = document.getElementById('employeeIstClock');
        const workTimer = document.getElementById('employeeWorkTimer');
        const liveTime = document.getElementById('employeeLiveTime');
        const liveDate = document.getElementById('employeeLiveDate');
        const heroTime = document.getElementById('employeeHeroTime');
        const heroDate = document.getElementById('employeeHeroDate');
        const clockZoneLabel = document.getElementById('employeeClockZoneLabel');
        const employeeTimeZone = window.PMSTime.timeZone;

        if (clockZoneLabel) {
            clockZoneLabel.textContent = employeeTimeZone === 'Asia/Kolkata' ? 'IST Time' : `${employeeTimeZone.split('/').pop().replace('_', ' ')} Time`;
        }

        const formatLocalTime = (date, includeSeconds = true) => {
            try {
                const options = {
                    timeZone: employeeTimeZone,
                    hour: '2-digit',
                    minute: '2-digit',
                    second: includeSeconds ? '2-digit' : undefined
                };
                const formatted = new Intl.DateTimeFormat('en-IN', options).format(date);
                return formatted.replace(/[\u202f\u00a0]/g, ' ').replace(/\b(am|pm)\b/gi, match => match.toUpperCase());
            } catch (e) {
                let h = date.getHours();
                const m = String(date.getMinutes()).padStart(2, '0');
                const s = String(date.getSeconds()).padStart(2, '0');
                const ampm = h >= 12 ? 'PM' : 'AM';
                h = h % 12 || 12;
                const hStr = String(h).padStart(2, '0');
                return includeSeconds ? `${hStr}:${m}:${s} ${ampm}` : `${hStr}:${m} ${ampm}`;
            }
        };

        const formatLocalDate = (date) => {
            try {
                const parts = new Intl.DateTimeFormat('en-US', {
                    timeZone: window.PMSTime.timeZone,
                    weekday: 'long',
                    day: '2-digit',
                    month: 'short',
                    year: 'numeric'
                }).formatToParts(date);

                let weekday = '', day = '', month = '', year = '';
                for (const p of parts) {
                    if (p.type === 'weekday') weekday = p.value;
                    else if (p.type === 'day') day = p.value;
                    else if (p.type === 'month') month = p.value;
                    else if (p.type === 'year') year = p.value;
                }
                return `${weekday}, ${day} ${month} ${year}`;
            } catch (e) {
                return window.PMSTime.format(date, {year: 'numeric', month: 'short', day: '2-digit'});
            }
        };

        const updateClockWidgets = () => {
            const now = window.PMSTime.now();
            // A live dashboard refresh may insert new clock nodes after clock-in.
            // Always update the visible nodes rather than detached originals.
            const istClock = document.getElementById('employeeIstClock');
            const workTimer = document.getElementById('employeeWorkTimer');
            const liveTime = document.getElementById('employeeLiveTime');
            const liveDate = document.getElementById('employeeLiveDate');
            const heroTime = document.getElementById('employeeHeroTime');
            const heroDate = document.getElementById('employeeHeroDate');

            if (liveTime) {
                liveTime.textContent = formatLocalTime(now, false);
            }

            if (liveDate) {
                liveDate.textContent = formatLocalDate(now);
            }

            if (heroTime) {
                heroTime.textContent = formatLocalTime(now, true);
            }

            if (heroDate) {
                heroDate.textContent = formatLocalDate(now);
            }

            if (istClock) {
                istClock.textContent = formatLocalTime(now, true);
            }

            document.querySelectorAll('[data-live-clock="time"]').forEach(el => {
                if (el !== heroTime && el !== istClock) el.textContent = formatLocalTime(now, true);
            });

            document.querySelectorAll('[data-live-clock="date"]').forEach(el => {
                if (el !== heroDate) el.textContent = formatLocalDate(now);
            });

            if (workTimer && (workTimer.dataset.clockIn || workTimer.dataset.rawTime)) {
                if (workTimer.dataset.fixedDuration) {
                    workTimer.textContent = workTimer.dataset.fixedDuration;
                    return;
                }

                const parseTime = (isoStr, rawTime, rawDate) => {
                    let d = isoStr ? new Date(isoStr) : null;
                    const nowMs = window.PMSTime.now().getTime();
                    if (!d || isNaN(d.getTime()) || (d.getTime() - nowMs > 30000 && rawTime)) {
                        const parts = (rawTime || '').split(':').map(Number);
                        if (parts.length >= 2) {
                            d = window.PMSTime.parse(`${rawDate || window.PMSTime.dateKey()}T${rawTime}`);
                        }
                    }
                    return d;
                };

                const started = parseTime(workTimer.dataset.clockIn, workTimer.dataset.rawTime, workTimer.dataset.rawDate);
                const ended = workTimer.dataset.clockOut
                    ? (parseTime(workTimer.dataset.clockOut, '', '') || now)
                    : now;

                if (started) {
                    if (workTimer.dataset.clockOut && ended < started) {
                        ended.setDate(ended.getDate() + 1);
                    }
                    const diffSeconds = Math.max(0, Math.floor((ended - started) / 1000));
                    const hours = String(Math.floor(diffSeconds / 3600)).padStart(2, '0');
                    const minutes = String(Math.floor((diffSeconds % 3600) / 60)).padStart(2, '0');
                    const seconds = String(diffSeconds % 60).padStart(2, '0');
                    workTimer.textContent = `${hours}:${minutes}:${seconds}`;
                }
            }
        };

        updateClockWidgets();
        setInterval(updateClockWidgets, 1000);

        const loadedDateKey = window.PMSTime.dateKey(window.PMSTime.now());

        const scheduleMidnightRefresh = () => {
            const remaining = Number(window.PMSTime.untilMidnight());
            const waitMs = Number.isFinite(remaining) && remaining >= 5000 ? remaining : 60000;
            setTimeout(() => {
                if (window.PMSTime.dateKey(window.PMSTime.now()) !== loadedDateKey) {
                    window.location.reload();
                } else {
                    scheduleMidnightRefresh();
                }
            }, waitMs);
        };

        scheduleMidnightRefresh();

        setInterval(() => {
            const currentDateKey = window.PMSTime.dateKey(window.PMSTime.now());

            if (currentDateKey !== loadedDateKey) {
                window.location.reload();
            }
        }, 60000);

        if (typeof ApexCharts === 'undefined') {
            return;
        }

        const chartTextColor = '#667085';
        const chartGridColor = 'rgba(23, 32, 51, 0.08)';
        const commonDonut = {
            chart: {
                type: 'donut',
                height: 255,
                animations: { enabled: true, easing: 'easeinout', speed: 750 },
                toolbar: { show: false }
            },
            legend: {
                position: 'bottom',
                labels: { colors: chartTextColor }
            },
            dataLabels: {
                enabled: true,
                style: { fontSize: '13px', fontWeight: 800 }
            },
            stroke: { width: 0 },
            plotOptions: {
                pie: {
                    donut: {
                        size: '64%',
                        labels: {
                            show: true,
                            total: {
                                show: true,
                                label: 'Total',
                                color: chartTextColor
                            }
                        }
                    }
                }
            }
        };

        const renderChart = (selector, options) => {
            const element = document.querySelector(selector);
            if (!element || element.querySelector('.dashboard-status-chart')) {
                return;
            }

            new ApexCharts(element, options).render();
        };

        // Weekly attendance charts read their data from data-chart-* attributes, which the live
        // refresher keeps in sync with My Attendance; charts update in place when the data changes.
        const attendanceCharts = {};
        const readChartData = element => {
            try {
                return {
                    labels: JSON.parse(element.dataset.chartLabels || '[]'),
                    series: JSON.parse(element.dataset.chartSeries || '[]').map(Number),
                };
            } catch (_) {
                return { labels: [], series: [] };
            }
        };
        const isDarkTheme = () => {
            const root = document.documentElement;
            return [root, document.body].some(node => ['data-pms-theme', 'data-bs-theme', 'data-theme'].some(attr => node.getAttribute(attr) === 'dark'))
                || document.body.classList.contains('dark-mode') || root.classList.contains('dark');
        };
        const attendanceThemeColors = () => isDarkTheme()
            ? { text: '#a5b4ce', strong: '#eef1fb', grid: 'rgba(238, 241, 251, 0.12)', marker: '#10152f', tooltip: 'dark' }
            : { text: '#667085', strong: '#172033', grid: 'rgba(23, 32, 51, 0.08)', marker: '#ffffff', tooltip: 'light' };
        const formatHours = value => {
            const minutes = Math.round((Number(value) || 0) * 60);
            const h = Math.floor(minutes / 60), m = minutes % 60;
            return m ? `${h}h ${m}m` : `${h}h`;
        };
        const attendanceSliceColors = ['#12a66a', '#e5484d', '#f59e0b', '#168aad', '#5b5ce2'];

        const weeklyHoursOptions = (data, theme) => ({
            chart: {
                type: 'area',
                height: 300,
                animations: { enabled: true, easing: 'easeinout', speed: 850 },
                toolbar: { show: false },
                zoom: { enabled: false },
                foreColor: theme.text
            },
            series: [{ name: 'Hours', data: data.series }],
            xaxis: {
                categories: data.labels,
                labels: { style: { colors: theme.text, fontWeight: 700 } },
                axisBorder: { color: theme.grid },
                axisTicks: { color: theme.grid },
                tooltip: { enabled: false }
            },
            yaxis: {
                min: 0,
                max: Math.max(2, Math.ceil(Math.max(0, ...data.series))),
                tickAmount: 4,
                labels: { style: { colors: theme.text }, formatter: value => formatHours(value) }
            },
            colors: ['#168aad'],
            dataLabels: { enabled: false },
            fill: {
                type: 'gradient',
                gradient: { shadeIntensity: 0.8, opacityFrom: 0.38, opacityTo: 0.04, stops: [0, 90, 100] }
            },
            stroke: { curve: 'smooth', width: 3 },
            grid: { borderColor: theme.grid, strokeDashArray: 4, padding: { left: 8, right: 12 } },
            markers: { size: 5, colors: [theme.marker], strokeColors: '#168aad', strokeWidth: 3, hover: { size: 7 } },
            tooltip: { theme: theme.tooltip, y: { formatter: value => formatHours(value) } }
        });

        const attendancePieOptions = (data, theme) => {
            const total = data.series.reduce((sum, value) => sum + value, 0);
            return {
                ...commonDonut,
                chart: { ...commonDonut.chart, height: 300, foreColor: theme.text },
                // An all-zero donut renders as a blank ring; an empty series shows the noData message instead.
                series: total > 0 ? data.series : [],
                labels: data.labels,
                colors: attendanceSliceColors,
                noData: { text: 'No attendance recorded this week yet', style: { color: theme.text, fontSize: '13px' } },
                legend: {
                    position: 'bottom',
                    horizontalAlign: 'center',
                    fontWeight: 600,
                    labels: { colors: theme.text },
                    itemMargin: { horizontal: 8, vertical: 3 },
                    markers: { offsetX: -3 }
                },
                dataLabels: {
                    enabled: true,
                    formatter: (value, { seriesIndex, w }) => w.config.series[seriesIndex],
                    style: { fontSize: '12px', fontWeight: 800 },
                    dropShadow: { enabled: false }
                },
                tooltip: { theme: theme.tooltip, y: { formatter: value => `${value} day${value === 1 ? '' : 's'}` } },
                plotOptions: {
                    pie: {
                        donut: {
                            size: '64%',
                            labels: {
                                show: true,
                                name: { color: theme.text },
                                value: { color: theme.strong, fontSize: '22px', fontWeight: 800 },
                                total: {
                                    show: true,
                                    label: 'Days',
                                    color: theme.text,
                                    formatter: () => String(total)
                                }
                            }
                        }
                    }
                }
            };
        };

        const attendanceChartBuilders = {
            employeeWeeklyHoursChart: weeklyHoursOptions,
            employeeAttendanceChart: attendancePieOptions,
        };
        const renderAttendanceCharts = () => {
            const theme = attendanceThemeColors();
            Object.entries(attendanceChartBuilders).forEach(([id, build]) => {
                const element = document.getElementById(id);
                if (!element) return;
                const signature = (element.dataset.chartLabels || '') + '|' + (element.dataset.chartSeries || '') + '|' + theme.tooltip;
                const existing = attendanceCharts[id];
                if (existing && existing.element === element && existing.element.querySelector('.apexcharts-canvas')) {
                    if (existing.signature !== signature) {
                        existing.chart.updateOptions(build(readChartData(element), theme), true, true);
                        existing.signature = signature;
                    }
                    return;
                }
                existing?.chart?.destroy?.();
                element.innerHTML = '';
                const chart = new ApexCharts(element, build(readChartData(element), theme));
                chart.render();
                attendanceCharts[id] = { chart, element, signature };
            });
        };
        renderAttendanceCharts();
        document.addEventListener('pms:records-updated', renderAttendanceCharts);
        new MutationObserver(renderAttendanceCharts).observe(document.documentElement, { attributes: true, attributeFilter: ['data-pms-theme', 'data-bs-theme', 'data-theme', 'class'] });
        new MutationObserver(renderAttendanceCharts).observe(document.body, { attributes: true, attributeFilter: ['data-pms-theme', 'data-bs-theme', 'data-theme', 'class'] });

        renderChart('#employeeTaskChart', {
            ...commonDonut,
            series: @json($taskChart),
            labels: ['Pending', 'Overdue', 'Other Open'],
            colors: ['#5b5ce2', '#e5484d', '#f59e0b']
        });

        renderChart('#employeeProjectChart', {
            ...commonDonut,
            series: @json($projectChart),
            labels: ['In Progress', 'Overdue', 'Other'],
            colors: ['#12a66a', '#e5484d', '#168aad']
        });

        renderChart('#employeeTicketChart', {
            ...commonDonut,
            series: @json($ticketChart),
            labels: ['Open', 'Recent Resolved'],
            colors: ['#f59e0b', '#12a66a']
        });

        // Live percentage slider update
        document.querySelectorAll('.task-progress-range').forEach(function(slider) {
            slider.addEventListener('input', function() {
                const form = this.closest('form');
                if (form) {
                    const display = form.querySelector('.task-progress-display');
                    if (display) {
                        display.textContent = this.value + '%';
                    }
                }
            });
        });

        // Live progress slider updating
        document.addEventListener('input', function (e) {
            if (e.target && e.target.classList.contains('task-progress-range')) {
                const container = e.target.closest('.col-md-5') || e.target.closest('form');
                const display = container ? container.querySelector('.task-progress-display') : null;
                if (display) display.textContent = e.target.value + '%';
            }
        });

        // Explicit Save function for Employee Tasks in Modal
        window.saveEmployeeTask = function(submitBtn, taskId) {
            const form = submitBtn.closest('form') || document.querySelector(`form[data-task-id="${taskId}"]`);
            if (!form) return;

            const originalHtml = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.textContent = 'Saving...';

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') 
                           || form.querySelector('input[name="_token"]')?.value 
                           || '{{ csrf_token() }}';
            const statusVal = form.querySelector('select[name="status"]')?.value || 'To Do';
            const progressVal = form.querySelector('input[name="progress"]')?.value || 0;
            const remarksVal = form.querySelector('input[name="remarks"]')?.value || '';

            fetch('/tasks/' + taskId + '/update-status', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    status: statusVal,
                    progress: progressVal,
                    remarks: remarksVal
                })
            })
            .then(res => res.json())
            .then(data => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalHtml;

                if (data.success) {
                    const taskCard = document.getElementById('task_card_' + taskId);
                    if (taskCard) {
                        const badge = taskCard.querySelector('.task-current-status-badge');
                        if (badge) badge.textContent = data.status || statusVal;
                        const disp = taskCard.querySelector('.task-progress-display');
                        if (disp) disp.textContent = (data.progress !== undefined ? data.progress : progressVal) + '%';
                    }

                    submitBtn.classList.remove('btn-primary');
                    submitBtn.classList.add('btn-success');
                    submitBtn.innerHTML = '<i class="bx bx-check me-1"></i> Saved!';
                    setTimeout(() => {
                        submitBtn.classList.remove('btn-success');
                        submitBtn.classList.add('btn-primary');
                        submitBtn.innerHTML = originalHtml;
                    }, 2000);
                } else {
                    const errMsg = data.message || 'Failed to update task.';
                    alert(errMsg);
                }
            })
            .catch(err => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalHtml;
                console.error(err);
                alert('Network error while updating task.');
            });
        };
    });
</script>
@endpush

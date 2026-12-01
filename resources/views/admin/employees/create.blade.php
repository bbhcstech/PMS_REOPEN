
@extends('admin.layout.app')

@section('title', 'Create Employee')

@section('content')
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

        /* =============================================
           BRAND DESIGN SYSTEM & VARIABLES
           ============================================= */
        :root {
            /* Core Palette - Matching Listing Page */
            --primary: #2F6BFF;
            --secondary: #1E4FCC;
            --accent: #22c55e;
            --mint: #E0E7FF;
            --text-main: #070B1A;
            --text-muted: #52645a;
            --bg-base: #f7fbf9;
            --surface: #ffffff;

            /* Gradients */
            --grad-cta: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 40%, var(--accent) 80%, var(--mint) 100%);
            --grad-bg: linear-gradient(135deg, rgba(47, 107, 255, 0.12) 0%, rgba(24, 139, 94, 0.12) 40%, rgba(34, 197, 94, 0.12) 80%, rgba(209, 250, 229, 0.2) 100%);
            --grad-bg-hover: linear-gradient(135deg, rgba(47, 107, 255, 0.2) 0%, rgba(24, 139, 94, 0.2) 40%, rgba(34, 197, 94, 0.2) 80%, rgba(209, 250, 229, 0.3) 100%);

            /* Glassmorphism */
            --glass-bg: rgba(255, 255, 255, 0.92);
            --glass-border: rgba(255, 255, 255, 1);
            --shadow-soft: 0 10px 30px -10px rgba(47, 107, 255, 0.08);
            --shadow-hover: 0 20px 40px -12px rgba(47, 107, 255, 0.2);

            /* Motion */
            --spring: cubic-bezier(0.34, 1.56, 0.64, 1);
            --smooth: cubic-bezier(0.4, 0, 0.2, 1);
        }

        * {
            font-family: 'Inter', sans-serif;
        }

        body {
            background-color: var(--bg-base);
            overflow-x: hidden;
        }

        .directory-profile-box {
            border: 1px solid rgba(47, 107, 255, .14);
            background: rgba(255, 255, 255, .94);
            border-radius: 14px;
            padding: 18px;
            box-shadow: 0 14px 34px rgba(47, 107, 255, .08);
        }

        .directory-profile-head {
            display: flex;
            justify-content: space-between;
            gap: 14px;
            margin-bottom: 14px;
        }

        .directory-profile-head span {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--primary);
            font-weight: 900;
            text-transform: uppercase;
            font-size: .78rem;
        }

        .directory-profile-head p {
            margin: 5px 0 0;
            color: var(--text-muted);
            font-weight: 700;
        }

        /* Ambient Animated Background */
        .ambient-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            z-index: -2;
            overflow: hidden;
            pointer-events: none;
            background: var(--bg-base);
        }

        .ambient-bg::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 100vh;
            background: var(--grad-bg);
            filter: blur(60px);
            opacity: 0.6;
        }

        .orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.25;
            will-change: transform;
            animation: floatOrb 20s infinite alternate var(--smooth);
        }

        .orb-1 {
            width: 50vw;
            height: 50vw;
            background: var(--secondary);
            top: -20%;
            right: -10%;
        }

        .orb-2 {
            width: 40vw;
            height: 40vw;
            background: var(--accent);
            bottom: -10%;
            left: -10%;
            animation-delay: -5s;
        }

        @keyframes floatOrb {
            0% { transform: translate(0, 0) scale(1); }
            100% { transform: translate(-50px, 30px) scale(1.1); }
        }

        .container-fluid {
            position: relative;
            z-index: 5;
            width: 100%;
            padding: 2.75rem 3rem;
            max-width: 1680px;
            margin: 0 auto;
        }

        /* PAGE HEADER */
        .page-header-enterprise {
            background: var(--grad-cta);
            background-size: 200% 200%;
            animation: gradientFlow 10s ease infinite;
            border-radius: 24px;
            padding: 2rem 2.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 20px 40px -10px rgba(47, 107, 255, 0.25);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1.5rem;
            position: relative;
            overflow: hidden;
        }

        .page-header-enterprise::before {
            content: '';
            position: absolute;
            inset: 0;
            background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" opacity="0.05"><circle cx="50" cy="50" r="40" fill="none" stroke="white" stroke-width="2"/></svg>') repeat;
            opacity: 0.4;
            animation: slideBg 20s linear infinite;
        }

        @keyframes gradientFlow {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }

        @keyframes slideBg {
            from { background-position: 0 0; }
            to { background-position: 100px 100px; }
        }

        .header-title {
            position: relative;
            z-index: 2;
        }

        .header-title h1 {
            color: white;
            font-size: 1.8rem;
            font-weight: 800;
            letter-spacing: -0.5px;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        .header-title h1 i {
            background: rgba(255, 255, 255, 0.2);
            padding: 12px;
            border-radius: 18px;
            backdrop-filter: blur(8px);
        }

        .header-title p {
            color: rgba(255, 255, 255, 0.9);
            margin: 0.5rem 0 0;
            font-size: 0.95rem;
            font-weight: 400;
        }

        .btn-header-enterprise {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: white;
            padding: 0.7rem 1.5rem;
            border-radius: 14px;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            z-index: 2;
            transition: all 0.4s var(--spring);
            position: relative;
            overflow: hidden;
        }

        .btn-header-enterprise::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 50%;
            height: 100%;
            background: linear-gradient(to right, rgba(255, 255, 255, 0), rgba(255, 255, 255, 0.3), rgba(255, 255, 255, 0));
            transform: skewX(-25deg);
            transition: 0.6s;
            z-index: -1;
        }

        .btn-header-enterprise:hover::before {
            left: 200%;
        }

        .btn-header-enterprise i {
            color: inherit;
            -webkit-text-fill-color: inherit;
        }

        .btn-header-enterprise:hover {
            transform: translateY(-3px) scale(1.02);
            background: white;
            color: var(--primary);
            -webkit-text-fill-color: var(--primary);
            box-shadow: 0 15px 30px -8px rgba(0, 0, 0, 0.2);
        }

        .btn-header-enterprise:hover i {
            color: var(--primary);
            -webkit-text-fill-color: var(--primary);
        }

        /* ALERTS */
        .alert-custom-err {
            background: #fef2f2;
            border-left: 4px solid #dc2626;
            color: #dc2626;
            border-radius: 16px;
            padding: 1.2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-soft);
        }

        .alert-custom-success {
            background: #E0E7FF;
            border-left: 4px solid #10b981;
            color: #065f46;
            border-radius: 16px;
            padding: 1.2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-soft);
        }

        /* MAIN CARD */
        .card-premium {
            background: var(--surface);
            border: 1px solid rgba(47, 107, 255, 0.12);
            border-radius: 24px;
            box-shadow: var(--shadow-soft);
            overflow: hidden;
            transition: all 0.4s var(--spring);
            margin-bottom: 2rem;
        }

        .card-premium:hover {
            box-shadow: var(--shadow-hover);
        }

        .card-header-premium {
            background: var(--grad-bg);
            padding: 1.75rem 2.75rem;
            min-height: 82px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }

        .card-header-premium h5 {
            margin: 0;
            font-weight: 800;
            color: var(--primary);
            letter-spacing: -0.5px;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .card-body-premium {
            padding: 3rem 2.75rem;
        }

        /* FORM ELEMENTS */
        .section-title {
            font-size: 1.45rem;
            font-weight: 800;
            color: var(--primary);
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            flex-wrap: wrap;
            line-height: 1.3;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            background: var(--grad-bg);
            border: 1px solid rgba(47, 107, 255, 0.12);
            border-radius: 16px;
            padding: 1.2rem 2rem;
            box-shadow: 0 10px 24px -18px rgba(47, 107, 255, 0.45);
        }

        .section-title i {
            color: var(--secondary);
            font-size: 1.55rem;
        }

        .form-label-premium {
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-label-premium i {
            color: var(--secondary);
            font-size: 0.9rem;
        }

        .mandatory-badge {
            background: rgba(239, 68, 68, 0.1);
            color: #dc2626;
            font-size: 0.65rem;
            padding: 0.2rem 0.6rem;
            border-radius: 4px;
            border: 1px solid rgba(239, 68, 68, 0.2);
            margin-left: auto;
        }

        .optional-badge {
            background: rgba(100, 116, 139, 0.1);
            color: var(--text-muted);
            font-size: 0.65rem;
            padding: 0.2rem 0.6rem;
            border-radius: 4px;
            border: 1px solid rgba(100, 116, 139, 0.2);
            margin-left: auto;
        }

        .form-control-premium,
        .form-select-premium {
            background: #ffffff;
            border: 1.5px solid rgba(47, 107, 255, 0.2);
            border-radius: 14px;
            padding: 0.7rem 1.2rem;
            font-size: 0.9rem;
            width: 100%;
            transition: all 0.3s;
            color: var(--text-main);
            font-weight: 500;
        }

        .form-control-premium:focus,
        .form-select-premium:focus {
            border-color: var(--secondary);
            box-shadow: 0 0 0 4px rgba(24, 139, 94, 0.15);
            outline: none;
            transform: translateY(-2px);
        }

        .input-group-premium {
            display: flex;
            border-radius: 14px;
            overflow: hidden;
            border: 1.5px solid rgba(47, 107, 255, 0.2);
            transition: all 0.3s;
            background: #fff;
        }

        .input-group-premium:focus-within {
            border-color: var(--secondary);
            box-shadow: 0 0 0 4px rgba(24, 139, 94, 0.15);
            transform: translateY(-2px);
        }

        .input-group-premium .form-control-premium {
            flex: 1 1 auto;
            min-width: 0;
        }

        .password-input-group .form-control-premium {
            border: none;
            border-radius: 14px 0 0 14px;
            box-shadow: none;
            transform: none;
        }

        .password-input-group .form-control-premium:focus {
            box-shadow: none;
            transform: none;
        }

        .password-input-group .btn {
            align-items: center;
            border: none;
            border-left: 1px solid rgba(47, 107, 255, 0.12);
            border-radius: 0;
            color: var(--primary);
            display: inline-flex;
            flex: 0 0 44px;
            justify-content: center;
            min-width: 44px;
            padding: 0;
        }

        .password-input-group .btn:hover,
        .password-input-group .btn:focus {
            background: rgba(47, 107, 255, 0.08);
            color: var(--primary);
            box-shadow: none;
        }

        .input-group-premium .country-code-select {
            border: none;
            background: transparent;
            font-weight: 600;
            color: var(--primary);
            max-width: 160px;
            min-width: 125px;
            border-radius: 14px 0 0 14px;
        }

        .input-group-premium .select2-container--bootstrap-5 {
            width: 125px !important;
            min-width: 110px;
            max-width: 135px;
            flex: 0 0 125px;
        }

        .input-group-premium .select2-container--bootstrap-5 .select2-selection {
            border: none !important;
            border-radius: 14px 0 0 14px !important;
            background: transparent !important;
            box-shadow: none !important;
            height: 100% !important;
            min-height: 48px !important;
            display: flex !important;
            align-items: center !important;
            padding: 0 0.5rem 0 0.85rem !important;
        }

        .input-group-premium .select2-container--bootstrap-5 .select2-selection--single .select2-selection__rendered {
            display: flex !important;
            align-items: center !important;
            padding: 0 !important;
            line-height: normal !important;
            color: var(--primary) !important;
            font-weight: 600 !important;
            font-size: 0.92rem;
            white-space: nowrap !important;
            overflow: visible !important;
        }

        .input-group-premium .select2-container--bootstrap-5 .select2-selection--single .select2-selection__arrow {
            position: absolute !important;
            right: 8px !important;
            top: 50% !important;
            transform: translateY(-50%) !important;
            height: auto !important;
        }

        .country-dial-code {
            font-weight: 700;
            font-size: 0.92rem;
            color: var(--primary, #0f744c);
            display: inline-block;
            vertical-align: middle;
        }

        .country-code-select2-dropdown {
            min-width: 300px !important;
            max-width: 380px !important;
            border-radius: 14px !important;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.15) !important;
            border: 1px solid rgba(15, 116, 76, 0.2) !important;
            overflow: hidden !important;
            z-index: 1065 !important;
        }

        .country-code-select2-dropdown .select2-results__option {
            padding: 8px 12px !important;
            font-size: 0.88rem !important;
        }

        .country-code-select2-dropdown .select2-search--dropdown {
            padding: 8px 10px !important;
        }

        .country-code-select2-dropdown .select2-search__field {
            border-radius: 10px !important;
            border: 1px solid rgba(15, 116, 76, 0.25) !important;
            padding: 6px 10px !important;
            font-size: 0.88rem !important;
        }

        .input-group-premium .mobile-input {
            border: none;
            background: transparent;
            border-left: 1.5px solid rgba(47, 107, 255, 0.2);
            border-radius: 0 14px 14px 0;
            padding-left: 0.85rem;
        }

        .input-group-premium .mobile-input:focus {
            box-shadow: none;
            transform: none;
        }

        #employee-create-page .employee-mobile-group {
            display: flex;
            flex-wrap: nowrap;
            width: 100%;
            min-width: 0;
        }
        #employee-create-page .employee-mobile-group > .select2-container {
            flex: 0 0 125px;
            max-width: 125px;
        }
        #employee-create-page .employee-mobile-group > .mobile-input {
            flex: 1 1 0;
            min-width: 0;
            width: 0;
        }
        #employee-create-page #mobile-error {
            width: 100%;
            white-space: normal;
            overflow-wrap: anywhere;
        }

        .invalid-feedback {
            font-size: 0.75rem;
            font-weight: 500;
            color: #dc2626;
            margin-top: 0.4rem;
        }

        .is-invalid {
            border-color: #dc2626 !important;
        }

        /* SWITCH & CHECKBOX */
        .form-check-input:checked {
            background-color: var(--secondary);
            border-color: var(--secondary);
        }

        .form-switch .form-check-input {
            width: 2.8rem;
            height: 1.4rem;
            cursor: pointer;
        }

        /* BUTTONS */
        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 1px solid rgba(0, 0, 0, 0.05);
        }

        .btn-submit {
            background: var(--grad-cta);
            color: white;
            padding: 0.8rem 2rem;
            border-radius: 14px;
            background-size: 200% 200%;
            font-weight: 700;
            font-size: 0.95rem;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            cursor: pointer;
            transition: all 0.3s var(--spring);
            box-shadow: 0 8px 20px rgba(34, 197, 94, 0.25);
        }

        .btn-submit:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(34, 197, 94, 0.35);
            background-position: 100% 50%;
            color: white;
        }

        .btn-cancel {
            background: white;
            color: var(--text-muted);
            padding: 0.8rem 2rem;
            border-radius: 14px;
            font-weight: 600;
            font-size: 0.95rem;
            border: 2px solid rgba(100, 116, 139, 0.2);
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
        }

        .btn-cancel:hover {
            background: var(--bg-base);
            color: var(--primary);
            border-color: var(--primary);
        }

        /* ANIMATIONS */
        .fade-up-stagger > * {
            opacity: 0;
            animation: fadeUpItem 0.8s var(--spring) forwards;
        }

        @keyframes fadeUpItem {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 768px) {
            .page-header-enterprise {
                flex-direction: column;
                align-items: flex-start;
                padding: 1.5rem;
            }
            .action-buttons {
                flex-direction: column;
            }
            .btn-submit, .btn-cancel {
                justify-content: center;
            }
            .container-fluid {
                padding: 1rem;
            }
            .card-body-premium {
                padding: 1.5rem;
            }
            .card-header-premium {
                min-height: auto;
                padding: 1.25rem 1.5rem;
            }
        }

        @media (min-width: 769px) and (max-width: 1199.98px) {
            .container-fluid {
                padding: 2rem 1.5rem;
            }

            .card-body-premium {
                padding: 2.25rem 2rem;
            }
        }

        /* MODAL STYLES */
        .modal-content-premium {
            border: 1px solid rgba(47, 107, 255, 0.14);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 24px 60px rgba(22, 39, 30, 0.18);
        }

        .modal-header-premium {
            background: linear-gradient(135deg, #f1faf5, #ffffff) !important;
            border-bottom: 1px solid rgba(47, 107, 255, 0.1);
            padding: 1.2rem 1.5rem;
        }

        .modal-title-premium {
            color: var(--primary);
            font-weight: 800;
        }

        .btn-modal-primary {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border: none;
            border-radius: 12px;
            padding: 0.6rem 1.5rem;
            font-weight: 600;
            color: white;
        }

        /* Dark Mode Support (Bitroxia Design System) */
        html[data-pms-theme="dark"] .container-fluid,
        html[data-bs-theme="dark"] .container-fluid,
        html[data-theme="dark"] .container-fluid {
            color: #EEF1FB;
        }

        .page-header-enterprise .header-title h1,
        .page-header-enterprise .header-title h1 i,
        .page-header-enterprise .header-title p {
            color: #ffffff !important;
            -webkit-text-fill-color: #ffffff !important;
        }

        .page-header-enterprise .header-title h1,
        .page-header-enterprise .header-title p {
            font-weight: 800 !important;
        }

        /* Card & Headers in Dark Mode */
        html[data-pms-theme="dark"] .card-premium,
        html[data-bs-theme="dark"] .card-premium,
        html[data-theme="dark"] .card-premium {
            background: #0F1530 !important;
            border-color: rgba(238, 241, 251, 0.09) !important;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.35) !important;
        }

        html[data-pms-theme="dark"] .card-header-premium,
        html[data-bs-theme="dark"] .card-header-premium,
        html[data-theme="dark"] .card-header-premium {
            background: #141B3D !important;
            border-bottom: 1px solid rgba(238, 241, 251, 0.08) !important;
        }

        html[data-pms-theme="dark"] .card-header-premium h5,
        html[data-bs-theme="dark"] .card-header-premium h5,
        html[data-theme="dark"] .card-header-premium h5 {
            color: #EEF1FB !important;
            -webkit-text-fill-color: #EEF1FB !important;
        }

        html[data-pms-theme="dark"] .section-title,
        html[data-bs-theme="dark"] .section-title,
        html[data-theme="dark"] .section-title {
            background: #141B3D !important;
            border: 1px solid rgba(238, 241, 251, 0.09) !important;
            color: #EEF1FB !important;
            -webkit-text-fill-color: #EEF1FB !important;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.25) !important;
        }

        html[data-pms-theme="dark"] .section-title i,
        html[data-bs-theme="dark"] .section-title i,
        html[data-theme="dark"] .section-title i {
            color: #60A5FA !important;
            -webkit-text-fill-color: #60A5FA !important;
        }

        /* Form Labels & Badges */
        html[data-pms-theme="dark"] .form-label-premium,
        html[data-bs-theme="dark"] .form-label-premium,
        html[data-theme="dark"] .form-label-premium {
            color: #EEF1FB !important;
            -webkit-text-fill-color: #EEF1FB !important;
        }

        html[data-pms-theme="dark"] .form-label-premium i,
        html[data-bs-theme="dark"] .form-label-premium i,
        html[data-theme="dark"] .form-label-premium i {
            color: #38BDF8 !important;
            -webkit-text-fill-color: #38BDF8 !important;
        }

        html[data-pms-theme="dark"] .optional-badge,
        html[data-bs-theme="dark"] .optional-badge,
        html[data-theme="dark"] .optional-badge {
            background: rgba(238, 241, 251, 0.08) !important;
            border: 1px solid rgba(238, 241, 251, 0.16) !important;
            color: #9AA3C7 !important;
            -webkit-text-fill-color: #9AA3C7 !important;
        }

        html[data-pms-theme="dark"] .mandatory-badge,
        html[data-bs-theme="dark"] .mandatory-badge,
        html[data-theme="dark"] .mandatory-badge {
            background: rgba(239, 68, 68, 0.18) !important;
            border: 1px solid rgba(239, 68, 68, 0.35) !important;
            color: #F87171 !important;
            -webkit-text-fill-color: #F87171 !important;
        }

        /* Form Controls */
        html[data-pms-theme="dark"] .form-control-premium,
        html[data-pms-theme="dark"] .form-select-premium,
        html[data-bs-theme="dark"] .form-control-premium,
        html[data-bs-theme="dark"] .form-select-premium,
        html[data-theme="dark"] .form-control-premium,
        html[data-theme="dark"] .form-select-premium {
            background: #141B3D !important;
            border: 1.5px solid rgba(238, 241, 251, 0.16) !important;
            color: #EEF1FB !important;
            -webkit-text-fill-color: #EEF1FB !important;
        }

        html[data-pms-theme="dark"] .form-control-premium:focus,
        html[data-pms-theme="dark"] .form-select-premium:focus,
        html[data-bs-theme="dark"] .form-control-premium:focus,
        html[data-bs-theme="dark"] .form-select-premium:focus,
        html[data-theme="dark"] .form-control-premium:focus,
        html[data-theme="dark"] .form-select-premium:focus {
            border-color: #2F6BFF !important;
            box-shadow: 0 0 0 4px rgba(47, 107, 255, 0.25) !important;
        }

        html[data-pms-theme="dark"] .input-group-premium,
        html[data-bs-theme="dark"] .input-group-premium,
        html[data-theme="dark"] .input-group-premium {
            background: #141B3D !important;
            border-color: rgba(238, 241, 251, 0.16) !important;
        }

        html[data-pms-theme="dark"] .country-dial-code,
        html[data-bs-theme="dark"] .country-dial-code,
        html[data-theme="dark"] .country-dial-code,
        html[data-pms-theme="dark"] .input-group-premium .select2-container--bootstrap-5 .select2-selection--single .select2-selection__rendered,
        html[data-bs-theme="dark"] .input-group-premium .select2-container--bootstrap-5 .select2-selection--single .select2-selection__rendered,
        html[data-theme="dark"] .input-group-premium .select2-container--bootstrap-5 .select2-selection--single .select2-selection__rendered {
            color: #EEF1FB !important;
            -webkit-text-fill-color: #EEF1FB !important;
        }

        html[data-pms-theme="dark"] .country-code-select2-dropdown,
        html[data-bs-theme="dark"] .country-code-select2-dropdown,
        html[data-theme="dark"] .country-code-select2-dropdown {
            background: #141B3D !important;
            border-color: rgba(238, 241, 251, 0.16) !important;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.5) !important;
        }

        html[data-pms-theme="dark"] .country-code-select2-dropdown .select2-search__field,
        html[data-bs-theme="dark"] .country-code-select2-dropdown .select2-search__field,
        html[data-theme="dark"] .country-code-select2-dropdown .select2-search__field {
            background: #0F1530 !important;
            border-color: rgba(238, 241, 251, 0.16) !important;
            color: #EEF1FB !important;
        }

        html[data-pms-theme="dark"] .country-code-select2-dropdown .select2-results__option,
        html[data-bs-theme="dark"] .country-code-select2-dropdown .select2-results__option,
        html[data-theme="dark"] .country-code-select2-dropdown .select2-results__option {
            color: #EEF1FB !important;
        }

        html[data-pms-theme="dark"] .country-code-select2-dropdown .select2-results__option--highlighted[aria-selected],
        html[data-bs-theme="dark"] .country-code-select2-dropdown .select2-results__option--highlighted[aria-selected],
        html[data-theme="dark"] .country-code-select2-dropdown .select2-results__option--highlighted[aria-selected] {
            background-color: rgba(47, 107, 255, 0.25) !important;
            color: #EEF1FB !important;
        }

        /* Country / Language dropdown options: the page-wide span colour rule made the names unreadable in dark mode. */
        :is(html[data-pms-theme="dark"], html[data-bs-theme="dark"], html[data-theme="dark"], body.dark-mode) .select2-container--bootstrap-5 .select2-results__option,
        :is(html[data-pms-theme="dark"], html[data-bs-theme="dark"], html[data-theme="dark"], body.dark-mode) .select2-container--bootstrap-5 .select2-results__option span {
            color: #EEF1FB !important;
            -webkit-text-fill-color: #EEF1FB !important;
        }

        :is(html[data-pms-theme="dark"], html[data-bs-theme="dark"], html[data-theme="dark"], body.dark-mode) .select2-container--bootstrap-5 .select2-results__option--highlighted,
        :is(html[data-pms-theme="dark"], html[data-bs-theme="dark"], html[data-theme="dark"], body.dark-mode) .select2-container--bootstrap-5 .select2-results__option--highlighted span {
            color: #FFFFFF !important;
            -webkit-text-fill-color: #FFFFFF !important;
        }

        :is(html[data-pms-theme="dark"], html[data-bs-theme="dark"], html[data-theme="dark"], body.dark-mode) .select2-container--bootstrap-5 .select2-selection--single .select2-selection__rendered > span {
            color: #EEF1FB !important;
            -webkit-text-fill-color: #EEF1FB !important;
        }

        html[data-pms-theme="dark"] .form-check-label,
        html[data-bs-theme="dark"] .form-check-label,
        html[data-theme="dark"] .form-check-label {
            color: #CBD5E1 !important;
            -webkit-text-fill-color: #CBD5E1 !important;
        }

        /* Directory Profile Box in Dark Mode */
        html[data-pms-theme="dark"] .directory-profile-box,
        html[data-bs-theme="dark"] .directory-profile-box,
        html[data-theme="dark"] .directory-profile-box {
            background: #0F1530 !important;
            border: 1px solid rgba(238, 241, 251, 0.12) !important;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.4) !important;
        }

        html[data-pms-theme="dark"] .directory-profile-head span,
        html[data-bs-theme="dark"] .directory-profile-head span,
        html[data-theme="dark"] .directory-profile-head span {
            color: #60A5FA !important;
            -webkit-text-fill-color: #60A5FA !important;
        }

        html[data-pms-theme="dark"] .directory-profile-head span i,
        html[data-bs-theme="dark"] .directory-profile-head span i,
        html[data-theme="dark"] .directory-profile-head span i {
            color: #60A5FA !important;
            -webkit-text-fill-color: #60A5FA !important;
        }

        html[data-pms-theme="dark"] .directory-profile-head p,
        html[data-bs-theme="dark"] .directory-profile-head p,
        html[data-theme="dark"] .directory-profile-head p {
            color: #9AA3C7 !important;
            -webkit-text-fill-color: #9AA3C7 !important;
        }

        html[data-pms-theme="dark"] .directory-profile-box .form-label-premium,
        html[data-bs-theme="dark"] .directory-profile-box .form-label-premium,
        html[data-theme="dark"] .directory-profile-box .form-label-premium {
            color: #EEF1FB !important;
            -webkit-text-fill-color: #EEF1FB !important;
        }

        html[data-pms-theme="dark"] .directory-profile-box .form-label-premium i,
        html[data-bs-theme="dark"] .directory-profile-box .form-label-premium i,
        html[data-theme="dark"] .directory-profile-box .form-label-premium i {
            color: #38BDF8 !important;
            -webkit-text-fill-color: #38BDF8 !important;
        }

        html[data-pms-theme="dark"] .directory-profile-box .optional-badge,
        html[data-bs-theme="dark"] .directory-profile-box .optional-badge,
        html[data-theme="dark"] .directory-profile-box .optional-badge {
            background: rgba(238, 241, 251, 0.08) !important;
            border: 1px solid rgba(238, 241, 251, 0.16) !important;
            color: #9AA3C7 !important;
            -webkit-text-fill-color: #9AA3C7 !important;
        }

        html[data-pms-theme="dark"] .directory-profile-box .form-control-premium,
        html[data-bs-theme="dark"] .directory-profile-box .form-control-premium,
        html[data-theme="dark"] .directory-profile-box .form-control-premium {
            background: #141B3D !important;
            border-color: rgba(238, 241, 251, 0.16) !important;
            color: #EEF1FB !important;
            -webkit-text-fill-color: #EEF1FB !important;
        }

        html[data-pms-theme="dark"] .directory-profile-box .form-control-premium::placeholder,
        html[data-bs-theme="dark"] .directory-profile-box .form-control-premium::placeholder,
        html[data-theme="dark"] .directory-profile-box .form-control-premium::placeholder {
            color: #6B739A !important;
            -webkit-text-fill-color: #6B739A !important;
        }

        /* File Upload Inputs in Dark Mode (Profile Picture, CV, etc.) */
        html[data-pms-theme="dark"] #profile_picture,
        html[data-bs-theme="dark"] #profile_picture,
        html[data-theme="dark"] #profile_picture,
        html[data-pms-theme="dark"] input[type="file"].form-control-premium,
        html[data-bs-theme="dark"] input[type="file"].form-control-premium,
        html[data-theme="dark"] input[type="file"].form-control-premium,
        html[data-pms-theme="dark"] input[type="file"],
        html[data-bs-theme="dark"] input[type="file"],
        html[data-theme="dark"] input[type="file"] {
            background-color: #141B3D !important;
            background: #141B3D !important;
            border: 1.5px solid rgba(238, 241, 251, 0.16) !important;
            color: #CBD5E1 !important;
            -webkit-text-fill-color: #CBD5E1 !important;
        }

        html[data-pms-theme="dark"] input[type="file"].form-control-premium::file-selector-button,
        html[data-bs-theme="dark"] input[type="file"].form-control-premium::file-selector-button,
        html[data-theme="dark"] input[type="file"].form-control-premium::file-selector-button,
        html[data-pms-theme="dark"] input[type="file"]::file-selector-button,
        html[data-bs-theme="dark"] input[type="file"]::file-selector-button,
        html[data-theme="dark"] input[type="file"]::file-selector-button {
            background: #1A2247 !important;
            color: #EEF1FB !important;
            -webkit-text-fill-color: #EEF1FB !important;
            border: 1px solid rgba(238, 241, 251, 0.25) !important;
            border-radius: 8px !important;
            padding: 5px 14px !important;
            margin-right: 12px !important;
            font-weight: 600 !important;
            font-size: 0.82rem !important;
            cursor: pointer !important;
            transition: all 0.2s ease !important;
        }

        html[data-pms-theme="dark"] input[type="file"].form-control-premium::-webkit-file-upload-button,
        html[data-bs-theme="dark"] input[type="file"].form-control-premium::-webkit-file-upload-button,
        html[data-theme="dark"] input[type="file"].form-control-premium::-webkit-file-upload-button,
        html[data-pms-theme="dark"] input[type="file"]::-webkit-file-upload-button,
        html[data-bs-theme="dark"] input[type="file"]::-webkit-file-upload-button,
        html[data-theme="dark"] input[type="file"]::-webkit-file-upload-button {
            background: #1A2247 !important;
            color: #EEF1FB !important;
            -webkit-text-fill-color: #EEF1FB !important;
            border: 1px solid rgba(238, 241, 251, 0.25) !important;
            border-radius: 8px !important;
            padding: 5px 14px !important;
            margin-right: 12px !important;
            font-weight: 600 !important;
            font-size: 0.82rem !important;
            cursor: pointer !important;
            transition: all 0.2s ease !important;
        }

        html[data-pms-theme="dark"] input[type="file"].form-control-premium::file-selector-button:hover,
        html[data-bs-theme="dark"] input[type="file"].form-control-premium::file-selector-button:hover,
        html[data-theme="dark"] input[type="file"].form-control-premium::file-selector-button:hover,
        html[data-pms-theme="dark"] input[type="file"]::file-selector-button:hover,
        html[data-bs-theme="dark"] input[type="file"]::file-selector-button:hover,
        html[data-theme="dark"] input[type="file"]::file-selector-button:hover {
            background: #232E5E !important;
            color: #FFFFFF !important;
            -webkit-text-fill-color: #FFFFFF !important;
            border-color: #2F6BFF !important;
        }

        html[data-pms-theme="dark"] input[type="file"].form-control-premium::-webkit-file-upload-button:hover,
        html[data-bs-theme="dark"] input[type="file"].form-control-premium::-webkit-file-upload-button:hover,
        html[data-theme="dark"] input[type="file"].form-control-premium::-webkit-file-upload-button:hover,
        html[data-pms-theme="dark"] input[type="file"]::-webkit-file-upload-button:hover,
        html[data-bs-theme="dark"] input[type="file"]::-webkit-file-upload-button:hover,
        html[data-theme="dark"] input[type="file"]::-webkit-file-upload-button:hover {
            background: #232E5E !important;
            color: #FFFFFF !important;
            -webkit-text-fill-color: #FFFFFF !important;
            border-color: #2F6BFF !important;
        }

        /* Current image / document link */
        html[data-pms-theme="dark"] small.text-muted,
        html[data-bs-theme="dark"] small.text-muted,
        html[data-theme="dark"] small.text-muted {
            color: #9AA3C7 !important;
            -webkit-text-fill-color: #9AA3C7 !important;
        }

        html[data-pms-theme="dark"] small.text-muted a,
        html[data-bs-theme="dark"] small.text-muted a,
        html[data-theme="dark"] small.text-muted a {
            color: #60A5FA !important;
            -webkit-text-fill-color: #60A5FA !important;
            font-weight: 700 !important;
        }

        /* Cancel / Discard Action Button */
        html[data-pms-theme="dark"] .btn-cancel,
        html[data-bs-theme="dark"] .btn-cancel,
        html[data-theme="dark"] .btn-cancel {
            background: #141B3D !important;
            border: 2px solid rgba(238, 241, 251, 0.16) !important;
            color: #CBD5E1 !important;
            -webkit-text-fill-color: #CBD5E1 !important;
        }

        html[data-pms-theme="dark"] .btn-cancel i,
        html[data-bs-theme="dark"] .btn-cancel i,
        html[data-theme="dark"] .btn-cancel i {
            color: #9AA3C7 !important;
            -webkit-text-fill-color: #9AA3C7 !important;
        }

        html[data-pms-theme="dark"] .btn-cancel:hover,
        html[data-bs-theme="dark"] .btn-cancel:hover,
        html[data-theme="dark"] .btn-cancel:hover {
            background: #1A2247 !important;
            border-color: rgba(239, 68, 68, 0.5) !important;
            color: #F87171 !important;
            -webkit-text-fill-color: #F87171 !important;
        }

        html[data-pms-theme="dark"] .btn-cancel:hover i,
        html[data-bs-theme="dark"] .btn-cancel:hover i,
        html[data-theme="dark"] .btn-cancel:hover i {
            color: #F87171 !important;
            -webkit-text-fill-color: #F87171 !important;
        }

        /* Modals in Dark Mode */
        html[data-pms-theme="dark"] .modal-content-premium,
        html[data-bs-theme="dark"] .modal-content-premium,
        html[data-theme="dark"] .modal-content-premium {
            background: #0F1530 !important;
            border-color: rgba(238, 241, 251, 0.12) !important;
            color: #EEF1FB !important;
        }

        html[data-pms-theme="dark"] .modal-header-premium,
        html[data-bs-theme="dark"] .modal-header-premium,
        html[data-theme="dark"] .modal-header-premium {
            background: #141B3D !important;
            border-bottom-color: rgba(238, 241, 251, 0.08) !important;
        }

        html[data-pms-theme="dark"] .modal-title-premium,
        html[data-bs-theme="dark"] .modal-title-premium,
        html[data-theme="dark"] .modal-title-premium {
            color: #EEF1FB !important;
            -webkit-text-fill-color: #EEF1FB !important;
        }

        /* Dark Mode Header Button Fix */
        html[data-pms-theme="dark"] .btn-header-enterprise,
        html[data-bs-theme="dark"] .btn-header-enterprise,
        html[data-theme="dark"] .btn-header-enterprise,
        body[data-pms-theme="dark"] .btn-header-enterprise,
        [data-pms-theme="dark"] .btn-header-enterprise {
            background: rgba(255, 255, 255, 0.15) !important;
            border-color: rgba(255, 255, 255, 0.3) !important;
            color: #ffffff !important;
            -webkit-text-fill-color: #ffffff !important;
        }

        html[data-pms-theme="dark"] .btn-header-enterprise i,
        html[data-bs-theme="dark"] .btn-header-enterprise i,
        html[data-theme="dark"] .btn-header-enterprise i,
        body[data-pms-theme="dark"] .btn-header-enterprise i,
        [data-pms-theme="dark"] .btn-header-enterprise i {
            color: #ffffff !important;
            -webkit-text-fill-color: #ffffff !important;
        }

        html[data-pms-theme="dark"] .btn-header-enterprise:hover,
        html[data-bs-theme="dark"] .btn-header-enterprise:hover,
        html[data-theme="dark"] .btn-header-enterprise:hover,
        body[data-pms-theme="dark"] .btn-header-enterprise:hover,
        [data-pms-theme="dark"] .btn-header-enterprise:hover {
            background: #ffffff !important;
            border-color: #ffffff !important;
            color: #2F6BFF !important;
            -webkit-text-fill-color: #2F6BFF !important;
            box-shadow: 0 15px 30px -8px rgba(0, 0, 0, 0.25) !important;
        }

        html[data-pms-theme="dark"] .btn-header-enterprise:hover i,
        html[data-bs-theme="dark"] .btn-header-enterprise:hover i,
        html[data-theme="dark"] .btn-header-enterprise:hover i,
        body[data-pms-theme="dark"] .btn-header-enterprise:hover i,
        [data-pms-theme="dark"] .btn-header-enterprise:hover i {
            color: #2F6BFF !important;
            -webkit-text-fill-color: #2F6BFF !important;
        }
    </style>

    <div class="ambient-bg">
        <div class="orb orb-1"></div>
        <div class="orb orb-2"></div>
    </div>

    @php
        $returnUrl = request('return_url') ?: old('return_url', route('employees.index'));
    @endphp

    <div class="container-fluid" id="employee-create-page" data-live-preserve data-live-records-off>
        <div class="page-header-enterprise fade-up-stagger">
            <div class="header-title">
                <h1><i class="fas fa-user-plus"></i> Add New Employee</h1>
                <p>Create employee profile and configuration settings</p>
            </div>
            <div>
                <a href="{{ $returnUrl }}" class="btn-header-enterprise">
                    <i class="fas fa-arrow-left"></i>
                    BACK TO DIRECTORY
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="alert-custom-success fade-up-stagger" role="status" style="animation-delay: 0.05s;">
                <i class="fas fa-check-circle me-2"></i> {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert-custom-err fade-up-stagger" data-validation-summary role="alert" style="animation-delay: 0.05s;">
                <div class="fw-bold mb-2"><i class="fas fa-exclamation-circle me-2"></i>Please fix the following errors:</div>
                <ul class="mb-0 ps-4">
                    @foreach ($errors->getMessages() as $field => $messages) @foreach ($messages as $error)
                        <li data-validation-field="{{ $field }}">{{ $error }}</li>
                    @endforeach @endforeach
                </ul>
            </div>
        @endif

        @php
            $ed = $employee?->employeeDetail ?? null;
            function fmtDate($val) {
                if (!$val) return '';
                try {
                    return \Carbon\Carbon::parse($val)->format('Y-m-d');
                } catch (\Exception $e) {
                    return $val;
                }
            }
        @endphp

        <div class="card-premium fade-up-stagger" style="animation-delay: 0.1s;">
            <div class="card-header-premium">
                <h5><i class="fas fa-sliders-h"></i> Employee Configuration</h5>
            </div>

            <div class="card-body-premium">
                <form id="employeeForm" action="{{ route('employees.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <input type="hidden" name="return_url" value="{{ $returnUrl }}">

                    <!-- Hidden fields for new designation/department -->
                    <input type="hidden" name="new_designation" id="new_designation" value="{{ old('new_designation') }}">
                    <input type="hidden" name="new_designation_level" id="new_designation_level" value="{{ old('new_designation_level') }}">
                    <input type="hidden" name="new_department" id="new_department" value="{{ old('new_department') }}">
                    <input type="hidden" name="new_sub_department" id="new_sub_department" value="{{ old('new_sub_department') }}">

                    <div class="section-title">
                        <i class="fas fa-id-card"></i> Account Details
                    </div>

                    <div class="row g-4">
                        <div class="col-md-4">
                            <label class="form-label-premium">
                                <span><i class="fas fa-id-badge"></i> Employee ID</span>
                                <span class="mandatory-badge">Required</span>
                            </label>
                            @php
                                $empOption = old('employee_id_option') ?? (($ed && $ed->employee_id) ? 'custom' : 'auto');
                            @endphp
                            <div class="d-flex flex-wrap gap-3 mb-2">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="employee_id_option" id="emp_auto" value="auto" {{ $empOption === 'auto' ? 'checked' : '' }}>
                                    <label class="form-check-label" for="emp_auto">Auto-generate</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="employee_id_option" id="emp_custom" value="custom" {{ $empOption === 'custom' ? 'checked' : '' }}>
                                    <label class="form-check-label" for="emp_custom">Custom ID</label>
                                </div>
                            </div>
                            <input type="text" id="employee_id_input" name="employee_id" class="form-control-premium readonly-like-normal"
                                   placeholder="e.g. BBH2025001"
                                   value="{{ old('employee_id') ?? ($nextEmployeeId ?? ($ed->employee_id ?? '')) }}"
                                   readonly>
                            <div id="employee-id-error" class="invalid-feedback d-none"></div>
                            @error('employee_id')
                                <div data-validation-field="employee_id" class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        @php $selectedCompany = $companies->first()?->id; @endphp
                        <input type="hidden" name="company_id" id="company_id" value="{{ $selectedCompany }}">

                        <div class="col-md-4">
                            <label class="form-label-premium">
                                <span><i class="fas fa-user"></i> Employee Name</span>
                                <span class="mandatory-badge">Required</span>
                            </label>
                            <input type="text" name="name" class="form-control-premium" required value="{{ old('name') ?? ($employee?->name ?? '') }}">
                            @error('name')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label-premium">
                                <span><i class="fas fa-envelope"></i> Email</span>
                                <span class="mandatory-badge">Required</span>
                            </label>
                            <input type="email" name="email" class="form-control-premium email-input" required value="{{ old('email') ?? ($employee?->email ?? '') }}">
                            @error('email')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label-premium">
                                <span><i class="fas fa-lock"></i> Password</span>
                                <span class="mandatory-badge">Required</span>
                            </label>
                            <div class="input-group-premium password-input-group">
                                <input type="password" name="password" id="password" class="form-control-premium @error('password') is-invalid @enderror" autocomplete="new-password" required minlength="8" placeholder="Enter password">
                                <button type="button" class="btn btn-outline-secondary toggle-password" title="Show/Hide Password">
                                    <i class="fa fa-eye"></i>
                                </button>
                                <button type="button" class="btn btn-outline-secondary generate-password" title="Generate Random Password">
                                    <i class="fa fa-random"></i>
                                </button>
                            </div>
                            <small class="text-muted" style="font-size: 0.72rem;">Min 8 chars: at least 1 uppercase, 1 lowercase, 1 number & 1 special character.</small>
                            <div id="password-validation-msg" class="text-danger small mt-1 d-none" style="font-size: 0.75rem;"></div>
                            @error('password')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label-premium">
                                <span><i class="fas fa-briefcase"></i> Designation</span>
                                <span class="mandatory-badge">Required</span>
                            </label>
                            @php $selectedDesignation = old('designation_id') ?? ($ed->designation_id ?? null); @endphp
                            <div class="input-group-premium" style="overflow: visible;">
                                <select name="designation_id" id="designation_id" class="form-select-premium" required style="flex: 1;">
                                    <option value="">Select Designation</option>
                                    @if(old('designation_id') === 'new' && old('new_designation'))
                                        <option value="new" data-level="{{ old('new_designation_level') }}" selected>{{ old('new_designation') }} - Level {{ old('new_designation_level') }}</option>
                                    @endif
                                    @foreach($designations as $designation)
                                        <option value="{{ $designation->id }}" data-level="{{ $designation->level !== null ? (int) $designation->level : '' }}" {{ $selectedDesignation == $designation->id ? 'selected' : '' }}>
                                            {{ $designation->name }}
                                            @if(!empty($designation->unique_code))
                                                ({{ $designation->unique_code }})
                                            @endif
                                            @if($designation->level !== null)
                                                - Level {{ $designation->level }}
                                            @endif
                                        </option>
                                    @endforeach
                                </select>
                                <button type="button" class="btn btn-outline-secondary" id="openDesignationModalBtn" title="Add/Edit Designation" style="border: none; background: var(--grad-bg); padding: 0 1rem;">
                                    <i class="fas fa-plus-circle"></i>
                                </button>
                            </div>
                            @error('designation_id')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label-premium">
                                <span><i class="fas fa-building"></i> Department</span>
                                <span class="mandatory-badge">Required</span>
                            </label>
                            <div class="input-group-premium" style="overflow: visible;">
                                @php $selectedPrt = old('parent_dpt_id') ?? ($ed->parent_dpt_id ?? ''); @endphp
                                <select name="parent_dpt_id" id="prt_department_id" class="form-select-premium" required style="flex: 1;">
                                    <option value="">Select</option>
                                    @if(old('parent_dpt_id') === 'new' && old('new_department'))
                                        <option value="new" selected>{{ old('new_department') }} (New, pending employee save)</option>
                                    @endif
                                    @foreach($prtdepartments as $dept)
                                        <option value="{{ $dept->id }}" {{ $selectedPrt == $dept->id ? 'selected' : '' }}>
                                            {{ $dept->dpt_name }} @if(!empty($dept->dpt_code)) ({{ $dept->dpt_code }}) @endif
                                        </option>
                                    @endforeach
                                </select>
                                <button type="button" class="btn btn-outline-secondary" id="openPrtModalBtn" title="Add parent department" style="border: none; background: var(--grad-bg); padding: 0 1rem;">
                                    <i class="fas fa-plus-circle"></i>
                                </button>
                            </div>
                            @error('parent_dpt_id')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label-premium">
                                <span><i class="fas fa-layer-group"></i> Sub Department</span>
                                <span class="optional-badge">Optional</span>
                            </label>
                            <div class="input-group-premium" style="overflow: visible;">
                                @php $selectedDpt = old('department_id') ?? ($ed->department_id ?? ''); @endphp
                                <select name="department_id" id="department_id" class="form-select-premium" data-selected="{{ $selectedDpt }}" style="flex: 1;">
                                    <option value="">Select</option>
                                    @if(old('department_id') === 'new' && old('new_sub_department'))
                                        <option value="new" selected>{{ old('new_sub_department') }} (New, pending employee save)</option>
                                    @endif
                                </select>
                                <button type="button" class="btn btn-outline-secondary" id="openDptModalBtn" title="Add department" style="border: none; background: var(--grad-bg); padding: 0 1rem;">
                                    <i class="fas fa-plus-circle"></i>
                                </button>
                            </div>
                            @error('department_id')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label-premium">
                                <span><i class="fas fa-image"></i> Profile Picture</span>
                                <span class="mandatory-badge">Required</span>
                            </label>
                            <input type="file" name="profile_picture" class="form-control-premium" id="profile_picture" accept=".jpeg,.jpg,.png,image/jpeg,image/png" required>
                            <small class="text-muted d-block mt-1" style="font-size: 0.7rem;">Supported formats: JPEG, PNG, JPG. Max size: 2 MB.</small>
                            @if(!empty($employee?->profile_image))
                                <small class="text-muted d-block mt-1">Current: <a href="{{ asset($employee->profile_image) }}" target="_blank" style="color: var(--secondary);">view image</a></small>
                            @endif
                            @error('profile_picture')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label-premium">
                                <span><i class="fas fa-globe"></i> Country</span>
                                <span class="mandatory-badge">Required</span>
                            </label>
                            <select name="country" id="country" class="form-select-premium select2">
                                <option value="">Select Country</option>
                                @php $selectedCountry = old('country') ?? ($ed->country ?? ($employee?->country ?? 'India')); @endphp
                                @foreach($countries as $country)
                                    @php
                                        $countryMeta = \App\Support\CountryPhone::meta($country->name);
                                        $countryFlag = $country->flag_url ?? 'https://flagcdn.com/w20/' . $countryMeta['iso'] . '.png';
                                    @endphp
                                    <option value="{{ $country->name }}" data-flag="{{ $countryFlag }}" data-dial-code="{{ $countryMeta['dial_code'] }}" {{ $selectedCountry == $country->name ? 'selected' : '' }}>
                                        {{ $country->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('country')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label-premium">
                                <span><i class="fas fa-mobile-alt"></i> Mobile</span>
                                <span class="mandatory-badge">Required</span>
                            </label>
                            <div class="input-group-premium employee-mobile-group">
                                @php
                                    $selectedMobileCode = old('mobile_country_code') ?? '+91';
                                    $mobileValue = old('mobile') ?? (($ed?->mobile ?? null) ? preg_replace('/^\+91/', '', $ed->mobile) : preg_replace('/^\+91/', '', ($employee?->mobile ?? '')));
                                @endphp
                                <select name="mobile_country_code" id="mobile_country_code" class="country-code-select" required>
                                    @foreach($countries as $country)
                                        @php
                                            $phoneMeta = \App\Support\CountryPhone::meta($country->name);
                                            $phoneFlag = $country->flag_url ?? 'https://flagcdn.com/w20/' . $phoneMeta['iso'] . '.png';
                                            $phoneLabel = $country->name . ' (' . $phoneMeta['dial_code'] . ')';
                                        @endphp
                                        <option value="{{ $phoneMeta['dial_code'] }}" data-country="{{ $country->name }}" data-flag="{{ $phoneFlag }}" data-min-digits="{{ $phoneMeta['min_digits'] }}" data-max-digits="{{ $phoneMeta['max_digits'] }}" {{ $selectedMobileCode === $phoneMeta['dial_code'] && $selectedCountry === $country->name ? 'selected' : '' }}>
                                            {{ $phoneLabel }}
                                        </option>
                                    @endforeach
                                </select>
                                <input id="mobile_only_digits" type="text" name="mobile" class="form-control-premium mobile-input" required maxlength="10" placeholder="9876543210" aria-describedby="mobile_help_text mobile-error"
                                       value="{{ $mobileValue }}" style="border: none;">
                            </div>
                            <div id="mobile-error" class="invalid-feedback mobile-error d-none" role="alert"></div>
                            <small id="mobile_help_text" class="text-muted d-block mt-1" style="font-size: 0.7rem;">Select the country code and enter a 10-digit phone number.</small>
                            <input type="hidden" name="mobile_with_code" id="mobile_with_code" value="{{ old('mobile_with_code') ?? ($ed->mobile ?? $employee?->mobile ?? '') }}">
                            @error('mobile_country_code')
                                <div data-validation-field="mobile_country_code" class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                            @error('mobile')
                                <div data-validation-field="mobile" class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label-premium">
                                <span><i class="fas fa-venus-mars"></i> Gender</span>
                                <span class="optional-badge">Optional</span>
                            </label>
                            @php $gender = old('gender') ?? ($ed->gender ?? ($employee?->gender ?? '')) @endphp
                            <select name="gender" class="form-select-premium">
                                <option value="">Select</option>
                                <option value="Male" {{ $gender === 'Male' ? 'selected' : '' }}>Male</option>
                                <option value="Female" {{ $gender === 'Female' ? 'selected' : '' }}>Female</option>
                                <option value="Other" {{ $gender === 'Other' ? 'selected' : '' }}>Other</option>
                                <option value="Prefer not to say" {{ $gender === 'Prefer not to say' ? 'selected' : '' }}>Prefer not to say</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label-premium">
                                <span><i class="fas fa-calendar-check"></i> Joining Date</span>
                                <span class="mandatory-badge">Required</span>
                            </label>
                            <input type="date" required class="form-control-premium joining-date-input" name="joining_date" id="joining_date"
                                   value="{{ old('joining_date') ?? (isset($ed->joining_date) ? fmtDate($ed->joining_date) : date('Y-m-d')) }}">
                            <small class="text-muted d-block mt-1" style="font-size: 0.7rem;">Employee joining date</small>
                            @error('joining_date')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label-premium">
                                <span><i class="fas fa-birthday-cake"></i> Date of Birth</span>
                                <span class="mandatory-badge">Required</span>
                                <span class="text-muted" style="font-size: 0.65rem; margin-left: 0.5rem;">(As per government ID)</span>
                            </label>
                            <input type="date" name="dob" id="dob" class="form-control-premium" required
                                   value="{{ old('dob') ?? fmtDate($ed->dob ?? $employee?->dob ?? '') }}">
                            @error('dob')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>


                        <div class="col-md-4">
                            <label class="form-label-premium">
                                <span><i class="fas fa-users"></i> Reporting To</span>
                                <span class="mandatory-badge">Required</span>
                            </label>
                            @php $selectedReporting = old('reporting_to') ?? ($ed->reporting_to ?? ''); @endphp
                            <select name="reporting_to" id="reporting_to" class="form-select-premium" data-require-when-eligible="1" required>
                                <option value="">Select</option>
                                @foreach($users as $userItem)
                                    @php
                                        $candLevel = \App\Services\ReportingHierarchy::effectiveDesignationLevel($userItem);
                                        $isTopAuth = \App\Services\ReportingHierarchy::isTopAuthorityWithoutLowerLevel($userItem);
                                    @endphp
                                    <option value="{{ $userItem->id }}"
                                            data-level="{{ $candLevel !== null ? $candLevel : '' }}"
                                            data-top-authority="{{ $isTopAuth ? '1' : '0' }}"
                                            {{ (string)$selectedReporting === (string)$userItem->id ? 'selected' : '' }}
                                            {{ $employee && $userItem->id == $employee->id ? 'disabled' : '' }}>
                                        {{ \App\Services\ReportingHierarchy::formatOptionLabel($userItem) }}
                                    </option>
                                @endforeach
                            </select>
                            <small id="reporting_to_hierarchy_hint" class="text-muted d-block mt-1" style="font-size: 0.72rem;"></small>
                            @error('reporting_to')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label-premium">
                                <span><i class="fas fa-language"></i> Change Language</span>
                                <span class="optional-badge">Optional</span>
                            </label>
                            <select name="language" id="language" class="form-select-premium select2">
                                @php $lang = old('language') ?? ($ed->language ?? ($employee?->language ?? 'en')); @endphp
                                <option value="en" data-flag="https://flagcdn.com/w20/gb.png" {{ $lang === 'en' ? 'selected' : '' }}>English</option>
                                <option value="bn" data-flag="https://flagcdn.com/w20/bd.png" {{ $lang === 'bn' ? 'selected' : '' }}>Bengali</option>
                                <option value="hi" data-flag="https://flagcdn.com/w20/in.png" {{ $lang === 'hi' ? 'selected' : '' }}>Hindi</option>
                                <option value="fr" data-flag="https://flagcdn.com/w20/fr.png" {{ $lang === 'fr' ? 'selected' : '' }}>French</option>
                                <option value="de" data-flag="https://flagcdn.com/w20/de.png" {{ $lang === 'de' ? 'selected' : '' }}>German</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label-premium">
                                <span><i class="fas fa-map-marker-alt"></i> Address</span>
                                <span class="optional-badge">Optional</span>
                            </label>
                            <textarea name="address" class="form-control-premium" rows="2">{{ old('address') ?? ($ed->address ?? $employee?->address ?? '') }}</textarea>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label-premium">
                                <span><i class="fas fa-info-circle"></i> About</span>
                                <span class="optional-badge">Optional</span>
                            </label>
                            <textarea name="about" class="form-control-premium" rows="2">{{ old('about') ?? ($ed->about ?? $employee?->about ?? '') }}</textarea>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label-premium">
                                <span><i class="fas fa-lock"></i> Login Allowed?</span>
                            </label>
                            @php $loginAllowed = (string) (old('login_allowed') ?? (string)($ed->login_allowed ?? $employee?->login_allowed ?? '1')); @endphp
                            <select name="login_allowed" class="form-select-premium">
                                <option value="1" {{ $loginAllowed === '1' ? 'selected' : '' }}>Yes</option>
                                <option value="0" {{ $loginAllowed === '0' ? 'selected' : '' }}>No</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label-premium">
                                <span><i class="fas fa-bell"></i> Email Notifications?</span>
                            </label>
                            @php $emailNotif = (string) (old('email_notifications') ?? (string)($ed->email_notifications ?? $employee?->email_notifications ?? '1')); @endphp
                            <select name="email_notifications" class="form-select-premium">
                                <option value="1" {{ $emailNotif === '1' ? 'selected' : '' }}>Yes</option>
                                <option value="0" {{ $emailNotif === '0' ? 'selected' : '' }}>No</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label-premium">
                                <span><i class="fas fa-code"></i> Skills</span>
                                <span class="optional-badge">Optional</span>
                            </label>
                            <textarea name="skills" class="form-control-premium" rows="2" placeholder="Comma separated skills (e.g., Laravel, Vue.js, React)">{{ old('skills') }}</textarea>
                        </div>

                        <div class="col-12">
                            <div class="directory-profile-box">
                                <div class="directory-profile-head">
                                    <div>
                                        <span><i class="fas fa-address-card"></i> Directory Profile</span>
                                        <p>Optional public-facing details shown in the Organization section.</p>
                                    </div>
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-12">
                                        <label class="form-label-premium">
                                            <span><i class="fas fa-pen"></i> Public About / HR Rewrite</span>
                                            <span class="optional-badge">Optional</span>
                                        </label>
                                        <textarea name="directory_about" class="form-control-premium" rows="3" placeholder="Write a short professional profile for this employee.">{{ old('directory_about') ?? ($ed->directory_about ?? '') }}</textarea>
                                        @error('directory_about')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label-premium"><span><i class="fab fa-linkedin"></i> LinkedIn</span><span class="optional-badge">Optional</span></label>
                                        <input type="url" name="linkedin_url" class="form-control-premium" value="{{ old('linkedin_url') ?? ($ed->linkedin_url ?? '') }}" placeholder="https://linkedin.com/in/name">
                                        @error('linkedin_url')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label-premium"><span><i class="fas fa-globe"></i> Portfolio</span><span class="optional-badge">Optional</span></label>
                                        <input type="url" name="portfolio_url" class="form-control-premium" value="{{ old('portfolio_url') ?? ($ed->portfolio_url ?? '') }}" placeholder="https://portfolio.example">
                                        @error('portfolio_url')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label-premium"><span><i class="fas fa-file-lines"></i> CV / Resume</span><span class="optional-badge">Optional</span></label>
                                        <input type="file" name="cv_file" class="form-control-premium" accept=".pdf,.doc,.docx,application/pdf">
                                        @error('cv_file')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label-premium"><span><i class="fab fa-facebook"></i> Facebook</span><span class="optional-badge">Optional</span></label>
                                        <input type="url" name="facebook_url" class="form-control-premium" value="{{ old('facebook_url') ?? ($ed->facebook_url ?? '') }}" placeholder="https://facebook.com/name">
                                        @error('facebook_url')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label-premium"><span><i class="fab fa-instagram"></i> Instagram</span><span class="optional-badge">Optional</span></label>
                                        <input type="url" name="instagram_url" class="form-control-premium" value="{{ old('instagram_url') ?? ($ed->instagram_url ?? '') }}" placeholder="https://instagram.com/name">
                                        @error('instagram_url')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label-premium"><span><i class="fab fa-x-twitter"></i> X / Twitter</span><span class="optional-badge">Optional</span></label>
                                        <input type="url" name="x_url" class="form-control-premium" value="{{ old('x_url') ?? ($ed->x_url ?? '') }}" placeholder="https://x.com/name">
                                        @error('x_url')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label-premium">
                                <span><i class="fas fa-clock"></i> Employment Type</span>
                                <span class="mandatory-badge">Required</span>
                            </label>
                            @php $employmentType = old('employment_type') ?? ($ed->employment_type ?? $employee?->employment_type ?? '') @endphp
                            <select name="employment_type" id="employment_type" class="form-select-premium select-picker" required>
                                <option value="">Select</option>
                                <option value="full_time" {{ $employmentType === 'full_time' ? 'selected' : '' }}>Full Time</option>
                                <option value="part_time" {{ $employmentType === 'part_time' ? 'selected' : '' }}>Part Time</option>
                                <option value="on_contract" {{ $employmentType === 'on_contract' ? 'selected' : '' }}>On Contract</option>
                                <option value="internship" {{ $employmentType === 'internship' ? 'selected' : '' }}>Internship</option>
                                <option value="trainee" {{ $employmentType === 'trainee' ? 'selected' : '' }}>Trainee</option>
                            </select>
                            @error('employment_type')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label-premium">
                                <span><i class="fas fa-heart"></i> Marital Status</span>
                                <span class="optional-badge">Optional</span>
                            </label>
                            @php $marital = old('marital_status') ?? ($ed->marital_status ?? $employee?->marital_status ?? '') @endphp
                            <select name="marital_status" id="marital_status" class="form-select-premium select-picker">
                                <option value="">Select</option>
                                <option value="single" {{ $marital === 'single' ? 'selected' : '' }}>Single</option>
                                <option value="married" {{ $marital === 'married' ? 'selected' : '' }}>Married</option>
                                <option value="widower" {{ $marital === 'widower' ? 'selected' : '' }}>Widower</option>
                                <option value="widow" {{ $marital === 'widow' ? 'selected' : '' }}>Widow</option>
                                <option value="separate" {{ $marital === 'separate' ? 'selected' : '' }}>Separate</option>
                                <option value="divorced" {{ $marital === 'divorced' ? 'selected' : '' }}>Divorced</option>
                                <option value="engaged" {{ $marital === 'engaged' ? 'selected' : '' }}>Engaged</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label-premium">
                                <span><i class="fas fa-building"></i> Business Address</span>
                                <span class="optional-badge">Optional</span>
                            </label>
                            <textarea name="business_address" class="form-control-premium" rows="2">{{ old('business_address') ?? ($ed->business_address ?? $employee?->business_address ?? 'Kolkata') }}</textarea>
                            @error('business_address')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label-premium">
                                <span><i class="fas fa-toggle-on"></i> Status</span>
                                <span class="mandatory-badge">Required</span>
                            </label>
                            @php $status = old('status') ?? ($ed->status ?? 'Active') @endphp
                            <div class="d-flex gap-4 mt-2">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="status" id="status-active" value="Active" {{ $status === 'Active' ? 'checked' : '' }} onchange="toggleExitDate()">
                                    <label class="form-check-label" for="status-active">Active</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="status" id="status-inactive" value="Inactive" {{ $status === 'Inactive' ? 'checked' : '' }} onchange="toggleExitDate()">
                                    <label class="form-check-label" for="status-inactive">Inactive</label>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4" id="exit-date-container" style="display: {{ $status === 'Inactive' ? 'block' : 'none' }};">
                            <label class="form-label-premium">
                                <span><i class="fas fa-calendar-times"></i> Exit Date</span>
                                <span class="mandatory-badge" id="exit-date-badge">Required</span>
                            </label>
                            <input type="date" name="exit_date" id="exit_date" class="form-control-premium @error('exit_date') is-invalid @enderror" value="{{ old('exit_date') ?? fmtDate($ed->exit_date ?? '') }}">
                            @error('exit_date')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="action-buttons">
                        <a href="{{ $returnUrl }}" class="btn-cancel">
                            <i class="fas fa-times"></i> Discard
                        </a>
                        <button type="submit" class="btn-submit" id="submitBtn">
                            <i class="fas fa-save"></i> Create Employee
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modals: Add Department, Sub Department, Designation --}}
    <div class="modal fade" id="prtModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <form id="addPrtDptForm">@csrf
                <div class="modal-content modal-content-premium">
                    <div class="modal-header modal-header-premium">
                        <h5 class="modal-title modal-title-premium"><i class="fas fa-building me-2"></i> Add Department</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body" style="padding: 1.5rem;">
                        <p class="modal-helper-text">Add a new department for this employee. It will be saved to the Department master only after the employee is created successfully.</p>

                        <div class="mb-3">
                            <label class="form-label fw-bold" style="color: var(--primary);">Department Name <sup class="text-danger">*</sup></label>
                            <input type="text" name="dpt_name" id="prt_dpt_name" class="form-control-premium" required>
                            <div id="prt-group-error" class="text-danger d-none mt-2"></div>
                        </div>
                    </div>
                    <div class="modal-footer" style="border-top: 1px solid rgba(0,0,0,0.05);">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn-modal-primary">Save Department</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="dptModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <form id="addDptForm">@csrf
                <div class="modal-content modal-content-premium">
                    <div class="modal-header modal-header-premium">
                        <h5 class="modal-title modal-title-premium"><i class="fas fa-layer-group me-2"></i> Add Sub Department</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body" style="padding: 1.5rem;">
                        <p class="modal-helper-text">Add a sub department for this employee. It will be saved only with a successful employee creation.</p>

                        <div class="mb-3">
                            <label class="form-label fw-bold" style="color: var(--primary);">Department <sup class="text-danger">*</sup></label>
                            <select name="parent_dpt_id" id="dpt_parent_select" class="form-select-premium">
                                <option value="">Select Department</option>
                                @foreach($prtdepartments as $pd)
                                    <option value="{{ $pd->id }}">{{ $pd->dpt_name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold" style="color: var(--primary);">Sub Department Name <sup class="text-danger">*</sup></label>
                            <input type="text" name="dpt_name" id="dpt_name" class="form-control-premium" required>
                            <div id="dpt-group-error" class="text-danger d-none mt-2"></div>
                        </div>
                    </div>
                    <div class="modal-footer" style="border-top: 1px solid rgba(0,0,0,0.05);">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn-modal-primary">Save Department</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="designationModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form id="addDesignationForm">@csrf
                <div class="modal-content modal-content-premium">
                    <div class="modal-header modal-header-premium">
                        <h5 class="modal-title modal-title-premium"><i class="fas fa-briefcase me-2"></i> Add Designation</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body" style="padding: 1.5rem;">
                        <p class="modal-helper-text">New designations are staged here and saved to the Designation master only after employee creation succeeds.</p>
                        <div>
                            <div class="mb-3">
                                <label class="form-label fw-bold" style="color: var(--primary);">Designation Name <sup class="text-danger">*</sup></label>
                                <input type="text" name="name" id="designationName" class="form-control-premium" required>
                                <div class="text-danger mt-2 d-none" id="designation-error"></div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold" style="color: var(--primary);">Designation Level <span class="text-danger">*</span></label>
                                <input type="number" min="0" max="{{ \App\Services\DesignationLevels::maximum() }}" name="level" class="form-control-premium" id="designationLevel" placeholder="Enter level (0-{{ \App\Services\DesignationLevels::maximum() }})" required>
                                <small class="text-muted">Level range: 0-{{ \App\Services\DesignationLevels::maximum() }} (e.g., 0=Intern, 1=Associate, 2=Sr. Associate, etc.)</small>
                            </div>
                        </div>

                        <input type="hidden" name="status" value="Active">
                    </div>
                    <div class="modal-footer" style="border-top: 1px solid rgba(0,0,0,0.05);">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn-modal-primary" id="saveDesignationBtn">Add Designation</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('styles')
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
<style>
    input[disabled], input[readonly] {
        background-color: #fff !important;
        opacity: 1 !important;
        color: #212529 !important;
    }
    input.readonly-like-normal {
        border-color: #d1d5db;
        box-shadow: none;
    }
    .btn-sm {
        padding: 0.25rem 0.5rem;
        font-size: 0.875rem;
    }
    .select2-container--bootstrap-5 .select2-selection {
        border-radius: 14px !important;
        border-color: rgba(47, 107, 255, 0.2) !important;
        min-height: 44px;
    }
    .input-group-premium .invalid-feedback {
        flex: 0 0 100%;
        width: 100%;
        padding-left: 1rem;
    }
    .modal-body {
        overflow-x: auto;
    }
    .pending-option-note {
        align-items: center;
        background: #EEF2FF;
        border: 1px solid rgba(47, 107, 255, 0.28);
        border-radius: 12px;
        color: #065f46;
        display: flex;
        font-size: 0.82rem;
        font-weight: 600;
        gap: 0.55rem;
        margin-top: 0.75rem;
        padding: 0.75rem 0.9rem;
    }
    .modal-helper-text {
        color: #64748b;
        font-size: 0.82rem;
        margin-bottom: 1rem;
    }
    .employee-department-feedback.swal2-popup {
        background: var(--department-feedback-bg) !important;
        color: var(--department-feedback-text) !important;
        border: 1px solid var(--department-feedback-border);
    }
    .employee-department-feedback :is(.swal2-title, .swal2-html-container, .swal2-close) {
        color: var(--department-feedback-text) !important;
        -webkit-text-fill-color: var(--department-feedback-text) !important;
    }
    .employee-department-feedback .swal2-html-container {
        line-height: 1.5;
    }
    /* This informational toast has no input. Keep SweetAlert's dormant
       checkbox container hidden even when form/theme styles are applied. */
    .employee-department-feedback.swal2-popup .swal2-checkbox {
        display: none !important;
    }
    :is(html[data-pms-theme="dark"], html[data-bs-theme="dark"], html[data-theme="dark"]) #employee-create-page .alert-custom-err {
        background: #321c2b;
        color: #fecaca;
        border-left-color: #f87171;
    }
    :is(html[data-pms-theme="dark"], html[data-bs-theme="dark"], html[data-theme="dark"]) #employee-create-page .alert-custom-success {
        background: #142d30;
        color: #a7f3d0;
    }
    :is(html[data-pms-theme="dark"], html[data-bs-theme="dark"], html[data-theme="dark"]) .employee-pending-success {
        background: #151b38;
        border: 1px solid rgba(148, 163, 184, 0.25);
        color: #e2e8f0;
    }
    :is(html[data-pms-theme="dark"], html[data-bs-theme="dark"], html[data-theme="dark"]) .employee-pending-success :is(.swal2-title, .swal2-html-container) {
        color: #e2e8f0;
    }
    :is(html[data-pms-theme="dark"], html[data-bs-theme="dark"], html[data-theme="dark"]) :is(#prtModal, #dptModal, #designationModal) .pending-option-note {
        background: #1e294b;
        border-color: rgba(96, 165, 250, 0.35);
        color: #bfdbfe;
    }
    :is(html[data-pms-theme="dark"], html[data-bs-theme="dark"], html[data-theme="dark"]) :is(#prtModal, #dptModal, #designationModal) .modal-helper-text {
        color: #cbd5e1;
    }
    /* Pending note: theme-wide span/icon colour rules must not wash out its text on its own background. */
    html body :is(#prtModal, #dptModal, #designationModal) .pending-option-note {
        background: #EEF2FF !important;
        border: 1px solid rgba(47, 107, 255, 0.28) !important;
    }
    html body :is(#prtModal, #dptModal, #designationModal) .pending-option-note span {
        color: #1E3A8A !important;
        -webkit-text-fill-color: #1E3A8A !important;
    }
    html body :is(#prtModal, #dptModal, #designationModal) .pending-option-note i {
        color: #2F6BFF !important;
        -webkit-text-fill-color: #2F6BFF !important;
    }
    :is(html[data-pms-theme="dark"], html[data-bs-theme="dark"], html[data-theme="dark"]) body :is(#prtModal, #dptModal, #designationModal) .pending-option-note,
    html body.dark-mode :is(#prtModal, #dptModal, #designationModal) .pending-option-note {
        background: #1E294B !important;
        border-color: rgba(96, 165, 250, 0.35) !important;
    }
    :is(html[data-pms-theme="dark"], html[data-bs-theme="dark"], html[data-theme="dark"]) body :is(#prtModal, #dptModal, #designationModal) .pending-option-note :is(span, i),
    html body.dark-mode :is(#prtModal, #dptModal, #designationModal) .pending-option-note :is(span, i) {
        color: #BFDBFE !important;
        -webkit-text-fill-color: #BFDBFE !important;
    }
    /* Keep this note readable when light mode overrides stale modal theme styles. */
    :is(html[data-pms-theme="light"], html[data-bs-theme="light"], html[data-theme="light"]) body #dptModal .modal-body .pending-option-note {
        background: #EEF2FF !important;
        border-color: rgba(47, 107, 255, 0.28) !important;
        color: #1E3A8A !important;
        -webkit-text-fill-color: #1E3A8A !important;
    }
    :is(html[data-pms-theme="light"], html[data-bs-theme="light"], html[data-theme="light"]) body #dptModal .modal-body .pending-option-note span {
        color: #1E3A8A !important;
        -webkit-text-fill-color: #1E3A8A !important;
    }
    :is(html[data-pms-theme="light"], html[data-bs-theme="light"], html[data-theme="light"]) body #dptModal .modal-body .pending-option-note i {
        color: #2F6BFF !important;
        -webkit-text-fill-color: #2F6BFF !important;
    }
    @media (max-width: 576px) {
        .page-header-enterprise {
            border-radius: 18px;
        }
        .header-title h1 {
            font-size: 1.35rem;
            line-height: 1.25;
        }
        .card-header-premium,
        .card-body-premium {
            padding: 1rem;
        }
        .input-group-premium {
            flex-wrap: wrap;
        }
        .input-group-premium .form-select-premium,
        .input-group-premium .form-control-premium {
            min-width: 0;
        }
        .input-group-premium > .btn {
            min-height: 44px;
        }
        .modal-dialog {
            margin: 0.75rem;
        }
        .table {
            min-width: 520px;
        }
    }
</style>
@include('admin.employees.partials.workspace-overrides')
@endpush

@push('js')
<script src="{{ asset('admin/assets/js/pms-employee-mobile-check.js') }}?v={{ @filemtime(public_path('admin/assets/js/pms-employee-mobile-check.js')) ?: 1 }}"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
const $el = id => document.getElementById(id);

function toggleExitDate() {
    const isInactive = $el('status-inactive') && $el('status-inactive').checked;
    const container = $el('exit-date-container');
    const exitDateInput = $el('exit_date');
    if (container) container.style.display = isInactive ? 'block' : 'none';
    if (!isInactive && exitDateInput) {
        exitDateInput.value = '';
    }
}

document.addEventListener('DOMContentLoaded', function () {
    toggleExitDate();

    const empInput = $el('employee_id_input');
    if (empInput) {
        empInput.classList.add('readonly-like-normal');
    }

    function updateEmpInputState() {
        const customRadio = $el('emp_custom');
        const autoRadio = $el('emp_auto');
        if (!empInput || !customRadio || !autoRadio) return;

        const isCustom = customRadio.checked;
        empInput.readOnly = !isCustom;
        empInput.required = isCustom;

        if (!isCustom && !empInput.value) {
            empInput.value = '{{ $nextEmployeeId ?? "" }}';
        }
    }

    updateEmpInputState();
    document.querySelectorAll('input[name="employee_id_option"]').forEach(radio => {
        radio.addEventListener('change', updateEmpInputState);
    });

    const companySelect = $el('company_id');
    if (companySelect && empInput) {
        companySelect.addEventListener('change', function () {
            const autoRadio = $el('emp_auto');
            if (!autoRadio || !autoRadio.checked || !this.value) return;

            fetch('{{ route('employees.next-id') }}?company_id=' + encodeURIComponent(this.value), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(response => response.json())
            .then(data => {
                if (data.next) empInput.value = data.next;
            })
            .catch(() => {});
        });
    }

    document.querySelectorAll('.toggle-password').forEach(btn => {
        btn.addEventListener('click', function () {
            const passwordField = $el('password');
            const icon = this.querySelector('i');
            if (!passwordField) return;
            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordField.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
    });

    function generateCompliantPassword(len = 12) {
        const uppers = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        const lowers = 'abcdefghijkmnopqrstuvwxyz';
        const digits = '23456789';
        const specials = '!@#$%^&*()-_=+';
        const all = uppers + lowers + digits + specials;

        let pwd = [
            uppers[Math.floor(Math.random() * uppers.length)],
            lowers[Math.floor(Math.random() * lowers.length)],
            digits[Math.floor(Math.random() * digits.length)],
            specials[Math.floor(Math.random() * specials.length)]
        ];
        for (let i = 4; i < len; i++) {
            pwd.push(all[Math.floor(Math.random() * all.length)]);
        }
        return pwd.sort(() => Math.random() - 0.5).join('');
    }

    function checkPasswordComplexity(val) {
        if (!val) return 'Password is required.';
        if (val.length < 8) return 'Password must be at least 8 characters.';
        if (!/[A-Z]/.test(val)) return 'Password must contain at least 1 uppercase letter.';
        if (!/[a-z]/.test(val)) return 'Password must contain at least 1 lowercase letter.';
        if (!/[0-9]/.test(val)) return 'Password must contain at least 1 number.';
        if (!/[^A-Za-z0-9]/.test(val)) return 'Password must contain at least 1 special character.';
        return '';
    }

    document.querySelectorAll('.generate-password').forEach(btn => {
        btn.addEventListener('click', function () {
            const passwordField = $el('password');
            if (!passwordField) return;
            passwordField.value = generateCompliantPassword(12);
            passwordField.dispatchEvent(new Event('input'));
        });
    });

    const pwdInput = $el('password');
    if (pwdInput) {
        pwdInput.addEventListener('input', function () {
            const err = checkPasswordComplexity(this.value);
            const msgEl = $el('password-validation-msg');
            if (msgEl) {
                if (err) {
                    msgEl.textContent = err;
                    msgEl.classList.remove('d-none');
                    pwdInput.classList.add('is-invalid');
                } else {
                    msgEl.textContent = '';
                    msgEl.classList.add('d-none');
                    pwdInput.classList.remove('is-invalid');
                }
            }
        });
    }

    const desBtn = $el('openDesignationModalBtn');
    if (desBtn) desBtn.addEventListener('click', function () {
        $('#addDesignationForm')[0].reset();
        $('#saveDesignationBtn').text('Add Designation');
        $('#designation-error').addClass('d-none').text('');
        const modal = bootstrap.Modal.getOrCreateInstance($el('designationModal'));
        modal.show();
    });

    const prtBtn = $el('openPrtModalBtn');
    if (prtBtn) prtBtn.addEventListener('click', function () {
        const modal = bootstrap.Modal.getOrCreateInstance($el('prtModal'));
        modal.show();
    });

    const dptBtn = $el('openDptModalBtn');
    if (dptBtn) dptBtn.addEventListener('click', function () {
        const currentParent = $('#prt_department_id').val();
        const currentParentText = $('#prt_department_id option:selected').text();
        if (currentParent === 'new' && !$('#dpt_parent_select option[value="new"]').length) {
            $('#dpt_parent_select').prepend($('<option>', {
                value: 'new',
                text: currentParentText
            }));
        }
        if (currentParent) {
            $('#dpt_parent_select').val(currentParent);
        }
        $('#dpt-group-error').addClass('d-none').text('');
        const modal = bootstrap.Modal.getOrCreateInstance($el('dptModal'));
        modal.show();
    });

    const mobileOnly = $el('mobile_only_digits');
    if (mobileOnly) {
        mobileOnly.addEventListener('input', function () {
            let v = this.value.replace(/\D/g, '').slice(0, Number(document.getElementById('mobile_only_digits').maxLength) || 15);
            if (v.length > 0 && v[0] === '0') v = v.replace(/^0+/, '');
            this.value = v;
            if (typeof syncMobileHidden === 'function') syncMobileHidden();
            const mobileError = $el('mobile-error');
            if (mobileError) mobileError.classList.add('d-none');
            this.classList.remove('is-invalid');
        });
    }

    const form = document.getElementById('employeeForm');
    if (form) {
        form.addEventListener('submit', function (e) {
            const empIdEl = $el('employee_id_input');
            if (empIdEl && !empIdEl.readOnly && empIdEl.classList.contains('is-invalid')) {
                e.preventDefault();
                empIdEl.focus();
                alert(($el('employee-id-error') && $el('employee-id-error').textContent) || 'Please enter a unique Employee ID.');
                return false;
            }

            const pwdField = $el('password');
            if (pwdField) {
                const pwdError = checkPasswordComplexity(pwdField.value);
                if (pwdError) {
                    e.preventDefault();
                    pwdField.focus();
                    pwdField.classList.add('is-invalid');
                    const msgEl = $el('password-validation-msg');
                    if (msgEl) {
                        msgEl.textContent = pwdError;
                        msgEl.classList.remove('d-none');
                    }
                    alert(pwdError);
                    return false;
                }
            }

            const dobEl = $el('dob');
            if (dobEl && !dobEl.value) {
                e.preventDefault();
                dobEl.focus();
                alert('Please provide Date of Birth (DOB). It is required.');
                return false;
            }

            const mobileEl = $el('mobile_only_digits');
            if (mobileEl) {
                if (mobileEl.classList.contains('is-invalid') || !validateMobileInput()) {
                    e.preventDefault();
                    mobileEl.focus();
                    alert(($el('mobile-error') && $el('mobile-error').textContent) || 'Please fix the mobile number before submitting.');
                    return false;
                }
                const hidden = $el('mobile_with_code');
                const countryCode = $('#mobile_country_code').val() || '+91';
                if (hidden) hidden.value = countryCode + mobileEl.value.trim();
            }

            const exitDateEl = $el('exit_date');
            if ($el('status-inactive') && $el('status-inactive').checked && exitDateEl && !exitDateEl.value) {
                e.preventDefault();
                exitDateEl.focus();
                alert('Please provide Exit Date when status is Inactive.');
                return false;
            }

            if ($('#designation_id').val() === 'new' && (!$('#new_designation').val().trim() || $('#new_designation_level').val() === '')) {
                e.preventDefault();
                $('#openDesignationModalBtn').focus();
                alert('Please add a designation name and level.');
                return false;
            }

            if ($('#prt_department_id').val() === 'new' && !$('#new_department').val().trim()) {
                e.preventDefault();
                $('#openPrtModalBtn').focus();
                alert('Please add a department name.');
                return false;
            }

            if ($('#department_id').val() === 'new' && !$('#new_sub_department').val().trim()) {
                e.preventDefault();
                $('#openDptModalBtn').focus();
                alert('Please add a sub department name.');
                return false;
            }
        });
    }
});
</script>

<script>
$(document).ready(function() {
    // Load sub-departments when parent department changes
    function loadSubDepartments(parentId, selectedId = null) {
        const $sub = $('#department_id');
        $sub.empty().append('<option value="">Select</option>');
        if (selectedId === 'new' && $('#new_sub_department').val()) {
            $sub.append($('<option>', {
                value: 'new',
                text: $('#new_sub_department').val() + ' (New, pending employee save)',
                selected: true
            }));
        }
        if (!parentId) return;
        if (parentId === 'new') return;

        let url = '{{ route("employees.sub-departments", ":id") }}';
        url = url.replace(':id', parentId);

        $.get(url)
         .done(function (data) {
            if (!Array.isArray(data)) return;
            data.forEach(function (dept) {
                const isSelected = selectedId && parseInt(selectedId) === parseInt(dept.id);
                let text = dept.dpt_name;
                if (dept.dpt_code) text += ' (' + dept.dpt_code + ')';
                $sub.append($('<option>', { value: dept.id, text: text, selected: isSelected }));
            });
         })
         .fail(function () { console.error('Failed to load sub-departments'); });
    }

    function escapeHtml(value) {
        return String(value).replace(/[&<>"']/g, function (char) {
            return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char];
        });
    }

    function setPendingOption($select, value, label) {
        $select.find('option[value="' + value + '"]').remove();
        $select.append($('<option>', {
            value: value,
            text: label + ($select.attr('id') === 'designation_id' ? '' : ' (New, pending employee save)'),
            selected: true
        }));
        $select.trigger('change');
    }

    function closePendingModal(modalId, text) {
        const modalElement = document.getElementById(modalId);
        // Release Bootstrap's backdrop and focus trap before showing feedback.
        modalElement.addEventListener('hidden.bs.modal', function () {
            if (modalId === 'prtModal') {
                const root = document.documentElement;
                const theme = root.getAttribute('data-pms-theme') || root.getAttribute('data-bs-theme') || root.getAttribute('data-theme');
                const dark = theme ? theme === 'dark' : document.body.classList.contains('dark-mode');
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'info',
                    iconColor: dark ? '#60a5fa' : '#2563eb',
                    title: 'Department added to form',
                    text: 'Save the employee to create this department. It has not been saved yet.',
                    showConfirmButton: false,
                    showCloseButton: true,
                    timer: 6000,
                    timerProgressBar: true,
                    customClass: { popup: 'employee-department-feedback' },
                    didOpen: popup => {
                        popup.style.setProperty('--department-feedback-bg', dark ? '#151b38' : '#ffffff');
                        popup.style.setProperty('--department-feedback-text', dark ? '#e2e8f0' : '#1e293b');
                        popup.style.setProperty('--department-feedback-border', dark ? '#334155' : '#cbd5e1');
                        popup.addEventListener('mouseenter', Swal.stopTimer);
                        popup.addEventListener('mouseleave', Swal.resumeTimer);
                    }
                });
                return;
            }
            Swal.fire({
                icon: 'success',
                title: 'Added to employee form',
                text: text,
                timer: 1700,
                showConfirmButton: false,
                customClass: { popup: 'employee-pending-success' }
            });
        }, { once: true });
        if (modalElement.contains(document.activeElement)) {
            document.activeElement.blur();
        }
        bootstrap.Modal.getOrCreateInstance(modalElement).hide();
    }

    function pendingNote(text) {
        return '<div class="pending-option-note"><i class="fas fa-clock"></i><span>' + escapeHtml(text) + '</span></div>';
    }

    const initialParent = $('#prt_department_id').val();
    const selectedSub   = $('#department_id').data('selected');

    if (initialParent) loadSubDepartments(initialParent, selectedSub);

    $('#prt_department_id').on('change', function () {
        loadSubDepartments($(this).val(), null);
    });

    function getSelectedMobileDigitRules() {
        const $opt = $('#mobile_country_code option:selected');
        let minDigits = parseInt($opt.data('min-digits')) || 10;
        let maxDigits = parseInt($opt.data('max-digits')) || 10;
        return { minDigits, maxDigits };
    }

    function updateMobileValidationRules() {
        const rules = getSelectedMobileDigitRules();
        const minDigits = rules.minDigits;
        const maxDigits = rules.maxDigits;
        const $mobileInput = $('#mobile_only_digits');
        $mobileInput.attr('maxlength', maxDigits);

        let helpMsg = '';
        if (minDigits === maxDigits) {
            helpMsg = `Select the country code and enter a ${minDigits}-digit phone number.`;
        } else {
            helpMsg = `Select the country code and enter a ${minDigits} to ${maxDigits}-digit phone number.`;
        }
        $('#mobile_help_text').text(helpMsg);
    }

    function validateMobileInput() {
        const $input = $('#mobile_only_digits');
        const value = $input.val().trim();
        const $error = $('#mobile-error');

        $error.addClass('d-none').removeClass('d-block').text('');
        $input.removeClass('is-invalid');

        if (!value) return true;

        const rules = getSelectedMobileDigitRules();
        const minDigits = rules.minDigits;
        const maxDigits = rules.maxDigits;
        const len = value.length;
        const isDigitsOnly = /^[1-9]\d*$/.test(value);

        let msg = '';
        if (!isDigitsOnly) {
            msg = 'Please enter a valid mobile number (digits only, no leading 0).';
        } else if (len < minDigits || len > maxDigits) {
            if (minDigits === maxDigits) {
                msg = `Please enter a valid ${minDigits}-digit mobile number.`;
            } else {
                msg = `Please enter a valid ${minDigits} to ${maxDigits}-digit mobile number.`;
            }
        }

        if (msg) {
            $input.addClass('is-invalid');
            $error.text(msg).removeClass('d-none').addClass('d-block');
            return false;
        }

        return true;
    }

    window.validateMobileInput = validateMobileInput;
    window.PMSEmployeeMobileCheck.init({
        url: '{{ route("employees.check-mobile") }}',
        csrf: '{{ csrf_token() }}',
        validate: validateMobileInput
    });

    $('.email-input').on('blur', function() {
        const email = $(this).val().trim();
        if (!email) return;

        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email)) {
            $(this).addClass('is-invalid');
        } else {
            $(this).removeClass('is-invalid');
        }
    });

    // Handle parent department form submission
    $('#addPrtDptForm').on('submit', function(e) {
        e.preventDefault();
        const $form = $(this);
        const name = $('#prt_dpt_name').val().trim();
        $('#prt-group-error').addClass('d-none').text('');

        if (!name) {
            $('#prt-group-error').removeClass('d-none').text('Please enter a department name.');
            return;
        }

        $('#new_department').val(name);
        $('#new_sub_department').val('');
        setPendingOption($('#prt_department_id'), 'new', name);
        $('#department_id').empty().append('<option value="">Select</option>');

        $('#prtModal .pending-option-note').remove();
        $('#prtModal .modal-body').append(pendingNote('This department will be created only after the employee is saved successfully.'));

        $form[0].reset();
        closePendingModal('prtModal', 'Department is pending until employee creation succeeds.');
    });

    // Handle department form submission
    $('#addDptForm').on('submit', function(e) {
        e.preventDefault();
        const $form = $(this);
        const parentId = $('#dpt_parent_select').val();
        const parentLabel = $('#dpt_parent_select option:selected').text().trim();
        const name = $('#dpt_name').val().trim();
        $('#dpt-group-error').addClass('d-none').text('');

        if (!parentId) {
            $('#dpt-group-error').removeClass('d-none').text('Please select a department.');
            return;
        }

        if (!name) {
            $('#dpt-group-error').removeClass('d-none').text('Please enter a sub department name.');
            return;
        }

        $('#prt_department_id').val(parentId);
        if (parentId === 'new') {
            $('#new_department').val(parentLabel.replace(' (New, pending employee save)', ''));
        }
        $('#new_sub_department').val(name);
        setPendingOption($('#department_id'), 'new', name);

        $('#dptModal .pending-option-note').remove();
        $('#dptModal .modal-body').append(pendingNote('This sub department will be created only after the employee is saved successfully.'));

        $form[0].reset();
        closePendingModal('dptModal', 'Sub department is pending until employee creation succeeds.');
    });

    // Handle designation form submission
    $('#addDesignationForm').on('submit', function (e) {
        e.preventDefault();
        const name = $('#designationName').val().trim();
        const level = $('#designationLevel').val();

        $('#designation-error').addClass('d-none').text('');

        if (!name) {
            $('#designation-error').removeClass('d-none').text('Please enter a designation name.');
            return;
        }

        if (level === '' || level === null) {
            $('#designation-error').removeClass('d-none').text('Please enter a level between 0-{{ \App\Services\DesignationLevels::maximum() }}.');
            return;
        }

        const levelNum = parseInt(level);
        if (isNaN(levelNum) || levelNum < 0 || levelNum > {{ \App\Services\DesignationLevels::maximum() }}) {
            $('#designation-error').removeClass('d-none').text('Level must be a whole number between 0-{{ \App\Services\DesignationLevels::maximum() }}.');
            return;
        }

        $('#new_designation').val(name);
        $('#new_designation_level').val(levelNum);
        setPendingOption($('#designation_id'), 'new', name + ' - Level ' + levelNum);
        $('#designation_id option[value="new"]').attr('data-level', levelNum);
        if (typeof window.syncReportingToByDesignation === 'function') window.syncReportingToByDesignation();

        $('#designationModal .pending-option-note').remove();
        $('#designationModal .modal-body').append(pendingNote('This designation will be created only after the employee is saved successfully.'));

        $('#addDesignationForm')[0].reset();
        closePendingModal('designationModal', 'Designation is pending until employee creation succeeds.');
    });

    // Initialize Select2 for country and language
    function formatCountry(state) {
        if (!state.id) return state.text;
        let flag = $(state.element).data("flag");
        if (flag) {
            return $('<span><img src="' + flag + '" width="20" class="me-2"/> ' + state.text + '</span>');
        }
        return state.text;
    }

    function formatMobileCodeOption(state) {
        if (!state.id) return state.text;
        const el = state.element || $('#mobile_country_code option[value="' + state.id + '"]')[0];
        const flag = $(el).data("flag");
        const country = $(el).data("country");
        const code = state.id;
        if (flag) {
            return $(
                '<span><img src="' + flag + '" width="20" height="14" style="object-fit: cover; border-radius: 2px; margin-right: 8px; vertical-align: middle;" alt="" /> ' +
                (country ? country + ' ' : '') +
                '<strong style="color: #059669;">(' + code + ')</strong></span>'
            );
        }
        return state.text;
    }

    function formatMobileCodeSelection(state) {
        if (!state.id) return state.text;
        let flag = null;
        let code = state.id;

        if (state.element) {
            flag = $(state.element).data('flag');
            code = $(state.element).val() || state.id;
        }

        if (!flag) {
            const $selectedOption = $('#mobile_country_code option:selected');
            if ($selectedOption.length && $selectedOption.val() === state.id) {
                flag = $selectedOption.data('flag');
            } else {
                const $matched = $('#mobile_country_code option').filter(function() {
                    return $(this).val() === state.id;
                }).first();
                if ($matched.length) {
                    flag = $matched.data('flag');
                }
            }
        }

        if (flag) {
            return $(
                '<span class="country-code-selection-item d-inline-flex align-items-center">' +
                    '<img src="' + flag + '" width="20" height="14" style="object-fit: cover; border-radius: 2px; margin-right: 6px; flex-shrink: 0;" alt="" />' +
                    '<strong class="country-dial-code">' + code + '</strong>' +
                '</span>'
            );
        }

        return $('<span class="country-code-selection-item"><strong class="country-dial-code">' + code + '</strong></span>');
    }

    function formatMobileCodeSelection(state) {
        if (!state.id) return state.text;
        const flag = $(state.element).data("flag");
        const code = state.id;
        if (flag) {
            return $('<span><img src="' + flag + '" width="20" height="14" style="object-fit: cover; border-radius: 2px; vertical-align: middle; margin-right: 6px;"/> <span class="country-dial-code" style="font-weight: 600; vertical-align: middle; font-size: 0.95rem;">' + code + '</span></span>');
        }
        return $('<span><span class="country-dial-code" style="font-weight: 600; vertical-align: middle; font-size: 0.95rem;">' + code + '</span></span>');
    }

    function syncMobileHidden() {
        const code = $('#mobile_country_code').val() || '+91';
        const mobile = $('#mobile_only_digits').val() || '';
        $('#mobile_with_code').val(mobile ? code + mobile : '');
    }

    if ($('#country').length) {
        $('#country').select2({
            theme: "bootstrap-5",
            templateResult: formatCountry,
            templateSelection: formatCountry,
            placeholder: "Select Country",
            allowClear: true
        });

        $('#country').on('change', function () {
            const countryName = $(this).val();
            const selected = $('#mobile_country_code option').filter(function () {
                return $(this).data('country') === countryName;
            }).first();
            if (selected.length) {
                $('#mobile_country_code option').prop('selected', false);
                selected.prop('selected', true);
                $('#mobile_country_code').trigger('change');
            }
        });
    }

    if ($('#mobile_country_code').length) {
        $('#mobile_country_code').select2({
            theme: "bootstrap-5",
            dropdownCssClass: "country-code-select2-dropdown",
            templateResult: formatMobileCodeOption,
            templateSelection: formatMobileCodeSelection,
            width: '125px',
            dropdownAutoWidth: true
        }).on('change', function () {
            updateMobileValidationRules();
            syncMobileHidden();
            if ($('#mobile_only_digits').val().trim() !== '') {
                validateMobileInput();
                $('#mobile_only_digits').trigger('blur');
            }
        });

        updateMobileValidationRules();
    }

    if ($('#language').length) {
        $('#language').select2({
            theme: "bootstrap-5",
            templateResult: formatCountry,
            templateSelection: formatCountry,
            placeholder: "Select Language",
            allowClear: true
        });
    }

    @include('admin.employees.partials.reporting-hierarchy-script')
    @include('admin.employees.partials.employee-id-check-script')
});
</script>
@endpush

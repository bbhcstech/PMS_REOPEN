<!doctype html>
<html lang="en">
<head>
    @include('partials.pwa')
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Client Portal Login - PMS REOPEN</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/boxicons@latest/css/boxicons.min.css" />
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            font-family: "Inter", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background:
                radial-gradient(circle at 12% 18%, rgba(47, 107, 255, 0.16), transparent 34%),
                radial-gradient(circle at 86% 84%, rgba(16, 185, 129, 0.14), transparent 36%),
                linear-gradient(135deg, #EEF4FF 0%, #F8FAFC 55%, #E8EEF9 100%);
            color: #0F172A;
        }
        .auth-card {
            width: min(460px, 100%);
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 22px;
            padding: 36px 32px;
            box-shadow: 0 24px 56px rgba(15, 23, 42, 0.10);
        }
        .brand-row {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
        }
        .brand-badge {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: linear-gradient(135deg, #2F6BFF, #1E4FCC);
            color: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            box-shadow: 0 10px 22px rgba(47, 107, 255, 0.25);
        }
        h1 { font-size: 1.45rem; font-weight: 800; margin: 0 0 4px; color: #0F172A; }
        p.subtitle { margin: 0 0 22px; font-size: 0.92rem; color: #475569; line-height: 1.5; }
        label { display: block; font-size: 0.85rem; font-weight: 600; margin: 14px 0 6px; color: #1E293B; }
        input[type="email"], input[type="password"], input[type="text"] {
            width: 100%;
            padding: 11px 13px;
            border: 1px solid #CBD5E1;
            border-radius: 10px;
            font-size: 0.94rem;
            background: #F8FAFC;
            transition: border-color .15s, box-shadow .15s;
        }
        input:focus {
            outline: none;
            background: #FFFFFF;
            border-color: #2F6BFF;
            box-shadow: 0 0 0 3px rgba(47, 107, 255, 0.18);
        }
        .row-between {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-top: 14px;
            font-size: 0.86rem;
        }
        .remember { display: inline-flex; align-items: center; gap: 7px; color: #475569; margin: 0; font-weight: 500; cursor: pointer; }
        .link { color: #2F6BFF; text-decoration: none; font-weight: 600; }
        .link:hover { text-decoration: underline; }
        .btn-submit {
            width: 100%;
            margin-top: 22px;
            padding: 12px;
            border: 0;
            border-radius: 12px;
            background: linear-gradient(135deg, #2F6BFF, #1E4FCC);
            color: #FFFFFF;
            font-weight: 700;
            font-size: 0.98rem;
            cursor: pointer;
            box-shadow: 0 10px 22px rgba(47, 107, 255, 0.24);
        }
        .btn-submit:hover { filter: brightness(1.04); }
        .alert {
            padding: 11px 13px;
            border-radius: 10px;
            font-size: 0.88rem;
            margin-bottom: 16px;
        }
        .alert-error { background: #FEF2F2; border: 1px solid #FECACA; color: #991B1B; }
        .alert-success { background: #ECFDF5; border: 1px solid #A7F3D0; color: #065F46; }
        .footer-note {
            margin-top: 22px;
            padding-top: 16px;
            border-top: 1px solid #E2E8F0;
            text-align: center;
            font-size: 0.84rem;
            color: #64748B;
        }
    </style>
</head>
<body>
<main class="auth-card">
    <div class="brand-row">
        <div class="brand-badge"><i class="bx bx-briefcase-alt-2"></i></div>
        <div>
            <div style="font-size: 0.78rem; text-transform: uppercase; letter-spacing: .08em; color: #2F6BFF; font-weight: 700;">PMS REOPEN</div>
            <div style="font-size: 1.05rem; font-weight: 800; color: #0F172A;">Client Support & Project Portal</div>
        </div>
    </div>

    <h1>Client Sign In</h1>
    <p class="subtitle">Access your authorized projects, track progress, raise support tickets, and confirm resolutions.</p>

    @if(session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if(isset($errors) && $errors->any())
        <div class="alert alert-error" role="alert">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('client.login.store') }}">
        @csrf
        <label for="clientEmail">Email address</label>
        <input id="clientEmail" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="you@company.com">

        <label for="clientPassword">Password</label>
        <input id="clientPassword" type="password" name="password" required autocomplete="current-password" placeholder="Enter your password">

        <label for="clientCompanyCode">Company code <span style="font-weight:400;color:#64748B;">(optional)</span></label>
        <input id="clientCompanyCode" type="text" name="company_code" value="{{ old('company_code') }}" autocomplete="organization" placeholder="e.g. SUP001">

        <div class="row-between">
            <label class="remember">
                <input type="checkbox" name="remember" value="1">
                <span>Keep me signed in</span>
            </label>
            <a href="{{ route('client.password.request') }}" class="link">Forgot password?</a>
        </div>

        <button type="submit" class="btn-submit">Sign in to Client Portal</button>
    </form>

    <div class="footer-note">
        Internal team member? <a href="{{ route('login') }}" class="link">Go to Staff Login</a>
    </div>
</main>
</body>
</html>

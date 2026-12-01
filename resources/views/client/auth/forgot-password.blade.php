<!doctype html>
<html lang="en">
<head>
    @include('partials.pwa')
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Reset Client Password - PMS REOPEN</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px 16px;
               font-family: "Inter", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; background: linear-gradient(135deg, #EEF4FF, #F8FAFC); color: #0F172A; }
        .card { width: min(440px, 100%); background: #fff; border: 1px solid #E2E8F0; border-radius: 20px; padding: 32px 28px; box-shadow: 0 20px 45px rgba(15, 23, 42, .08); }
        h1 { font-size: 1.35rem; margin: 0 0 8px; }
        p { color: #475569; font-size: .92rem; line-height: 1.5; margin: 0 0 18px; }
        label { display: block; font-size: .86rem; font-weight: 600; margin: 12px 0 6px; }
        input { width: 100%; padding: 11px 13px; border: 1px solid #CBD5E1; border-radius: 10px; font-size: .94rem; }
        button { width: 100%; margin-top: 20px; padding: 12px; border: 0; border-radius: 12px; background: #2F6BFF; color: #fff; font-weight: 700; cursor: pointer; }
        .alert-success { background: #ECFDF5; border: 1px solid #A7F3D0; color: #065F46; padding: 10px 12px; border-radius: 10px; margin-bottom: 14px; font-size: .88rem; }
        .alert-error { background: #FEF2F2; border: 1px solid #FECACA; color: #991B1B; padding: 10px 12px; border-radius: 10px; margin-bottom: 14px; font-size: .88rem; }
        a { color: #2F6BFF; font-weight: 600; text-decoration: none; }
    </style>
</head>
<body>
<main class="card">
    <h1>Forgot Client Password</h1>
    <p>Enter your registered client email address and we will email you a secure single-use password reset link.</p>

    @if(session('status'))
        <div class="alert-success">{{ session('status') }}</div>
    @endif
    @if(isset($errors) && $errors->any())
        <div class="alert-error">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
    @endif

    <form method="POST" action="{{ route('client.password.email') }}">
        @csrf
        <label for="resetEmail">Email address</label>
        <input id="resetEmail" type="email" name="email" value="{{ old('email') }}" required autofocus>

        <label for="resetCompanyCode">Company code (optional)</label>
        <input id="resetCompanyCode" type="text" name="company_code" value="{{ old('company_code') }}">

        <button type="submit">Send Password Reset Link</button>
    </form>

    <div style="margin-top: 18px; text-align: center; font-size: .88rem;">
        <a href="{{ route('client.login') }}">Back to Client Sign In</a>
    </div>
</main>
</body>
</html>

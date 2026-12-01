<!doctype html>
<html lang="en">
<head>
    @include('partials.pwa')
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Set New Password - PMS REOPEN Client Portal</title>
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
        .readonly { background: #F1F5F9; color: #475569; }
        .hint { font-size: .78rem; color: #64748B; margin-top: 6px; }
        button { width: 100%; margin-top: 20px; padding: 12px; border: 0; border-radius: 12px; background: #2F6BFF; color: #fff; font-weight: 700; cursor: pointer; }
        .alert-error { background: #FEF2F2; border: 1px solid #FECACA; color: #991B1B; padding: 10px 12px; border-radius: 10px; margin-bottom: 14px; font-size: .88rem; }
        a { color: #2F6BFF; font-weight: 600; text-decoration: none; }
    </style>
</head>
<body>
<main class="card">
    @if(!empty($invalid))
        <h1>Reset link expired or already used</h1>
        <p>This password reset link is no longer valid. Please request a fresh link from the <a href="{{ route('client.password.request') }}">forgot password</a> page.</p>
    @else
        <h1>Create New Password</h1>
        <p>Choose a strong new password for your {{ $company?->name ?? 'PMS REOPEN' }} Client Portal account.</p>

        @if(isset($errors) && $errors->any())
            <div class="alert-error">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
        @endif

        <form method="POST" action="{{ $submitUrl }}">
            @csrf
            <label>Client Email</label>
            <input type="email" class="readonly" value="{{ $email ?? '' }}" readonly>

            <label for="newPassword">New Password</label>
            <input id="newPassword" type="password" name="password" required autocomplete="new-password">
            <div class="hint">Minimum 8 characters including uppercase, lowercase, number, and special character.</div>

            <label for="confirmPassword">Confirm Password</label>
            <input id="confirmPassword" type="password" name="password_confirmation" required autocomplete="new-password">

            <button type="submit">Update Password</button>
        </form>
    @endif
</main>
</body>
</html>

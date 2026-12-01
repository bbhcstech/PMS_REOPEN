<!doctype html>
<html lang="en">
<head>
    @include('partials.pwa')
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Activate Client Portal{{ !empty($company?->name) ? ' - ' . $company->name : '' }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px 16px;
               font-family: "Inter", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; background: linear-gradient(135deg, #EEF2FF, #F8FAFC); color: #0F172A; }
        .card { width: min(460px, 100%); background: #fff; border: 1px solid #E2E8F0; border-radius: 20px; padding: 32px 28px; box-shadow: 0 20px 45px rgba(15, 23, 42, .08); }
        h1 { font-size: 1.4rem; margin: 0 0 6px; }
        p { margin: 0 0 18px; color: #475569; line-height: 1.5; font-size: .95rem; }
        label { display: block; font-weight: 600; font-size: .88rem; margin: 14px 0 6px; }
        input { width: 100%; padding: 11px 13px; border: 1px solid #CBD5E1; border-radius: 10px; font-size: .95rem; }
        .readonly { background: #F1F5F9; color: #475569; }
        .hint { font-size: .78rem; color: #64748B; margin-top: 6px; }
        .errors { background: #FEF2F2; border: 1px solid #FECACA; color: #991B1B; border-radius: 10px; padding: 10px 12px; font-size: .88rem; margin-bottom: 8px; }
        button { width: 100%; margin-top: 22px; padding: 12px; border: 0; border-radius: 12px; background: #2F6BFF; color: #fff; font-weight: 700; font-size: 1rem; cursor: pointer; }
        a { color: #2F6BFF; }
    </style>
</head>
<body>
<main class="card">
    @if(!empty($invalid))
        <h1>This activation link is no longer valid</h1>
        <p>The link has expired or has already been used. Please contact {{ $company?->name ?? 'your account manager' }} for a new activation link, or <a href="{{ route('client.login') }}">sign in</a>.</p>
    @else
        <h1>Activate Client Portal</h1>
        <p>Welcome to <strong>{{ $company->name }}</strong>. Set your password to access your projects and support tickets.</p>

        @if(isset($errors) && $errors->any())
            <div class="errors">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
        @endif

        <form method="POST" action="{{ $submitUrl }}">
            @csrf
            <label for="inviteEmailReadonly">Email</label>
            <input id="inviteEmailReadonly" type="email" class="readonly" value="{{ $user->email }}" readonly>

            <label for="inviteName">Your Name</label>
            <input id="inviteName" name="name" type="text" value="{{ old('name', $user->name) }}" required maxlength="191">

            <label for="invitePassword">Create Password</label>
            <input id="invitePassword" name="password" type="password" required autocomplete="new-password">
            <div class="hint">At least 8 characters with uppercase, lowercase, number, and special character.</div>

            <label for="invitePasswordConfirm">Confirm Password</label>
            <input id="invitePasswordConfirm" name="password_confirmation" type="password" required autocomplete="new-password">

            <button type="submit">Activate & Enter Portal</button>
        </form>
    @endif
</main>
</body>
</html>

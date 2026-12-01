<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\Central\Company;
use App\Models\{Client, User};
use App\Services\{AuthenticationSession, PasswordManagementService, SecureCompanyLogin};
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\{RedirectResponse, Request, Response};
use Illuminate\Support\Facades\{Auth, DB, Hash, Log, Mail, RateLimiter, URL};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ClientAuthController extends Controller
{
    public function showLogin(Request $request): Response|RedirectResponse
    {
        if (Auth::guard('web')->check()) {
            $user = Auth::guard('web')->user();
            if ($user && $user->normalizedRole() === 'client') {
                return redirect()->route('client.dashboard');
            }
            return redirect()->route('dashboard');
        }

        $request->session()->regenerateToken();

        return response()
            ->view('client.auth.login')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $user = Auth::guard('web')->user();
        if (! $user || $user->normalizedRole() !== 'client' || ! $user->company_id || ! $user->clientProfile()) {
            app(AuthenticationSession::class)->clear($request);
            throw ValidationException::withMessages([
                'email' => 'This portal is restricted to registered client accounts.',
            ]);
        }

        $request->session()->regenerate();
        if (Auth::guard('super_admin')->check()) {
            Auth::guard('super_admin')->logout();
        }

        return redirect()->intended(route('client.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        app(AuthenticationSession::class)->logout($request);

        return redirect()->route('client.login')->with('status', 'You have been signed out safely.');
    }

    public function showForgotPassword()
    {
        return view('client.auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'company_code' => ['nullable', 'string', 'max:100'],
        ]);

        $throttleKey = 'client-reset|' . strtolower($data['email']) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'email' => "Please wait {$seconds} seconds before requesting another reset link.",
            ]);
        }
        RateLimiter::hit($throttleKey, 60);

        $email = strtolower(trim($data['email']));
        $primary = DB::connection('session_db')->getDatabaseName();
        $matches = [];

        $companies = Company::on('central')->whereNotNull('db_name')
            ->when(! empty($data['company_code']), fn ($q) => $q->where('company_code', $data['company_code']))
            ->cursor();

        foreach ($companies as $company) {
            try {
                $this->useDatabase($company->db_name);
                $user = User::withoutGlobalScopes()
                    ->where('company_id', $company->id)
                    ->whereRaw('LOWER(email) = ?', [$email])
                    ->whereRaw('LOWER(role) = ?', ['client'])
                    ->first();

                if ($user && $user->canLogin()) {
                    $matches[] = [$company, $user];
                }
            } catch (\Throwable $e) {
                continue;
            }
        }
        $this->useDatabase($primary);

        if (count($matches) === 1) {
            [$company, $user] = $matches[0];
            $resetUrl = URL::temporarySignedRoute('client.password.reset', now()->addMinutes(60), [
                'company' => $company->id,
                'user' => $user->id,
                'v' => self::passwordFingerprint($user),
            ]);

            try {
                Mail::raw(
                    "Hello {$user->name},\n\nUse this single-use link (valid for 60 minutes) to reset your {$company->name} Client Portal password:\n\n{$resetUrl}\n\nIf you did not request a password reset, you can safely ignore this email.",
                    function ($message) use ($user, $company) {
                        $message->to($user->email, $user->name)
                            ->subject($company->name . ' — Client Portal Password Reset');
                    }
                );
            } catch (\Throwable $e) {
                Log::warning('Client password reset mail failed: ' . $e->getMessage());
            }
        }

        return back()->with('status', 'If a matching client account exists, a password reset link has been sent to your email address.');
    }

    public function showResetForm(Request $request, int $company, int $user)
    {
        [$companyModel, $clientUser] = $this->resolveResetUser($request, $company, $user);

        if (! $clientUser) {
            return response()->view('client.auth.reset-password', [
                'invalid' => true,
                'company' => $companyModel,
                'submitUrl' => null,
            ], 410);
        }

        $submitUrl = URL::temporarySignedRoute('client.password.update', now()->addMinutes(30), [
            'company' => $companyModel->id,
            'user' => $clientUser->id,
            'v' => self::passwordFingerprint($clientUser),
        ]);

        return view('client.auth.reset-password', [
            'invalid' => false,
            'company' => $companyModel,
            'email' => $clientUser->email,
            'submitUrl' => $submitUrl,
        ]);
    }

    public function resetPassword(Request $request, int $company, int $user): RedirectResponse
    {
        [$companyModel, $clientUser] = $this->resolveResetUser($request, $company, $user);
        if (! $clientUser) {
            return redirect()->route('client.login')->withErrors(['email' => 'This password reset link is invalid or has already been used.']);
        }

        $request->validate([
            'password' => ['required', 'string', 'confirmed'],
        ]);
        PasswordManagementService::validateComplexity($request->password, 'password');

        DB::connection('tenant')->transaction(function () use ($clientUser, $request) {
            $hashed = Hash::make($request->password);
            $clientUser->forceFill([
                'password' => $hashed,
                'remember_token' => Str::random(60),
            ])->save();

            if ($client = $clientUser->clientProfile()) {
                $client->forceFill(['password' => $hashed])->saveQuietly();
            }

            event(new PasswordReset($clientUser));
        });

        return redirect()->route('client.login')->with('status', 'Your password has been reset. You may now sign in.');
    }

    public static function passwordFingerprint(User $user): string
    {
        return substr(hash_hmac('sha256', (string) $user->getAuthPassword() . '|' . $user->id, (string) config('app.key')), 0, 24);
    }

    /** @return array{0: ?Company, 1: ?User} */
    private function resolveResetUser(Request $request, int $companyId, int $userId): array
    {
        $company = Company::on('central')->whereNotNull('db_name')->find($companyId);
        if (! $company) {
            abort(404);
        }

        $this->useDatabase($company->db_name);

        $user = User::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->whereRaw('LOWER(role) = ?', ['client'])
            ->find($userId);

        if (! $user || ! $user->canLogin()
            || ! hash_equals(self::passwordFingerprint($user), (string) $request->query('v', ''))) {
            return [$company, null];
        }

        return [$company, $user];
    }

    private function useDatabase(string $database): void
    {
        config([
            'database.connections.tenant.database' => $database,
            'database.connections.mysql.database' => $database,
            'database.connections.mysql.url' => null,
        ]);
        DB::purge('tenant');
        DB::purge('mysql');
    }
}

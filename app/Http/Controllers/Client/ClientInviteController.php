<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Central\Company;
use App\Models\{Client, User};
use App\Services\{ClientPortalSchema, PasswordManagementService};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB, Hash, Log, Mail, Schema, URL};
use Illuminate\Support\Str;

/**
 * Expiring, single-use Client Portal activation links.
 * Reuses existing Client rows and links/provisions a single User(role=client) without sending plaintext passwords.
 */
class ClientInviteController extends Controller
{
    public const VALID_DAYS = 7;

    public static function inviteUrl(User $user, int $companyId): string
    {
        return URL::temporarySignedRoute('client-invite.show', now()->addDays(self::VALID_DAYS), [
            'company' => $companyId,
            'user' => $user->id,
            'v' => self::fingerprint($user),
        ]);
    }

    public static function fingerprint(User $user): string
    {
        return substr(hash_hmac('sha256', (string) $user->getAuthPassword() . '|' . $user->id, (string) config('app.key')), 0, 20);
    }

    /**
     * Provision/refresh an activation link for an existing Client record (Admin/HR action).
     */
    public function sendInvite(Request $request, Client $client)
    {
        $actor = auth()->user();
        abort_unless($actor && in_array($actor->normalizedRole(), ['admin', 'hr', 'superadmin'], true), 403);
        ClientPortalSchema::ensure();

        $companyId = (int) ($client->company_id ?: $actor->company_id);
        abort_unless($companyId && (! $actor->company_id || (int) $actor->company_id === $companyId), 403);
        abort_unless(filled($client->email), 422, 'Client email is required to send a portal activation link.');

        $user = DB::connection('tenant')->transaction(function () use ($client, $companyId) {
            $user = $client->user_id
                ? User::withoutGlobalScopes()->where('company_id', $companyId)->find($client->user_id)
                : null;

            if (! $user) {
                $user = User::withoutGlobalScopes()
                    ->where('company_id', $companyId)
                    ->whereRaw('LOWER(email) = ?', [strtolower(trim((string) $client->email))])
                    ->first();
            }

            if ($user) {
                abort_if($user->normalizedRole() !== 'client', 422, 'This email belongs to an internal staff account and cannot be converted into a client identity.');
            } else {
                $user = User::create([
                    'company_id' => $companyId,
                    'name' => $client->name,
                    'email' => $client->email,
                    'mobile' => $client->mobile,
                    'password' => Hash::make(Str::random(40)),
                    'role' => 'client',
                    'login_allowed' => (bool) ($client->login_allowed ?? true),
                    'profile_image' => $client->profile_picture,
                ]);
            }

            if (Schema::connection('tenant')->hasColumn('clients', 'user_id') && (int) $client->user_id !== (int) $user->id) {
                $client->forceFill(['user_id' => $user->id])->saveQuietly();
            }

            return $user;
        });

        $company = Company::on('central')->find($companyId);
        $inviteUrl = self::inviteUrl($user, $companyId);

        if ($company) {
            try {
                Mail::raw(
                    "Hello {$client->name},\n\nYou have been invited to the {$company->name} Client Portal.\nSet up your password using this single-use link (valid for " . self::VALID_DAYS . " days):\n\n{$inviteUrl}\n",
                    function ($message) use ($client, $company) {
                        $message->to($client->email, $client->name)
                            ->subject($company->name . ' — Activate Your Client Portal Account');
                    }
                );
            } catch (\Throwable $e) {
                Log::warning('Client activation email failed: ' . $e->getMessage());
            }
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'invite_url' => $inviteUrl,
                'message' => 'Single-use client portal activation link prepared.',
            ]);
        }

        return back()->with('success', 'Client portal activation link generated cleanly.')
            ->with('client_invite_url', $inviteUrl);
    }

    public function show(Request $request, int $company, int $user)
    {
        [$companyModel, $invitee] = $this->resolve($request, $company, $user);
        if (! $invitee) {
            return response()->view('client.auth.invite-accept', ['invalid' => true, 'company' => $companyModel], 410);
        }

        $submitUrl = URL::temporarySignedRoute('client-invite.complete', now()->addHours(2), [
            'company' => $companyModel->id,
            'user' => $invitee->id,
            'v' => self::fingerprint($invitee),
        ]);

        return view('client.auth.invite-accept', [
            'invalid' => false,
            'company' => $companyModel,
            'user' => $invitee,
            'submitUrl' => $submitUrl,
        ]);
    }

    public function complete(Request $request, int $company, int $user)
    {
        [$companyModel, $invitee] = $this->resolve($request, $company, $user);
        if (! $invitee) {
            return response()->view('client.auth.invite-accept', ['invalid' => true, 'company' => $companyModel], 410);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'password' => ['required', 'string', 'confirmed'],
        ]);
        PasswordManagementService::validateComplexity($data['password'], 'password');

        DB::connection('tenant')->transaction(function () use ($invitee, $data) {
            $hashed = Hash::make($data['password']);
            $invitee->forceFill([
                'name' => $data['name'],
                'password' => $hashed,
                'login_allowed' => 1,
                'remember_token' => Str::random(60),
            ])->save();

            if ($client = $invitee->clientProfile()) {
                $client->forceFill([
                    'name' => $data['name'],
                    'password' => $hashed,
                    'login_allowed' => 1,
                    'status' => 'active',
                ])->saveQuietly();
            }
        });

        $request->session()->regenerate();
        $request->session()->put([
            'current_company_id' => $companyModel->id,
            'current_company_db' => $companyModel->db_name,
            'current_company_name' => $companyModel->name,
        ]);
        Auth::guard('web')->login($invitee);

        return redirect()->route('client.dashboard')->with('success', 'Welcome to ' . $companyModel->name . ' Client Portal!');
    }

    /** @return array{0: ?Company, 1: ?User} */
    private function resolve(Request $request, int $companyId, int $userId): array
    {
        $company = Company::on('central')->whereNotNull('db_name')->find($companyId);
        if (! $company) {
            abort(404);
        }

        config([
            'database.connections.tenant.database' => $company->db_name,
            'database.connections.mysql.database' => $company->db_name,
            'database.connections.mysql.url' => null,
        ]);
        DB::purge('tenant');
        DB::purge('mysql');

        ClientPortalSchema::ensure();

        $user = User::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->whereRaw('LOWER(role) = ?', ['client'])
            ->find($userId);

        if (! $user || ! $user->login_allowed || $user->archived_at
            || ! hash_equals(self::fingerprint($user), (string) $request->query('v', ''))) {
            return [$company, null];
        }

        return [$company, $user];
    }
}

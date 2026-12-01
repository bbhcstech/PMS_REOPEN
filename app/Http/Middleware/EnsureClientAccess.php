<?php

namespace App\Http\Middleware;

use App\Services\{ClientPortalSchema, TenantScope};
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, View};
use Symfony\Component\HttpFoundation\Response;

class EnsureClientAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guard('super_admin')->check() || TenantScope::isPlatformAdmin()) {
            abort(403, 'Client portal is reserved for client accounts.');
        }

        $user = Auth::guard('web')->user();
        if (! $user) {
            return redirect()->route('client.login');
        }

        if ($user->normalizedRole() !== 'client' || ! $user->company_id || ! $user->canLogin()) {
            abort(403, 'Unauthorized access to Client Portal.');
        }

        ClientPortalSchema::ensure();

        $client = $user->clientProfile();
        if (! $client || ($client->company_id && (int) $client->company_id !== (int) $user->company_id)) {
            abort(403, 'Client profile is not linked to this company workspace.');
        }

        $request->attributes->set('client_profile', $client);
        View::share('portalClient', $client);

        return $next($request);
    }
}

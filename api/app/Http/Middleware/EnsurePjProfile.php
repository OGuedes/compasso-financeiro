<?php

namespace App\Http\Middleware;

use App\Models\Profile;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** DAS e faturamento existem só para perfil PJ (CA-1.8-5). Roda depois de active.profile. */
class EnsurePjProfile
{
    public function handle(Request $request, Closure $next): Response
    {
        $profileId = app()->bound('current_profile_id') ? app('current_profile_id') : null;
        $profile = $profileId ? Profile::find($profileId) : null;

        if (! $profile || $profile->type !== 'pj') {
            return response()->json(['error' => ['message' => 'DAS e faturamento são só para perfil de empresa (PJ).']], 403);
        }

        return $next($request);
    }
}

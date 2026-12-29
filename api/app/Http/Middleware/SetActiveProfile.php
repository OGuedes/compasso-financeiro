<?php

namespace App\Http\Middleware;

use App\Models\Profile;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetActiveProfile
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $profileId = $request->header('X-Active-Profile');

        if ($user && $profileId) {
            $profile = Profile::where('id', $profileId)
                ->where('user_id', $user->id)
                ->where('is_active', true)
                ->first();

            app()->instance('current_profile_id', $profile?->id);
        } else {
            app()->instance('current_profile_id', null);
        }

        return $next($request);
    }
}

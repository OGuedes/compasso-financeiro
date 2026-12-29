<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class LogoutController extends Controller
{
    public function destroy(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();
        $request->session()->forget(['two_factor_verified', 'two_factor_verified_at', 'api_token']);

        return response()->json(null, 204);
    }
}

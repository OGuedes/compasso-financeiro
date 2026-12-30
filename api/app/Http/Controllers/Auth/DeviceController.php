<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Aparelhos confiáveis do usuário: listar e desconfiar de todos. */
class DeviceController extends Controller
{
    public function index(Request $request)
    {
        return response()->json($request->user()->devices()->where('expires_at', '>', now())->latest('last_used_at')
            ->get(['id', 'name', 'last_used_at', 'expires_at']));
    }

    public function destroyAll(Request $request)
    {
        $count = $request->user()->devices()->delete();

        return response()->json(['removed' => $count, 'message' => 'Nenhum aparelho é mais confiável. O próximo login pede o código.']);
    }
}

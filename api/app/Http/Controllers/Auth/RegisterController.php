<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class RegisterController extends Controller
{
    public function store(RegisterRequest $request)
    {
        // Spec 1.1: e-mail já cadastrado responde 409 (conflito), não 422.
        if (User::whereRaw('lower(email) = ?', [mb_strtolower($request->validated('email'))])->exists()) {
            return response()->json(['error' => ['message' => 'Este e-mail já está cadastrado.']], 409);
        }

        $user = User::create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => Hash::make($request->validated('password')),
            'email_verified_at' => null,
        ]);
        $user->acceptTerms($request);

        $hash = hash('sha256', $user->email . $user->id . config('app.key'));
        $verifyUrl = rtrim(config('app.url'), '/') . "/api/v1/email/verify/{$user->id}/{$hash}";

        // Falha no serviço de e-mail não pode derrubar o cadastro: a conta já existe e o app
        // funciona sem a verificação. Fica no log para corrigir o envio.
        try {
            Mail::raw(
                "Olá, {$user->name}! Verifique o seu e-mail no Compasso: {$verifyUrl}",
                function ($message) use ($user) {
                    $message->to($user->email)
                        ->subject('Compasso - verifique o seu e-mail');
                }
            );
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'email_verified_at' => $user->email_verified_at,
            ],
            'message' => 'Cadastro criado. Verifique o seu e-mail antes de usar o sistema.',
        ], 201);
    }
}

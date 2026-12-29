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
        $user = User::create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => Hash::make($request->validated('password')),
            'email_verified_at' => null,
        ]);

        $hash = hash('sha256', $user->email . $user->id . config('app.key'));
        $verifyUrl = rtrim(config('app.url'), '/') . "/api/v1/email/verify/{$user->id}/{$hash}";

        Mail::raw(
            "Olá, {$user->name}! Verifique o seu e-mail no Compasso: {$verifyUrl}",
            function ($message) use ($user) {
                $message->to($user->email)
                    ->subject('Compasso - verifique o seu e-mail');
            }
        );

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

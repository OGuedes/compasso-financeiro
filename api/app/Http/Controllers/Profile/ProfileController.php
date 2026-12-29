<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\ProfileRequest;
use App\Models\Profile;
use App\Models\ProfileTool;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    use AuthorizesRequests;
    public function index(Request $request)
    {
        return response()->json([
            'profiles' => $request->user()->profiles()->orderBy('is_active', 'desc')->orderBy('name')->get(),
        ]);
    }

    public function store(ProfileRequest $request)
    {
        $user = $request->user();
        $data = $request->validated();
        $type = $data['type'];
        $normalized = $this->normalizeDocument($data[$type === 'pf' ? 'cpf' : 'cnpj'] ?? null);

        if ($type === 'pf' && !$normalized) {
            return response()->json(['error' => ['message' => 'Informe o CPF para um perfil PF.']], 422);
        }
        if ($type === 'pj' && !$normalized) {
            return response()->json(['error' => ['message' => 'Informe o CNPJ para um perfil PJ.']], 422);
        }

        // unicidade de CPF/CNPJ por usuário (verificação em código, pois as colunas são criptografadas)
        $existing = Profile::where('user_id', $user->id)->where('type', $type)->get();
        foreach ($existing as $profile) {
            $value = $type === 'pf' ? $profile->cpf : $profile->cnpj;
            if ($value && $value === $normalized) {
                return response()->json([
                    'error' => ['message' => 'Já existe um perfil ' . strtoupper($type) . ' com este documento.'],
                ], 422);
            }
        }

        $this->authorize('create', Profile::class);

        $profile = Profile::create([
            'user_id' => $user->id,
            'type' => $type,
            'name' => $data['name'],
            'cpf' => $type === 'pf' ? $normalized : null,
            'cnpj' => $type === 'pj' ? $normalized : null,
            'is_active' => true,
        ]);

        ProfileTool::create(['profile_id' => $profile->id]);

        return response()->json([
            'profile' => $profile->load('tool'),
            'message' => 'Perfil criado com sucesso.',
        ], 201);
    }

    protected function normalizeDocument(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        return preg_replace('/\D/', '', $value);
    }

    public function show(Request $request, Profile $profile)
    {
        $this->authorize('view', $profile);

        return response()->json([
            'profile' => $profile->load('tool'),
        ]);
    }

    public function update(ProfileRequest $request, Profile $profile)
    {
        $this->authorize('update', $profile);

        $data = $request->validated();
        $profile->update(array_filter($data, fn ($value) => $value !== null));

        return response()->json([
            'profile' => $profile->load('tool'),
            'message' => 'Perfil atualizado.',
        ]);
    }

    public function destroy(Profile $profile)
    {
        $this->authorize('delete', $profile);

        $profile->delete();

        return response()->json(null, 204);
    }

    public function switch(Request $request, Profile $profile)
    {
        $this->authorize('switch', $profile);

        $request->session()->put('active_profile_id', $profile->id);

        $token = $request->user()->createToken('api')->plainTextToken;

        return response()->json([
            'profile' => $profile->load('tool'),
            'token' => $token,
            'message' => 'Perfil ativo alterado.',
        ]);
    }
}

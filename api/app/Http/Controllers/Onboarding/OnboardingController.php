<?php

namespace App\Http\Controllers\Onboarding;

use App\Core\HttpException;
use App\Http\Controllers\Controller;
use App\Models\Profile;
use App\Models\ProfileTool;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Primeiro acesso por perfil: finalidade (do usuário) e ferramentas (do perfil ativo). */
class OnboardingController extends Controller
{
    public function show(Request $request)
    {
        return response()->json($this->present($request, $this->tools()));
    }

    public function update(Request $request)
    {
        $keys = array_keys(config('tools'));
        $data = $request->validate([
            'purpose' => ['sometimes', 'nullable', Rule::in(['personal', 'business', 'both'])],
            'tools' => ['required', 'array'],
            'tools.*' => ['boolean'],
        ]);
        $unknown = array_diff(array_keys($data['tools']), $keys);
        if ($unknown) {
            throw new HttpException(422, 'Ferramenta desconhecida.', ['tools' => ['Ferramenta desconhecida: ' . implode(', ', $unknown)]]);
        }

        $tools = $this->tools();
        $profile = $this->profile();
        $values = [];
        foreach ($keys as $key) {
            $values[$key] = (bool) ($data['tools'][$key] ?? $tools->{$key});
        }
        $values['planning'] = true; // base, sempre ligada
        if ($profile->type !== 'pj') {
            $values['das'] = false; // DAS só existe para empresa
        }
        $tools->fill($values + ['completed_at' => $tools->completed_at ?? now()])->save();

        if (array_key_exists('purpose', $data)) {
            $request->user()->forceFill(['purpose' => $data['purpose']])->save();
        }

        return response()->json($this->present($request, $tools->refresh()));
    }

    private function profile(): Profile
    {
        $id = app()->bound('current_profile_id') ? app('current_profile_id') : null;
        if (! $id) {
            throw new HttpException(422, 'Escolha um perfil primeiro.');
        }

        return Profile::findOrFail($id);
    }

    /** Perfis antigos sem linha de ferramentas ganham uma agora (pendente). */
    private function tools(): ProfileTool
    {
        $profile = $this->profile();

        return ProfileTool::firstOrCreate(['profile_id' => $profile->id]);
    }

    private function present(Request $request, ProfileTool $tools): array
    {
        $profile = $this->profile();
        $catalog = collect(config('tools'))
            ->reject(fn ($t) => ($t['pj_only'] ?? false) && $profile->type !== 'pj')
            ->map(fn ($t, $key) => ['key' => $key, 'enabled' => (bool) $tools->{$key}] + $t)
            ->values();

        return [
            'pending' => $tools->completed_at === null,
            'purpose' => $request->user()->purpose,
            'profile' => $profile->only('id', 'type', 'name'),
            'tools' => collect(array_keys(config('tools')))->mapWithKeys(fn ($k) => [$k => (bool) $tools->{$k}]),
            'catalog' => $catalog,
            'has_profiles' => Profile::where('user_id', $request->user()->id)->pluck('type')->unique()->values(),
        ];
    }
}

<?php

namespace App\Http\Controllers\Ir;

use App\Http\Controllers\Controller;
use App\Rules\CpfCnpj;
use App\Services\IrAssetService;
use Illuminate\Http\Request;

class IrAssetController extends Controller
{
    public function __construct(private readonly IrAssetService $service) {}

    public function index()
    {
        return response()->json($this->service->list());
    }

    public function types()
    {
        return response()->json(['assets' => config('ir.asset_types'), 'deductibles' => config('ir.deductible_types')]);
    }

    public function show(int $id)
    {
        return response()->json($this->service->find($id));
    }

    public function store(Request $request)
    {
        return response()->json($this->service->create($this->validated($request)), 201);
    }

    public function update(Request $request, int $id)
    {
        return response()->json($this->service->update($id, $this->validated($request, partial: true)));
    }

    public function destroy(int $id)
    {
        $this->service->delete($id);

        return response()->json(null, 204);
    }

    private function validated(Request $request, bool $partial = false): array
    {
        $req = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'group' => [$req, 'string', 'regex:/^\d{1,2}$/'],
            'code' => [$req, 'string', 'regex:/^\d{2,4}$/'],
            'description' => [$req, 'string', 'max:255'],
            'acquisition_date' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'acquisition_amount_cents' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:2000000000'],
            'situation_dec_31' => ['sometimes', 'nullable', 'array'],
            'situation_dec_31.*' => ['integer', 'min:0', 'max:2000000000'],
            'owner_cpf_cnpj' => ['sometimes', 'nullable', 'string', new CpfCnpj()],
            'attachment_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ], [
            'group.regex' => 'O grupo deve ter 1 ou 2 dígitos.',
            'code.regex' => 'O código deve ter de 2 a 4 dígitos.',
            'acquisition_amount_cents.min' => 'Informe um valor maior que zero.',
            'acquisition_date.before_or_equal' => 'A data de aquisição não pode estar no futuro.',
        ]);
    }
}

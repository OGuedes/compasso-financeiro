<?php

namespace App\Http\Controllers\Ir;

use App\Http\Controllers\Controller;
use App\Rules\CpfCnpj;
use App\Services\IrDeductibleService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class IrDeductibleController extends Controller
{
    public function __construct(private readonly IrDeductibleService $service) {}

    public function index(Request $request)
    {
        $year = $request->validate(['year' => ['sometimes', 'integer', 'min:2000', 'max:2100']])['year'] ?? null;

        return response()->json($this->service->list($year ? (int) $year : null));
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
            'type' => [$req, Rule::in(array_keys(config('ir.deductible_types')))],
            'description' => ['sometimes', 'nullable', 'string', 'max:255'],
            'recipient_cpf_cnpj' => ['sometimes', 'nullable', 'string', new CpfCnpj()],
            'amount_cents' => [$req, 'integer', 'min:1', 'max:2000000000'],
            'year' => [$req, 'integer', 'min:2000', 'max:' . (now()->year + 1)],
            'attachment_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ], [
            'amount_cents.min' => 'Informe um valor maior que zero.',
            'type.in' => 'Escolha um tipo de dedutível válido.',
        ]);
    }
}

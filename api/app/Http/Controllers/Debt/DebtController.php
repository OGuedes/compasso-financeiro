<?php

namespace App\Http\Controllers\Debt;

use App\Http\Controllers\Controller;
use App\Http\Requests\DebtRequest;
use App\Services\DebtService;
use Illuminate\Http\Request;

class DebtController extends Controller
{
    public function __construct(private readonly DebtService $service) {}

    public function index(Request $request): array
    {
        return $this->service->list($request->query('status', 'all'));
    }

    public function store(DebtRequest $request)
    {
        return response()->json($this->service->create($request->validated()), 201);
    }

    public function update(DebtRequest $request, int $id)
    {
        return response()->json($this->service->update($id, $request->validated()));
    }

    public function payInstallment(int $id)
    {
        return response()->json($this->service->payInstallment($id));
    }

    public function destroy(int $id)
    {
        $this->service->delete($id);
        return response()->json(null, 204);
    }
}

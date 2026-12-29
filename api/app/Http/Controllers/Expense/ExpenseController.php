<?php

namespace App\Http\Controllers\Expense;

use App\Http\Controllers\Controller;
use App\Http\Requests\ExpenseRequest;
use App\Services\ExpenseService;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function __construct(private readonly ExpenseService $service) {}

    public function store(ExpenseRequest $request)
    {
        return response()->json($this->service->create($request->validated()), 201);
    }

    public function index(Request $request): array
    {
        return $this->service->list(
            $request->query('mes'),
            $request->query('sort', 'valor'),
            $request->query('order', 'asc')
        );
    }

    public function update(ExpenseRequest $request, int $id)
    {
        return response()->json($this->service->update($id, $request->validated()));
    }

    public function pay(int $id)
    {
        return response()->json($this->service->togglePaid($id));
    }

    public function destroy(int $id)
    {
        $this->service->delete($id);
        return response()->json(null, 204);
    }

    public function copy(Request $request)
    {
        return response()->json($this->service->copy($request->all()), 201);
    }

    public function alerts(): array
    {
        return $this->service->alerts();
    }
}

<?php

namespace App\Http\Controllers\Purchase;

use App\Http\Controllers\Controller;
use App\Http\Requests\PurchaseRequest;
use App\Services\PurchaseService;
use Illuminate\Http\Request;

class PurchaseController extends Controller
{
    public function __construct(private readonly PurchaseService $service) {}

    public function store(PurchaseRequest $request)
    {
        return response()->json($this->service->create($request->validated()), 201);
    }

    public function index(Request $request): array
    {
        return $this->service->list($request->query('mes'));
    }

    public function update(PurchaseRequest $request, int $id)
    {
        return response()->json($this->service->update($id, $request->validated()));
    }

    public function destroy(int $id)
    {
        $this->service->delete($id);
        return response()->json(null, 204);
    }
}

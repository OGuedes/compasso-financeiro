<?php

namespace App\Http\Controllers\Income;

use App\Http\Controllers\Controller;
use App\Http\Requests\IncomeRequest;
use App\Services\IncomeService;
use Illuminate\Http\Request;

class IncomeController extends Controller
{
    public function __construct(private readonly IncomeService $service) {}

    public function store(IncomeRequest $request)
    {
        return response()->json($this->service->save($request->validated()), 201);
    }

    public function index(Request $request): array
    {
        return $this->service->list($request->query('mes'));
    }
}

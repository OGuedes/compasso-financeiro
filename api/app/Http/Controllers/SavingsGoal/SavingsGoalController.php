<?php

namespace App\Http\Controllers\SavingsGoal;

use App\Http\Controllers\Controller;
use App\Http\Requests\SavingsGoalRequest;
use App\Services\SavingsGoalService;
use Illuminate\Http\Request;

class SavingsGoalController extends Controller
{
    public function __construct(private readonly SavingsGoalService $service) {}

    public function show(Request $request): array
    {
        return $this->service->get($request->query('mes'));
    }

    public function update(SavingsGoalRequest $request)
    {
        return response()->json($this->service->save($request->validated()));
    }
}

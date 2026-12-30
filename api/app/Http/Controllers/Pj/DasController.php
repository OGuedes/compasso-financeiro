<?php

namespace App\Http\Controllers\Pj;

use App\Http\Controllers\Controller;
use App\Services\DasService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Rotas /pj/*: só para perfil PJ ativo (middleware profile.pj). */
class DasController extends Controller
{
    public function __construct(private readonly DasService $service) {}

    public function index(Request $request)
    {
        $year = (int) ($request->validate(['year' => ['sometimes', 'integer', 'min:2000', 'max:2100']])['year'] ?? now()->year);

        return response()->json($this->service->overview($year));
    }

    public function activity(Request $request)
    {
        $data = $request->validate(['mei_activity' => ['required', Rule::in(array_keys(config('fiscal.mei_activities')))]]);

        return response()->json($this->service->setActivity($data['mei_activity']));
    }

    public function storeRevenue(Request $request)
    {
        $data = $request->validate([
            'month_reference' => ['required', 'date_format:Y-m'],
            'revenue_cents' => ['required', 'integer', 'min:0', 'max:2000000000'],
        ], [
            'revenue_cents.min' => 'O faturamento não pode ser negativo.',
            'month_reference.date_format' => 'Use o mês no formato AAAA-MM.',
        ]);

        return response()->json($this->service->saveRevenue($data['month_reference'], $data['revenue_cents']), 201);
    }

    public function pay(Request $request, int $id)
    {
        $data = $request->validate(['attachment_id' => ['sometimes', 'nullable', 'integer', 'min:1']]);

        return response()->json($this->service->pay($id, $data['attachment_id'] ?? null));
    }

    public function unpay(int $id)
    {
        return response()->json($this->service->unpay($id));
    }
}

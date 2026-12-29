<?php

namespace App\Http\Controllers\Summary;

use App\Http\Controllers\Controller;
use App\Services\SummaryService;
use Illuminate\Http\Request;

class SummaryController extends Controller
{
    public function __construct(private readonly SummaryService $service) {}

    public function show(Request $request): array
    {
        return $this->service->get($request->query('mes'));
    }
}

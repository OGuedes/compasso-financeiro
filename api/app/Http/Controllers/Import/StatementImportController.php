<?php

namespace App\Http\Controllers\Import;

use App\Core\HttpException;
use App\Http\Controllers\Controller;
use App\Services\Import\StatementImportService;
use App\Services\Import\StatementParser;
use Illuminate\Http\Request;

class StatementImportController extends Controller
{
    public function __construct(private StatementImportService $service) {}

    public function preview(Request $request)
    {
        $this->requireProfile();
        $request->validate(['file' => ['required', 'file', 'max:2048', 'extensions:ofx,csv,txt,qfx']], [
            'file.required' => 'Escolha o arquivo do extrato.',
            'file.max' => 'O arquivo pode ter até 2 MB.',
            'file.extensions' => 'Use o extrato em OFX ou CSV.',
        ]);

        return response()->json($this->service->preview($request->file('file')));
    }

    public function store(Request $request)
    {
        $this->requireProfile();
        $data = $request->validate([
            'rows' => ['required', 'array', 'min:1', 'max:' . StatementParser::MAX_ROWS],
            'rows.*.external_id' => ['required', 'string', 'max:120'],
            'rows.*.date' => ['required', 'date_format:Y-m-d'],
            'rows.*.description' => ['required', 'string', 'max:150'],
            'rows.*.amount_cents' => ['required', 'integer'],
            'rows.*.kind' => ['required', 'in:purchase,income,skip'],
            'rows.*.categoria_id' => ['nullable', 'integer'],
        ]);

        return response()->json($this->service->commit($data['rows']), 201);
    }

    private function requireProfile(): void
    {
        if (! app()->bound('current_profile_id') || ! app('current_profile_id')) {
            throw new HttpException(422, 'Escolha um perfil primeiro.');
        }
    }
}

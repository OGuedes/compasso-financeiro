<?php

namespace App\Http\Controllers\Attachment;

use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Models\AccessLog;
use App\Services\AttachmentService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AttachmentController extends Controller
{
    public function __construct(private readonly AttachmentService $service) {}

    public function store(Request $request)
    {
        $data = $request->validate([
            // Tamanho e tipo são checados no service para responder 413/415.
            'file' => ['required', 'file'],
            'attachable_type' => ['nullable', Rule::in(Attachment::ATTACHABLE_TYPES)],
            'attachable_id' => ['nullable', 'required_with:attachable_type', 'integer', 'min:1'],
        ]);

        $attachment = $this->service->store(
            $request->file('file'),
            $data['attachable_type'] ?? null,
            isset($data['attachable_id']) ? (int) $data['attachable_id'] : null,
        );

        return response()->json(['attachment' => $attachment], 201);
    }

    public function download(Request $request, int $id)
    {
        return response()->json($this->service->signedLink($id, $request->user()->id));
    }

    public function file(Request $request, int $attachment)
    {
        [$model, $contents] = $this->service->decryptedContents($attachment);

        AccessLog::create([
            // quem gerou o link (parâmetro coberto pela assinatura)
            'user_id' => (int) $request->query('user'),
            'profile_id' => $model->profile_id,
            'action' => 'download attachment (link assinado)',
            'resource_type' => 'attachment',
            'resource_id' => $model->id,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response($contents, 200, [
            'Content-Type' => $model->mime_type,
            'Content-Disposition' => 'attachment; filename="' . addcslashes($model->file_name, '"\\') . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}

<?php

namespace App\Services;

use App\Core\HttpException;
use App\Models\Attachment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class AttachmentService
{
    public const LINK_TTL_MINUTES = 15;

    public function store(UploadedFile $file, ?string $attachableType, ?int $attachableId): Attachment
    {
        $profileId = app()->bound('current_profile_id') ? app('current_profile_id') : null;
        if ($profileId === null) {
            throw new HttpException(403, 'Selecione um perfil antes de enviar comprovantes.');
        }

        if ($file->getSize() > Attachment::MAX_BYTES) {
            throw new HttpException(413, 'O comprovante deve ter no máximo 10 MB.');
        }

        // Tipo real do conteúdo, não a extensão nem o que o navegador declarou.
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath());
        if (! array_key_exists($mime, Attachment::ALLOWED_MIME_TYPES)) {
            throw new HttpException(415, 'Envie um PDF, PNG ou JPG.');
        }

        $path = "attachments/{$profileId}/" . Str::uuid() . '.enc';
        Storage::disk('local')->put($path, Crypt::encrypt($file->get(), false));

        return Attachment::create([
            'profile_id' => $profileId,
            'attachable_type' => $attachableType,
            'attachable_id' => $attachableId,
            'file_name' => Str::limit($file->getClientOriginalName(), 250, ''),
            'file_path' => $path,
            'mime_type' => $mime,
            'file_size' => $file->getSize(),
            'disk' => 'local',
        ]);
    }

    /** O global scope garante que só o perfil ativo encontra o anexo (senão 404). */
    public function signedLink(int $id, int $userId): array
    {
        $attachment = Attachment::findOrFail($id);
        $expiresAt = now()->addMinutes(self::LINK_TTL_MINUTES);

        return [
            'url' => URL::temporarySignedRoute('attachments.file', $expiresAt, ['attachment' => $attachment->id, 'user' => $userId]),
            'expires_at' => $expiresAt->toIso8601String(),
        ];
    }

    /** Chamado só pela rota assinada: a assinatura é a autorização. */
    public function decryptedContents(int $id): array
    {
        $attachment = Attachment::withoutGlobalScope(\App\Scopes\ProfileScope::class)->findOrFail($id);
        $contents = Crypt::decrypt(Storage::disk($attachment->disk)->get($attachment->file_path), false);

        return [$attachment, $contents];
    }

    /**
     * Vincula um comprovante já enviado ao item recém-salvo. Só aceita anexo do perfil ativo
     * (global scope) que ainda esteja solto ou já pertença a este mesmo item.
     */
    public function linkTo(\Illuminate\Database\Eloquent\Model $item, ?int $attachmentId): void
    {
        if ($attachmentId === null) {
            return;
        }
        $type = $item->getMorphClass();
        $attachment = Attachment::find($attachmentId);
        $free = $attachment && $attachment->attachable_id === null;
        $mine = $attachment && $attachment->attachable_type === $type && $attachment->attachable_id === $item->getKey();
        if (! $free && ! $mine) {
            throw new HttpException(422, 'Comprovante não encontrado.', ['attachment_id' => ['Comprovante não encontrado.']]);
        }
        $attachment->forceFill(['attachable_type' => $type, 'attachable_id' => $item->getKey()])->save();
    }

    /** Remove os comprovantes do item: o arquivo cifrado e o registro. */
    public function deleteFor(\Illuminate\Database\Eloquent\Model $item): void
    {
        Attachment::where('attachable_type', $item->getMorphClass())
            ->where('attachable_id', $item->getKey())
            ->get()
            ->each(function (Attachment $a) {
                Storage::disk($a->disk)->delete($a->file_path);
                $a->delete();
            });
    }
}

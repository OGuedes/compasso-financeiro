<?php

namespace App\Services;

use App\Models\IrAsset;
use App\Rules\CpfCnpj;
use Illuminate\Support\Facades\DB;

final class IrAssetService
{
    public function __construct(private readonly AttachmentService $attachments) {}

    public function list(): array
    {
        return IrAsset::with('attachments')->orderByDesc('acquisition_date')->orderByDesc('id')->get()
            ->map(fn (IrAsset $a) => $this->present($a))->all();
    }

    public function find(int $id): array
    {
        return $this->present(IrAsset::with('attachments')->findOrFail($id));
    }

    public function create(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $asset = IrAsset::create($this->normalize($data));
            $this->attachments->linkTo($asset, $data['attachment_id'] ?? null);

            return $this->present($asset->load('attachments'));
        });
    }

    public function update(int $id, array $data): array
    {
        return DB::transaction(function () use ($id, $data) {
            $asset = IrAsset::findOrFail($id);
            $asset->update($this->normalize($data));
            $this->attachments->linkTo($asset, $data['attachment_id'] ?? null);

            return $this->present($asset->load('attachments'));
        });
    }

    public function delete(int $id): void
    {
        DB::transaction(function () use ($id) {
            $asset = IrAsset::findOrFail($id);
            $this->attachments->deleteFor($asset);
            $asset->delete();
        });
    }

    private function normalize(array $data): array
    {
        if (array_key_exists('owner_cpf_cnpj', $data) && $data['owner_cpf_cnpj'] !== null) {
            $data['owner_cpf_cnpj'] = CpfCnpj::digits($data['owner_cpf_cnpj']);
        }
        unset($data['attachment_id']);

        return $data;
    }

    private function present(IrAsset $a): array
    {
        return [
            'id' => $a->id,
            'group' => $a->group,
            'code' => $a->code,
            'description' => $a->description,
            'acquisition_date' => $a->acquisition_date?->format('Y-m-d'),
            'acquisition_amount_cents' => $a->acquisition_amount_cents,
            'situation_dec_31' => (object) ($a->situation_dec_31 ?? []),
            'owner_cpf_cnpj' => $a->owner_cpf_cnpj,
            'attachments' => $a->attachments->values(),
        ];
    }
}

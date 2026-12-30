<?php

namespace App\Services;

use App\Models\IrDeductible;
use App\Rules\CpfCnpj;
use Illuminate\Support\Facades\DB;

final class IrDeductibleService
{
    public function __construct(private readonly AttachmentService $attachments) {}

    public function list(?int $year): array
    {
        return IrDeductible::with('attachments')
            ->when($year, fn ($q) => $q->where('year', $year))
            ->orderByDesc('year')->orderByDesc('id')->get()
            ->map(fn (IrDeductible $d) => $this->present($d))->all();
    }

    public function find(int $id): array
    {
        return $this->present(IrDeductible::with('attachments')->findOrFail($id));
    }

    public function create(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $item = IrDeductible::create($this->normalize($data));
            $this->attachments->linkTo($item, $data['attachment_id'] ?? null);

            return $this->present($item->load('attachments'));
        });
    }

    public function update(int $id, array $data): array
    {
        return DB::transaction(function () use ($id, $data) {
            $item = IrDeductible::findOrFail($id);
            $item->update($this->normalize($data));
            $this->attachments->linkTo($item, $data['attachment_id'] ?? null);

            return $this->present($item->load('attachments'));
        });
    }

    public function delete(int $id): void
    {
        DB::transaction(function () use ($id) {
            $item = IrDeductible::findOrFail($id);
            $this->attachments->deleteFor($item);
            $item->delete();
        });
    }

    private function normalize(array $data): array
    {
        if (array_key_exists('recipient_cpf_cnpj', $data) && $data['recipient_cpf_cnpj'] !== null) {
            $data['recipient_cpf_cnpj'] = CpfCnpj::digits($data['recipient_cpf_cnpj']);
        }
        unset($data['attachment_id']);

        return $data;
    }

    private function present(IrDeductible $d): array
    {
        return [
            'id' => $d->id,
            'type' => $d->type,
            'description' => $d->description,
            'recipient_cpf_cnpj' => $d->recipient_cpf_cnpj,
            'amount_cents' => $d->amount_cents,
            'year' => $d->year,
            'attachments' => $d->attachments->values(),
        ];
    }
}

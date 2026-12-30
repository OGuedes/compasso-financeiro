<?php

namespace App\Models;

use App\Models\Concerns\BelongsToProfile;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable(['profile_id', 'type', 'description', 'recipient_cpf_cnpj', 'amount_cents', 'year'])]
class IrDeductible extends Model
{
    use BelongsToProfile;

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    protected function casts(): array
    {
        return [
            'description' => 'encrypted',
            'recipient_cpf_cnpj' => 'encrypted',
            'amount_cents' => 'integer',
            'year' => 'integer',
        ];
    }
}

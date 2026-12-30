<?php

namespace App\Models;

use App\Casts\EncryptedInteger;
use App\Models\Concerns\BelongsToProfile;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable(['profile_id', 'group', 'code', 'description', 'acquisition_date', 'acquisition_amount_cents', 'situation_dec_31', 'owner_cpf_cnpj'])]
class IrAsset extends Model
{
    use BelongsToProfile;

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    protected function casts(): array
    {
        return [
            'acquisition_date' => 'date:Y-m-d',
            'acquisition_amount_cents' => EncryptedInteger::class,
            'situation_dec_31' => 'encrypted:array',
            'owner_cpf_cnpj' => 'encrypted',
        ];
    }
}

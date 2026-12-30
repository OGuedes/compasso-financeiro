<?php

namespace App\Models;

use App\Models\Concerns\BelongsToProfile;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable(['profile_id', 'month_reference', 'estimated_das_cents', 'status', 'paid_at'])]
class DasReturn extends Model
{
    use BelongsToProfile;

    public const PENDING = 'pending';
    public const PAID = 'paid';

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    protected function casts(): array
    {
        return ['estimated_das_cents' => 'integer', 'paid_at' => 'datetime'];
    }
}

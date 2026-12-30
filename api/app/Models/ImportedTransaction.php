<?php

namespace App\Models;

use App\Models\Concerns\BelongsToProfile;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['profile_id', 'external_id', 'target_type', 'target_id'])]
class ImportedTransaction extends Model
{
    use BelongsToProfile;
}

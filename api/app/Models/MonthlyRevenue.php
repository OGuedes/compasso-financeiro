<?php

namespace App\Models;

use App\Models\Concerns\BelongsToProfile;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['profile_id', 'month_reference', 'revenue_cents'])]
class MonthlyRevenue extends Model
{
    use BelongsToProfile;

    protected $table = 'monthly_revenue';

    protected function casts(): array
    {
        return ['revenue_cents' => 'integer'];
    }
}

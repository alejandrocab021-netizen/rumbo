<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;

/**
 * Presupuesto mensual de egresos por categoría.
 *
 * @property int $year
 * @property int $month
 * @property string $category
 * @property string $amount
 */
class Budget extends Model
{
    use BelongsToOrganization;

    protected $guarded = ['id', 'organization_id'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'year' => 'integer', 'month' => 'integer'];
    }

    public static function totalFor(int $year, int $month): float
    {
        return (float) self::where('year', $year)->where('month', $month)->sum('amount');
    }
}

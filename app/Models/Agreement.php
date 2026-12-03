<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Convenio de colaboración con otra institución.
 * El estatus se calcula con la fecha de vencimiento.
 *
 * @property int $id
 * @property string $institution
 * @property string $purpose
 * @property Carbon $starts_on
 * @property Carbon $expires_on
 * @property string|null $document_path
 * @property string|null $document_name
 */
class Agreement extends Model
{
    use BelongsToOrganization;

    /** Días antes del vencimiento en que un convenio se marca "Por vencer". */
    public const WARNING_DAYS = 30;

    public const STATUSES = [
        'vigente' => 'Vigente',
        'por_vencer' => 'Por vencer',
        'vencido' => 'Vencido',
    ];

    protected $guarded = ['id', 'organization_id'];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'expires_on' => 'date',
        ];
    }

    public function status(): string
    {
        $today = today();

        if ($this->expires_on->lessThan($today)) {
            return 'vencido';
        }

        return $today->diffInDays($this->expires_on) <= self::WARNING_DAYS ? 'por_vencer' : 'vigente';
    }

    /**
     * Convenios que vencen en los próximos 30 días (sin los ya vencidos).
     *
     * @param  Builder<self>  $query
     */
    public function scopeExpiringSoon(Builder $query): void
    {
        $query->whereDate('expires_on', '>=', today())
            ->whereDate('expires_on', '<=', today()->addDays(self::WARNING_DAYS))
            ->orderBy('expires_on');
    }

    /** @return array<string, mixed> */
    public function toListArray(): array
    {
        $status = $this->status();

        return [
            'id' => $this->id,
            'institution' => $this->institution,
            'purpose' => $this->purpose,
            'starts_on' => $this->starts_on->toDateString(),
            'expires_on' => $this->expires_on->toDateString(),
            'status' => $status,
            'status_label' => self::STATUSES[$status],
            'has_document' => $this->document_path !== null,
            'document_name' => $this->document_name,
        ];
    }
}

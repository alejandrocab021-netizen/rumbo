<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Curso o evento del centro (talleres, pláticas, jornadas de voluntariado).
 *
 * @property int $id
 * @property string $title
 * @property Carbon $date
 * @property string|null $time
 * @property string|null $location
 * @property string|null $description
 * @property int $enrolled
 * @property bool $open_call
 */
class StaffEvent extends Model
{
    use BelongsToOrganization;

    protected $guarded = ['id', 'organization_id'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'enrolled' => 'integer',
            'open_call' => 'boolean',
        ];
    }

    /** @param Builder<self> $query */
    public function scopeUpcoming(Builder $query): void
    {
        $query->whereDate('date', '>=', today())->orderBy('date')->orderBy('time');
    }

    /** @return array<string, mixed> */
    public function toListArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'date' => $this->date->toDateString(),
            'time' => $this->time,
            'location' => $this->location,
            'description' => $this->description,
            'enrolled' => $this->enrolled,
            'open_call' => $this->open_call,
        ];
    }
}

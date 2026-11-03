<?php

namespace App\Models;

use App\Enums\IncidentLogAction;
use App\Enums\IncidentPriority;
use App\Enums\IncidentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['incident_id', 'action', 'old_value', 'new_value', 'user_name', 'metadata'])]
class IncidentLog extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'action' => IncidentLogAction::class,
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    public function displayValue(?string $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        return IncidentStatus::tryFrom($value)?->label()
            ?? IncidentPriority::tryFrom($value)?->label()
            ?? $value;
    }
}

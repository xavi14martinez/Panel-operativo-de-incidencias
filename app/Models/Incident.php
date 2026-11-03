<?php

namespace App\Models;

use App\Enums\IncidentPriority;
use App\Enums\IncidentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['title', 'description', 'status', 'priority', 'requester_name', 'assigned_to'])]
class Incident extends Model
{
    public const OVERDUE_AFTER_DAYS = 7;

    protected function casts(): array
    {
        return [
            'status' => IncidentStatus::class,
            'priority' => IncidentPriority::class,
        ];
    }

    public function logs(): HasMany
    {
        return $this->hasMany(IncidentLog::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(IncidentComment::class);
    }

    public function isOverdue(): bool
    {
        return $this->status !== IncidentStatus::Resuelta
            && $this->created_at !== null
            && $this->created_at->lt(now()->subDays(self::OVERDUE_AFTER_DAYS));
    }
}

<?php

namespace App\Services;

use App\Enums\IncidentLogAction;
use App\Enums\IncidentStatus;
use App\Models\Incident;
use App\Models\IncidentLog;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class IncidentDiagnosisService
{
    /**
     * Resuelta sin un log que deje constancia del cierre.
     *
     * @return Collection<int, Incident>
     */
    public function resolvedWithoutResolutionLog(): Collection
    {
        return Incident::query()
            ->where('status', IncidentStatus::Resuelta->value)
            ->whereDoesntHave('logs', function ($query): void {
                $query->whereIn('action', [
                    IncidentLogAction::StatusChanged->value,
                    IncidentLogAction::Reopened->value,
                ])->where('new_value', IncidentStatus::Resuelta->value);
            })
            ->orderBy('id')
            ->get();
    }

    /**
     * El estado actual no coincide con el new_value del último log que fija estado.
     *
     * @return Collection<int, IncidentLog>
     */
    public function statusMismatches(): Collection
    {
        $actions = array_map(
            fn (IncidentLogAction $action) => $action->value,
            IncidentLogAction::statusBearing(),
        );

        $placeholders = implode(', ', array_fill(0, count($actions), '?'));

        return IncidentLog::query()
            ->with('incident')
            ->whereIn('action', $actions)
            ->whereRaw(
                "id = (
                    select l2.id
                    from incident_logs as l2
                    where l2.incident_id = incident_logs.incident_id
                      and l2.action in ({$placeholders})
                    order by l2.created_at desc, l2.id desc
                    limit 1
                )",
                $actions,
            )
            ->get()
            ->filter(function (IncidentLog $log): bool {
                return $log->incident !== null
                    && $log->new_value !== $log->incident->status->value;
            })
            ->values();
    }

    /**
     * Mismo incidente, acción, valores y fecha repetidos.
     *
     * @return Collection<int, IncidentLog>
     */
    public function duplicateLogs(): Collection
    {
        return IncidentLog::query()
            ->select([
                'incident_id',
                'action',
                'old_value',
                'new_value',
                'created_at',
            ])
            ->selectRaw('count(*) as copies')
            ->groupBy('incident_id', 'action', 'old_value', 'new_value', 'created_at')
            ->havingRaw('count(*) > 1')
            ->orderBy('incident_id')
            ->get();
    }

    /**
     * Única corrección automática: inserta el log de resolución que falta.
     * No cambia el estado. Si el último log ya dice "resuelta", old_value queda
     * vacío porque no hay un estado anterior fiable.
     */
    public function backfillResolutionLogs(Collection $incidents): int
    {
        return DB::transaction(function () use ($incidents): int {
            $created = 0;

            foreach ($incidents as $incident) {
                $previous = $incident->logs()
                    ->whereIn('action', IncidentLogAction::statusBearing())
                    ->reorder()
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->first();

                $oldValue = $previous?->new_value;
                if ($oldValue === IncidentStatus::Resuelta->value) {
                    $oldValue = null;
                }

                $incident->logs()->create([
                    'action' => IncidentLogAction::StatusChanged,
                    'old_value' => $oldValue,
                    'new_value' => IncidentStatus::Resuelta->value,
                    'user_name' => 'sistema',
                    'metadata' => [
                        'source' => 'backfill',
                        'reason' => 'missing resolution log',
                    ],
                ]);

                $created++;
            }

            return $created;
        });
    }
}

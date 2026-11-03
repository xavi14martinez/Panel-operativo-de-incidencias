<?php

namespace App\Console\Commands;

use App\Enums\IncidentLogAction;
use App\Services\IncidentDiagnosisService;
use Illuminate\Console\Command;

class DiagnoseIncidents extends Command
{
    protected $signature = 'incidents:diagnose {--fix : Crea el log de resolución que falta. No toca el resto.}';

    protected $description = 'Detecta inconsistencias de incidencias. Sin --fix no modifica datos.';

    public function handle(IncidentDiagnosisService $diagnosis): int
    {
        $fix = (bool) $this->option('fix');

        if ($fix) {
            $this->info('Modo corrección: solo se crea el log de resolución ausente.');
        } else {
            $this->info('Simulación (dry-run): no se escribe nada en la base de datos.');
        }

        $missing = $diagnosis->resolvedWithoutResolutionLog();
        $this->newLine();
        $this->line('1. Resueltas sin log de resolución: '.$missing->count());
        if ($missing->isNotEmpty()) {
            $this->table(
                ['ID', 'Título', 'Estado'],
                $missing->map(fn ($incident) => [$incident->id, $incident->title, $incident->status->value])->all(),
            );
            $this->comment('Consulta: status = resuelta y no existe un log status_changed o reopened con new_value = resuelta.');
        }

        if ($fix && $missing->isNotEmpty()) {
            $created = $diagnosis->backfillResolutionLogs($missing);
            $this->info("Logs de resolución creados: {$created}. user_name=sistema, metadata.source=backfill.");
            $missing = $diagnosis->resolvedWithoutResolutionLog();
            $this->line('Resueltas sin log después de la corrección: '.$missing->count());
        } elseif ($missing->isNotEmpty()) {
            $this->comment('Con --fix se insertaría un log status_changed hacia resuelta, sin cambiar el estado.');
        }

        $mismatches = $diagnosis->statusMismatches();
        $this->newLine();
        $this->line('2. Estado distinto del último log: '.$mismatches->count());
        if ($mismatches->isNotEmpty()) {
            $this->table(
                ['Incidencia', 'Título', 'Estado actual', 'Último log', 'Log ID'],
                $mismatches->map(fn ($log) => [
                    $log->incident_id,
                    $log->incident->title,
                    $log->incident->status->value,
                    $log->new_value,
                    $log->id,
                ])->all(),
            );
            $this->comment('Consulta: último log created, status_changed o reopened (por created_at e id) cuyo new_value no coincide con incidents.status.');
        }
        $this->warn('No se corrige este caso: no se sabe si manda el estado o el log.');

        $duplicates = $diagnosis->duplicateLogs();
        $this->newLine();
        $this->line('3. Logs duplicados: '.$duplicates->count());
        if ($duplicates->isNotEmpty()) {
            $this->table(
                ['Incidencia', 'Acción', 'Anterior', 'Nuevo', 'Fecha', 'Copias'],
                $duplicates->map(fn ($row) => [
                    $row->incident_id,
                    $row->action instanceof IncidentLogAction ? $row->action->value : $row->action,
                    $row->old_value ?? '—',
                    $row->new_value ?? '—',
                    $row->created_at,
                    $row->copies,
                ])->all(),
            );
            $this->comment('Consulta: group by incident_id, action, old_value, new_value, created_at having count(*) > 1.');
        }
        $this->warn('No se borran duplicados: eliminarlos sería destructivo.');

        return self::SUCCESS;
    }
}

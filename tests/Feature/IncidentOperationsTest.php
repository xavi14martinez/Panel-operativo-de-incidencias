<?php

namespace Tests\Feature;

use App\Enums\IncidentLogAction;
use App\Enums\IncidentPriority;
use App\Enums\IncidentStatus;
use App\Models\Incident;
use App\Models\IncidentLog;
use App\Services\IncidentDiagnosisService;
use App\Services\IncidentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class IncidentOperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_changes_are_transactional_and_logged(): void
    {
        $service = app(IncidentService::class);

        $incident = $service->create(
            'Puerta bloqueada',
            'No cierra el pestillo.',
            IncidentPriority::Alta,
            'Ana Ruiz',
            'Luis Gómez',
            'Ana Ruiz',
        );

        $this->assertSame(IncidentStatus::Abierta, $incident->status);
        $this->assertDatabaseHas('incident_logs', [
            'incident_id' => $incident->id,
            'action' => IncidentLogAction::Created->value,
            'new_value' => IncidentStatus::Abierta->value,
            'user_name' => 'Ana Ruiz',
        ]);

        try {
            $service->changeStatus($incident, IncidentStatus::Resuelta, 'Luis Gómez');
            $this->fail('La transición directa a resuelta debería rechazarse.');
        } catch (ValidationException $exception) {
            $this->assertSame(IncidentStatus::Abierta, $incident->fresh()->status);
        }

        $service->changeStatus($incident, IncidentStatus::EnRevision, 'Luis Gómez');
        $service->changeStatus($incident, IncidentStatus::Resuelta, 'Luis Gómez');

        $this->assertSame(IncidentStatus::Resuelta, $incident->fresh()->status);
        $this->assertSame(3, IncidentLog::query()->where('incident_id', $incident->id)->count());
    }

    public function test_reopen_requires_a_reason_and_writes_an_explicit_log(): void
    {
        $service = app(IncidentService::class);
        $incident = $service->create('Cierre', 'Hecho.', IncidentPriority::Baja, 'Ana', null, 'Ana');
        $service->changeStatus($incident, IncidentStatus::EnRevision, 'Ana');
        $service->changeStatus($incident, IncidentStatus::Resuelta, 'Ana');

        try {
            $service->reopen($incident, 'Ana', '   ');
            $this->fail('Reabrir sin motivo debería fallar.');
        } catch (ValidationException) {
            $this->assertSame(IncidentStatus::Resuelta, $incident->fresh()->status);
        }

        $service->reopen($incident, 'Ana', 'Ha vuelto el fallo.');

        $this->assertSame(IncidentStatus::Abierta, $incident->fresh()->status);
        $this->assertDatabaseHas('incident_logs', [
            'incident_id' => $incident->id,
            'action' => IncidentLogAction::Reopened->value,
            'old_value' => IncidentStatus::Resuelta->value,
            'new_value' => IncidentStatus::Abierta->value,
        ]);
    }

    public function test_diagnosis_dry_run_does_not_write_and_fix_only_backfills(): void
    {
        $missing = Incident::query()->create([
            'title' => 'Sin log',
            'description' => 'Resuelta importada.',
            'status' => IncidentStatus::Resuelta,
            'priority' => IncidentPriority::Media,
            'requester_name' => 'Laura',
            'assigned_to' => null,
        ]);
        $missing->logs()->create([
            'action' => IncidentLogAction::Created,
            'new_value' => IncidentStatus::Resuelta->value,
            'user_name' => 'Importación',
        ]);

        $mismatch = Incident::query()->create([
            'title' => 'Desajuste',
            'description' => 'El log no coincide.',
            'status' => IncidentStatus::Abierta,
            'priority' => IncidentPriority::Alta,
            'requester_name' => 'Nora',
            'assigned_to' => null,
        ]);
        $mismatch->logs()->create([
            'action' => IncidentLogAction::Created,
            'new_value' => IncidentStatus::Abierta->value,
            'user_name' => 'Nora',
        ]);
        $mismatch->logs()->create([
            'action' => IncidentLogAction::StatusChanged,
            'old_value' => IncidentStatus::Abierta->value,
            'new_value' => IncidentStatus::Resuelta->value,
            'user_name' => 'Sistema antiguo',
        ]);

        $duplicate = Incident::query()->create([
            'title' => 'Duplicado',
            'description' => 'Dos logs iguales.',
            'status' => IncidentStatus::EnRevision,
            'priority' => IncidentPriority::Baja,
            'requester_name' => 'Hugo',
            'assigned_to' => null,
        ]);
        $when = now()->subDay()->startOfSecond();
        $ids = [];
        foreach ([1, 2] as $ignored) {
            $ids[] = $duplicate->logs()->create([
                'action' => IncidentLogAction::StatusChanged,
                'old_value' => IncidentStatus::Abierta->value,
                'new_value' => IncidentStatus::EnRevision->value,
                'user_name' => 'Marta',
            ])->id;
        }
        IncidentLog::query()->whereIn('id', $ids)->update(['created_at' => $when]);

        $diagnosis = app(IncidentDiagnosisService::class);
        $this->assertCount(1, $diagnosis->resolvedWithoutResolutionLog());
        $this->assertCount(1, $diagnosis->statusMismatches());
        $this->assertCount(1, $diagnosis->duplicateLogs());

        $before = IncidentLog::query()->count();
        $this->artisan('incidents:diagnose')->assertSuccessful();
        $this->assertSame($before, IncidentLog::query()->count());

        $this->artisan('incidents:diagnose', ['--fix' => true])->assertSuccessful();

        $this->assertCount(0, $diagnosis->resolvedWithoutResolutionLog());
        $this->assertCount(1, $diagnosis->statusMismatches());
        $this->assertCount(1, $diagnosis->duplicateLogs());
        $this->assertDatabaseHas('incident_logs', [
            'incident_id' => $missing->id,
            'action' => IncidentLogAction::StatusChanged->value,
            'new_value' => IncidentStatus::Resuelta->value,
            'user_name' => 'sistema',
        ]);
        $this->assertSame($before + 1, IncidentLog::query()->count());
    }
}

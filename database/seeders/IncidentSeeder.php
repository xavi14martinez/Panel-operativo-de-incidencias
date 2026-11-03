<?php

namespace Database\Seeders;

use App\Enums\IncidentLogAction;
use App\Enums\IncidentPriority;
use App\Enums\IncidentStatus;
use App\Models\Incident;
use App\Models\IncidentLog;
use App\Services\IncidentService;
use Illuminate\Database\Seeder;

class IncidentSeeder extends Seeder
{
    public function run(): void
    {
        $incidents = app(IncidentService::class);

        $door = $incidents->create(
            'El lector de la puerta 2 no responde',
            'El torno deja pasar solo a mano. El lector no devuelve tarjeta.',
            IncidentPriority::Alta,
            'Ana Ruiz',
            'Luis Gómez',
            'Ana Ruiz',
        );
        $this->age($door, 1);

        $tpv = $incidents->create(
            'Fallo intermitente en el TPV de caja 4',
            'El datáfono se queda en "procesando" y hay que reiniciarlo.',
            IncidentPriority::Media,
            'Marta Serra',
            null,
            'Marta Serra',
        );
        $this->age($tpv, 10);

        $access = $incidents->create(
            'Usuario sin acceso al panel de turnos',
            'El operario de noche no ve el cuadrante desde el cambio de clave.',
            IncidentPriority::Alta,
            'Pedro León',
            'Luis Gómez',
            'Pedro León',
        );
        $incidents->changeStatus($access, IncidentStatus::EnRevision, 'Luis Gómez');
        $incidents->addComment($access, 'Luis Gómez', 'Pedida captura del error. Parece un perfil sin el permiso de turnos.');
        $this->age($access, 2);

        $printer = $incidents->create(
            'Impresora de etiquetas atascada',
            'La cola de etiquetas de expedición se ha parado.',
            IncidentPriority::Baja,
            'Clara Nieto',
            'Marta Serra',
            'Clara Nieto',
        );
        $incidents->changeStatus($printer, IncidentStatus::EnRevision, 'Marta Serra');
        $this->age($printer, 9);

        $network = $incidents->create(
            'Corte de red en almacén B',
            'Los pistoletes no llegan al servidor desde las 08:10.',
            IncidentPriority::Critica,
            'Andrés Gil',
            'Carlos Díaz',
            'Andrés Gil',
        );
        $incidents->changeStatus($network, IncidentStatus::EnRevision, 'Carlos Díaz');
        $incidents->changeStatus($network, IncidentStatus::Bloqueada, 'Carlos Díaz');
        $incidents->addComment($network, 'Carlos Díaz', 'Bloqueada a la espera del switch. El proveedor llega esta tarde.');
        $this->age($network, 1);

        $sensor = $incidents->create(
            'Sensor de temperatura fuera de rango',
            'La cámara 3 marca 11 ºC desde hace varios días.',
            IncidentPriority::Media,
            'Nuria Pascual',
            'Carlos Díaz',
            'Nuria Pascual',
        );
        $incidents->changeStatus($sensor, IncidentStatus::EnRevision, 'Carlos Díaz');
        $incidents->changeStatus($sensor, IncidentStatus::Bloqueada, 'Carlos Díaz');
        $this->age($sensor, 12);

        $shift = $incidents->create(
            'Error al cerrar el turno de noche',
            'El cierre pide un arqueo que ya se había enviado.',
            IncidentPriority::Alta,
            'Helena Cruz',
            'Luis Gómez',
            'Helena Cruz',
        );
        $incidents->changeStatus($shift, IncidentStatus::EnRevision, 'Luis Gómez');
        $incidents->changeStatus($shift, IncidentStatus::Resuelta, 'Luis Gómez');
        $this->age($shift, 4);

        $notes = $incidents->create(
            'No se generan los albaranes',
            'La expedición de la mañana se quedó sin PDF.',
            IncidentPriority::Alta,
            'Iván Romero',
            'Marta Serra',
            'Iván Romero',
        );
        $incidents->changeStatus($notes, IncidentStatus::EnRevision, 'Marta Serra');
        $incidents->changeStatus($notes, IncidentStatus::Resuelta, 'Marta Serra');
        $this->age($notes, 6);

        $hire = $incidents->create(
            'Petición de alta de operario temporal',
            'Hace falta ficha y acceso de tornos para el refuerzo del sábado.',
            IncidentPriority::Baja,
            'Sara Molina',
            null,
            'Sara Molina',
        );
        $this->age($hire, 0);

        $backup = $incidents->create(
            'Retraso en la copia de seguridad',
            'La copia de las 02:00 terminó dos horas tarde.',
            IncidentPriority::Media,
            'Omar Beltrán',
            'Carlos Díaz',
            'Omar Beltrán',
        );
        $incidents->changeStatus($backup, IncidentStatus::EnRevision, 'Carlos Díaz');
        $this->age($backup, 3);

        $this->resolvedWithoutLog();
        $this->statusDoesNotMatchLastLog();
        $this->duplicateStatusLog($incidents);
    }

    private function age(Incident $incident, int $days): void
    {
        if ($days === 0) {
            return;
        }

        $incident->forceFill([
            'created_at' => now()->subDays($days),
            'updated_at' => now()->subDays(max(0, $days - 1)),
        ])->save();
    }

    private function resolvedWithoutLog(): void
    {
        $incident = Incident::query()->create([
            'title' => '[INCONSISTENCIA] Cierre del montacargas sin log',
            'description' => 'Figura como resuelta, pero no hay un log de resolución.',
            'status' => IncidentStatus::Resuelta,
            'priority' => IncidentPriority::Alta,
            'requester_name' => 'Laura Peña',
            'assigned_to' => 'Luis Gómez',
        ]);

        $incident->logs()->create([
            'action' => IncidentLogAction::Created,
            'old_value' => null,
            'new_value' => IncidentStatus::Resuelta->value,
            'user_name' => 'Importación',
            'metadata' => ['note' => 'Alta directa en resuelta, sin cambio de estado registrado.'],
        ]);
    }

    private function statusDoesNotMatchLastLog(): void
    {
        $incident = Incident::query()->create([
            'title' => '[INCONSISTENCIA] Aviso de stock negativo',
            'description' => 'El estado guardado no coincide con el último log.',
            'status' => IncidentStatus::Abierta,
            'priority' => IncidentPriority::Critica,
            'requester_name' => 'Nora Vidal',
            'assigned_to' => null,
        ]);

        $incident->logs()->create([
            'action' => IncidentLogAction::Created,
            'old_value' => null,
            'new_value' => IncidentStatus::Abierta->value,
            'user_name' => 'Nora Vidal',
        ]);

        $incident->logs()->create([
            'action' => IncidentLogAction::StatusChanged,
            'old_value' => IncidentStatus::Abierta->value,
            'new_value' => IncidentStatus::Resuelta->value,
            'user_name' => 'Sistema antiguo',
            'metadata' => ['note' => 'El log dice resuelta, la fila sigue abierta.'],
        ]);
    }

    private function duplicateStatusLog(IncidentService $incidents): void
    {
        $incident = $incidents->create(
            '[INCONSISTENCIA] Revisión de cámaras del muelle',
            'Hay dos logs idénticos del paso a revisión.',
            IncidentPriority::Media,
            'Hugo Ferrer',
            'Marta Serra',
            'Hugo Ferrer',
        );

        $incidents->changeStatus($incident, IncidentStatus::EnRevision, 'Marta Serra');

        $original = $incident->logs()
            ->where('action', IncidentLogAction::StatusChanged)
            ->first();

        $copy = $incident->logs()->create([
            'action' => $original->action,
            'old_value' => $original->old_value,
            'new_value' => $original->new_value,
            'user_name' => $original->user_name,
            'metadata' => ['note' => 'Duplicado de ejemplo.'],
        ]);

        IncidentLog::query()->whereIn('id', [$original->id, $copy->id])->update([
            'created_at' => $original->created_at,
        ]);
    }
}

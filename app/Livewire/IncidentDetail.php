<?php

namespace App\Livewire;

use App\Enums\IncidentStatus;
use App\Models\Incident;
use App\Services\IncidentService;
use App\Support\Actor;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

class IncidentDetail extends Component
{
    #[Locked]
    public Incident $incident;

    public string $nextStatus = '';

    public string $reason = '';

    public string $commentBody = '';

    public string $notice = '';

    public function mount(Incident $incident): void
    {
        $this->incident = $incident;
        $this->reloadRelations();
    }

    public function changeStatus(IncidentService $incidents): void
    {
        $allowed = array_map(
            fn (IncidentStatus $status) => $status->value,
            $this->incident->status->allowedTransitions(),
        );

        $this->validate([
            'nextStatus' => ['required', Rule::in($allowed)],
        ], [
            'nextStatus.required' => 'Elige el estado siguiente.',
            'nextStatus.in' => 'Esa transición no está permitida.',
        ]);

        try {
            $incidents->changeStatus($this->incident, IncidentStatus::from($this->nextStatus), Actor::name());
        } catch (ValidationException $exception) {
            $this->addError('nextStatus', $exception->validator->errors()->first('status') ?? 'Transición no permitida.');

            return;
        }

        $this->nextStatus = '';
        $this->notice = 'Estado actualizado y registrado en el historial.';
        $this->reloadRelations();
    }

    public function reopen(IncidentService $incidents): void
    {
        $this->validate([
            'reason' => ['required', 'string', 'max:500'],
        ], [
            'reason.required' => 'Escribe el motivo de la reapertura.',
        ]);

        try {
            $incidents->reopen($this->incident, Actor::name(), $this->reason);
        } catch (ValidationException $exception) {
            $this->addError('reason', $exception->validator->errors()->first('reason') ?? 'No se puede reabrir.');

            return;
        }

        $this->reason = '';
        $this->notice = 'Incidencia reabierta. El motivo queda en el historial.';
        $this->reloadRelations();
    }

    public function addComment(IncidentService $incidents): void
    {
        $this->validate([
            'commentBody' => ['required', 'string', 'max:2000'],
        ], [
            'commentBody.required' => 'El comentario no puede estar vacío.',
        ]);

        try {
            $incidents->addComment($this->incident, Actor::name(), $this->commentBody);
        } catch (ValidationException $exception) {
            $this->addError('commentBody', $exception->validator->errors()->first('commentBody') ?? 'No se ha podido guardar el comentario.');

            return;
        }

        $this->commentBody = '';
        $this->notice = 'Comentario añadido.';
        $this->reloadRelations();
    }

    public function render()
    {
        return view('livewire.incident-detail', [
            'transitions' => $this->incident->status->allowedTransitions(),
            'logs' => $this->incident->logs()->orderBy('created_at')->orderBy('id')->get(),
            'comments' => $this->incident->comments()->orderBy('created_at')->orderBy('id')->get(),
        ]);
    }

    private function reloadRelations(): void
    {
        $this->incident->refresh();
    }
}

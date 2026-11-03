<?php

namespace App\Services;

use App\Enums\IncidentLogAction;
use App\Enums\IncidentPriority;
use App\Enums\IncidentStatus;
use App\Models\Incident;
use App\Models\IncidentComment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class IncidentService
{
    public function create(
        string $title,
        string $description,
        IncidentPriority $priority,
        string $requesterName,
        ?string $assignedTo,
        string $actor,
    ): Incident {
        return DB::transaction(function () use ($title, $description, $priority, $requesterName, $assignedTo, $actor) {
            $incident = Incident::query()->create([
                'title' => $title,
                'description' => $description,
                'status' => IncidentStatus::Abierta,
                'priority' => $priority,
                'requester_name' => $requesterName,
                'assigned_to' => $this->blankToNull($assignedTo),
            ]);

            $incident->logs()->create([
                'action' => IncidentLogAction::Created,
                'old_value' => null,
                'new_value' => IncidentStatus::Abierta->value,
                'user_name' => $actor,
                'metadata' => ['priority' => $priority->value],
            ]);

            return $incident->refresh();
        });
    }

    public function changeStatus(Incident $incident, IncidentStatus $next, string $actor): Incident
    {
        return DB::transaction(function () use ($incident, $next, $actor) {
            $current = $this->lock($incident);

            if (! $current->status->canTransitionTo($next)) {
                throw ValidationException::withMessages([
                    'status' => "No se puede pasar de {$current->status->label()} a {$next->label()}.",
                ]);
            }

            $previous = $current->status;
            $current->status = $next;
            $current->save();

            $current->logs()->create([
                'action' => IncidentLogAction::StatusChanged,
                'old_value' => $previous->value,
                'new_value' => $next->value,
                'user_name' => $actor,
            ]);

            return $current->refresh();
        });
    }

    public function reopen(Incident $incident, string $actor, string $reason): Incident
    {
        $reason = trim($reason);

        return DB::transaction(function () use ($incident, $actor, $reason) {
            $current = $this->lock($incident);

            if ($current->status !== IncidentStatus::Resuelta) {
                throw ValidationException::withMessages([
                    'reason' => 'Solo se puede reabrir una incidencia resuelta.',
                ]);
            }

            if ($reason === '') {
                throw ValidationException::withMessages([
                    'reason' => 'La reapertura necesita un motivo. Queda escrito en el historial.',
                ]);
            }

            $previous = $current->status;
            $current->status = IncidentStatus::Abierta;
            $current->save();

            $current->logs()->create([
                'action' => IncidentLogAction::Reopened,
                'old_value' => $previous->value,
                'new_value' => IncidentStatus::Abierta->value,
                'user_name' => $actor,
                'metadata' => ['reason' => $reason],
            ]);

            return $current->refresh();
        });
    }

    public function addComment(Incident $incident, string $author, string $body): IncidentComment
    {
        $body = trim($body);

        return DB::transaction(function () use ($incident, $author, $body) {
            $current = $this->lock($incident);

            if ($body === '') {
                throw ValidationException::withMessages([
                    'commentBody' => 'El comentario no puede estar vacío.',
                ]);
            }

            $comment = $current->comments()->create([
                'author_name' => $author,
                'body' => $body,
            ]);

            $current->logs()->create([
                'action' => IncidentLogAction::CommentAdded,
                'old_value' => null,
                'new_value' => null,
                'user_name' => $author,
                'metadata' => ['comment_id' => $comment->id],
            ]);

            return $comment;
        });
    }

    private function lock(Incident $incident): Incident
    {
        return Incident::query()->whereKey($incident->getKey())->lockForUpdate()->firstOrFail();
    }

    private function blankToNull(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}

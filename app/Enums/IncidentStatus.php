<?php

namespace App\Enums;

enum IncidentStatus: string
{
    case Abierta = 'abierta';
    case EnRevision = 'en_revision';
    case Bloqueada = 'bloqueada';
    case Resuelta = 'resuelta';

    public function label(): string
    {
        return match ($this) {
            self::Abierta => 'Abierta',
            self::EnRevision => 'En revisión',
            self::Bloqueada => 'Bloqueada',
            self::Resuelta => 'Resuelta',
        };
    }

    /**
     * Transiciones normales. Reabrir una resuelta no está aquí: es una acción aparte.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Abierta => [self::EnRevision],
            self::EnRevision => [self::Bloqueada, self::Resuelta],
            self::Bloqueada => [self::EnRevision],
            self::Resuelta => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }
}

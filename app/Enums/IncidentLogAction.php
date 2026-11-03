<?php

namespace App\Enums;

enum IncidentLogAction: string
{
    case Created = 'created';
    case StatusChanged = 'status_changed';
    case Reopened = 'reopened';
    case CommentAdded = 'comment_added';

    public function label(): string
    {
        return match ($this) {
            self::Created => 'Alta',
            self::StatusChanged => 'Cambio de estado',
            self::Reopened => 'Reapertura',
            self::CommentAdded => 'Comentario',
        };
    }

    /**
     * Acciones cuyo new_value representa el estado resultante.
     *
     * @return list<self>
     */
    public static function statusBearing(): array
    {
        return [self::Created, self::StatusChanged, self::Reopened];
    }
}

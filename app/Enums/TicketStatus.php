<?php

namespace App\Enums;

enum TicketStatus: string
{
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Review = 'review';
    case Done = 'done';

    /**
     * Human readable name of the status.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::InProgress => 'En progreso',
            self::Review => 'En revisión',
            self::Done => 'Finalizado',
        };
    }

    /**
     * Badge color for the status.
     */
    public function color(): string
    {
        return match ($this) {
            self::Pending => 'zinc',
            self::InProgress => 'blue',
            self::Review => 'amber',
            self::Done => 'green',
        };
    }

    /**
     * Icon representing the status.
     */
    public function icon(): string
    {
        return match ($this) {
            self::Pending => 'inbox',
            self::InProgress => 'play',
            self::Review => 'eye',
            self::Done => 'check-circle',
        };
    }
}

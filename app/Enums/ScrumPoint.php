<?php

namespace App\Enums;

/**
 * Fibonacci scale used for Scrum estimation.
 */
enum ScrumPoint: int
{
    case One = 1;
    case Two = 2;
    case Three = 3;
    case Five = 5;
    case Eight = 8;
    case Thirteen = 13;
    case TwentyOne = 21;

    /**
     * Short name of the effort level.
     */
    public function label(): string
    {
        return match ($this) {
            self::One => 'Muy simple',
            self::Two => 'Simple',
            self::Three => 'Moderada',
            self::Five => 'Compleja',
            self::Eight => 'Muy compleja',
            self::Thirteen => 'Demasiado grande',
            self::TwentyOne => 'Épica',
        };
    }

    /**
     * Guidance shown to team members who are not familiar with the scale.
     */
    public function description(): string
    {
        return match ($this) {
            self::One => 'Cambio trivial y sin riesgo. Se resuelve en minutos: corregir un texto, un color o una etiqueta.',
            self::Two => 'Tarea pequeña y conocida, sin dudas técnicas. Por ejemplo, agregar un campo a un formulario existente.',
            self::Three => 'Requiere análisis, pero el camino es claro. Un CRUD sencillo o un ajuste con varias validaciones.',
            self::Five => 'Varias partes involucradas o alguna duda técnica. Suele ocupar buena parte de la jornada.',
            self::Eight => 'Bastante trabajo e incertidumbre; toca varios módulos. Conviene dividirla en subtareas.',
            self::Thirteen => 'No cabe cómodamente en un sprint. Debería partirse en tickets más pequeños antes de comprometerla.',
            self::TwentyOne => 'No es estimable como está. Hay que investigarla y dividirla antes de llevarla al sprint.',
        };
    }

    /**
     * Reference effort so the team can compare estimates.
     */
    public function effort(): string
    {
        return match ($this) {
            self::One => 'Minutos',
            self::Two => '1-2 horas',
            self::Three => 'Medio día',
            self::Five => '1 día',
            self::Eight => '2-3 días',
            self::Thirteen => 'Más de 3 días',
            self::TwentyOne => 'Sin estimar',
        };
    }

    /**
     * Badge color matching the effort level.
     */
    public function color(): string
    {
        return match ($this) {
            self::One, self::Two => 'green',
            self::Three => 'lime',
            self::Five => 'amber',
            self::Eight => 'orange',
            self::Thirteen, self::TwentyOne => 'red',
        };
    }
}

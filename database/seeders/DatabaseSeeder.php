<?php

namespace Database\Seeders;

use App\Enums\ScrumPoint;
use App\Enums\SubtaskStatus;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $lead = User::factory()->create([
            'name' => 'Cristian Torres',
            'email' => 'lead@scrumlf.test',
            'is_admin' => true,
        ]);

        $ana = User::factory()->create([
            'name' => 'Ana Ramírez',
            'email' => 'ana@scrumlf.test',
        ]);

        $luis = User::factory()->create([
            'name' => 'Luis Gómez',
            'email' => 'luis@scrumlf.test',
        ]);

        $login = Ticket::create([
            'ticket_number' => 'TK-0001',
            'title' => 'Rediseñar el flujo de inicio de sesión',
            'description' => "El login actual pierde usuarios en el paso de verificación.\n\nCriterios de aceptación:\n- Reducir el formulario a un solo paso.\n- Mostrar errores claros bajo cada campo.\n- Mantener el doble factor opcional.",
            'status' => TicketStatus::InProgress,
            'scrum_score' => ScrumPoint::Eight,
            'assigned_to' => $ana->id,
            'created_by' => $lead->id,
        ]);

        $login->subtasks()->createMany([
            [
                'title' => 'Unificar el formulario en una sola vista',
                'description' => 'Fusionar los dos pasos actuales manteniendo la validación.',
                'status' => SubtaskStatus::Done,
                'scrum_score' => ScrumPoint::Three,
                'assigned_to' => $ana->id,
            ],
            [
                'title' => 'Mensajes de error por campo',
                'status' => SubtaskStatus::InProgress,
                'scrum_score' => ScrumPoint::Two,
                'assigned_to' => $ana->id,
            ],
            [
                'title' => 'Pruebas del flujo con doble factor',
                'status' => SubtaskStatus::Pending,
                'scrum_score' => ScrumPoint::Three,
                'assigned_to' => $luis->id,
            ],
        ]);

        $login->replies()->createMany([
            [
                'user_id' => $lead->id,
                'content' => 'Prioricemos el formulario unificado, es lo que más impacta en la conversión.',
            ],
            [
                'user_id' => $ana->id,
                'content' => 'Listo el primer paso. Sigo con los mensajes de error, debería quedar hoy mismo.',
            ],
        ]);

        $report = Ticket::create([
            'ticket_number' => 'TK-0002',
            'title' => 'Exportar reporte de sprint a Excel',
            'description' => 'El equipo necesita descargar los puntos completados por sprint para la reunión de cierre.',
            'status' => TicketStatus::Pending,
            'scrum_score' => ScrumPoint::Five,
            'assigned_to' => $luis->id,
            'created_by' => $lead->id,
        ]);

        $report->subtasks()->createMany([
            [
                'title' => 'Definir columnas del reporte',
                'status' => SubtaskStatus::Pending,
                'scrum_score' => ScrumPoint::One,
                'assigned_to' => $luis->id,
            ],
            [
                'title' => 'Generar el archivo descargable',
                'status' => SubtaskStatus::Pending,
                'scrum_score' => ScrumPoint::Three,
                'assigned_to' => $luis->id,
            ],
        ]);

        Ticket::create([
            'ticket_number' => 'TK-0003',
            'title' => 'Corregir el color del botón secundario en modo oscuro',
            'description' => 'El contraste no cumple con el mínimo de accesibilidad.',
            'status' => TicketStatus::Done,
            'scrum_score' => ScrumPoint::One,
            'assigned_to' => $ana->id,
            'created_by' => $lead->id,
            'socialization_result' => 'Se ajustó el token de color y se validó el contraste en ambos temas.',
            'socialization_decisions' => 'Usar la escala zinc de Tailwind como base para los botones secundarios.',
            'socialization_observations' => 'Queda pendiente revisar los mismos tokens en los badges.',
        ]);

        Ticket::create([
            'ticket_number' => 'TK-0004',
            'title' => 'Migrar la integración de pagos al nuevo proveedor',
            'description' => 'Todavía sin analizar. Hay que dividirlo antes de comprometerlo en un sprint.',
            'status' => TicketStatus::Pending,
            'scrum_score' => ScrumPoint::TwentyOne,
            'created_by' => $lead->id,
        ]);
    }
}

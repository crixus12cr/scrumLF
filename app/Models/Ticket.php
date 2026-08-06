<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    use HasFactory;

    protected $fillable = [
        'ticket_number',
        'title',
        'description',
        'jira_link',
        'status',
        'assigned_to',
        'created_by',
        'socialization_result',
        'socialization_decisions',
        'socialization_observations',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relaciones
    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function subtasks(): HasMany
    {
        return $this->hasMany(Subtask::class);
    }

    public function replies(): HasMany
    {
        return $this->hasMany(Reply::class);
    }

    // Métodos de ayuda
    public function getTotalScrumPointsAttribute(): int
    {
        return $this->subtasks->sum('scrum_score');
    }

    public function getTotalTimeFormattedAttribute(): string
    {
        $totalSeconds = $this->subtasks->sum(function ($subtask) {
            return $subtask->total_time_seconds;
        });

        $hours = floor($totalSeconds / 3600);
        $minutes = floor(($totalSeconds % 3600) / 60);
        $seconds = $totalSeconds % 60;

        if ($hours > 0) {
            return sprintf('%dh %02dmin %02ds', $hours, $minutes, $seconds);
        }

        return sprintf('%02dmin %02ds', $minutes, $seconds);
    }

    public function getTotalTimeSecondsAttribute(): int
    {
        return $this->subtasks->sum(function ($subtask) {
            return $subtask->total_time_seconds;
        });
    }

    // Método para generar el texto de socialización
    public function generateSocializationText(): string
    {
        $text = "TICKET: {$this->ticket_number} - {$this->title}\n";
        $text .= str_repeat('─', 50) . "\n";
        $text .= "SUBTAREAS REALIZADAS:\n";

        foreach ($this->subtasks as $subtask) {
            $status = $subtask->status === 'done' ? '✅' : '⏳';
            $text .= "{$status} {$subtask->title} ({$subtask->scrum_score} pts) - " . ucfirst($subtask->status) . "\n";
        }

        $text .= "\nTOTAL PUNTOS: {$this->total_scrum_points} pts\n";
        $text .= "TIEMPO TOTAL: {$this->total_time_formatted}\n";
        $text .= str_repeat('─', 50) . "\n";

        if ($this->socialization_result) {
            $text .= "RESULTADO:\n{$this->socialization_result}\n\n";
        }

        if ($this->socialization_decisions) {
            $text .= "DECISIONES:\n{$this->socialization_decisions}\n\n";
        }

        if ($this->socialization_observations) {
            $text .= "OBSERVACIONES:\n{$this->socialization_observations}\n";
        }

        $text .= str_repeat('─', 50);

        return $text;
    }

    // Scope para filtrar por usuario asignado
    public function scopeAssignedToUser($query, $userId)
    {
        return $query->where('assigned_to', $userId);
    }

    // Scope para filtrar por estado
    public function scopeWithStatus($query, $status)
    {
        return $query->where('status', $status);
    }
}
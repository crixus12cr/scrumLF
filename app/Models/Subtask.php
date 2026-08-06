<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subtask extends Model
{
    use HasFactory;

    protected $fillable = [
        'ticket_id',
        'title',
        'description',
        'status',
        'scrum_score',
        'estimated_time_minutes',
        'assigned_to',
        'started_at',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'scrum_score' => 'integer',
        'estimated_time_minutes' => 'integer',
    ];

    // Relaciones
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function timeLogs(): HasMany
    {
        return $this->hasMany(TimeLog::class);
    }

    // Métodos de tiempo
    public function getTotalTimeSecondsAttribute(): int
    {
        return $this->timeLogs()->sum('duration_seconds') ?? 0;
    }

    public function getTotalTimeFormattedAttribute(): string
    {
        $seconds = $this->total_time_seconds;
        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        $secs = $seconds % 60;

        if ($hours > 0) {
            return sprintf('%dh %02dmin %02ds', $hours, $minutes, $secs);
        }

        return sprintf('%02dmin %02ds', $minutes, $secs);
    }

    // Verificar si el cronómetro está activo
    public function getIsTimerRunningAttribute(): bool
    {
        if (!$this->started_at) {
            return false;
        }

        // Verificar si hay un TimeLog activo (sin stopped_at)
        return $this->timeLogs()->whereNull('stopped_at')->exists();
    }

    // Método para iniciar el cronómetro
    public function startTimer(User $user): TimeLog
    {
        $this->update(['started_at' => now()]);

        return TimeLog::create([
            'subtask_id' => $this->id,
            'user_id' => $user->id,
            'started_at' => now(),
        ]);
    }

    // Método para detener el cronómetro
    public function stopTimer(): void
    {
        $activeLog = $this->timeLogs()->whereNull('stopped_at')->first();

        if ($activeLog) {
            $activeLog->update([
                'stopped_at' => now(),
            ]);
            $activeLog->calculateDuration();

            // Si no hay más logs activos, actualizar started_at
            if (!$this->timeLogs()->whereNull('stopped_at')->exists()) {
                $this->update(['started_at' => null]);
            }
        }
    }

    // Scope para filtrar por usuario asignado
    public function scopeAssignedToUser($query, $userId)
    {
        return $query->where('assigned_to', $userId);
    }

    // Scope para obtener subtareas con cronómetro activo
    public function scopeWithActiveTimer($query)
    {
        return $query->whereHas('timeLogs', function ($q) {
            $q->whereNull('stopped_at');
        });
    }
}
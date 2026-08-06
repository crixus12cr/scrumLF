<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class TimeLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'subtask_id',
        'user_id',
        'started_at',
        'stopped_at',
        'duration_seconds',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'stopped_at' => 'datetime',
        'duration_seconds' => 'integer',
    ];

    // Relaciones
    public function subtask(): BelongsTo
    {
        return $this->belongsTo(Subtask::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Método para calcular duración automáticamente
    public function calculateDuration(): void
    {
        if ($this->started_at && $this->stopped_at) {
            $this->duration_seconds = $this->started_at->diffInSeconds($this->stopped_at);
            $this->save();
        }
    }

    // Método para obtener duración formateada
    public function getDurationFormattedAttribute(): string
    {
        if (!$this->duration_seconds) {
            return '00:00:00';
        }

        $hours = floor($this->duration_seconds / 3600);
        $minutes = floor(($this->duration_seconds % 3600) / 60);
        $seconds = $this->duration_seconds % 60;

        return sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
    }

    // Scope para sesiones activas
    public function scopeActive($query)
    {
        return $query->whereNull('stopped_at');
    }

    // Scope para sesiones completadas
    public function scopeCompleted($query)
    {
        return $query->whereNotNull('stopped_at');
    }

    // Scope para filtrar por fecha
    public function scopeForDate($query, $date)
    {
        return $query->whereDate('started_at', $date);
    }

    // Scope para filtrar por rango de fechas
    public function scopeBetweenDates($query, $startDate, $endDate)
    {
        return $query->whereBetween('started_at', [$startDate, $endDate]);
    }
}
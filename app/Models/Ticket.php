<?php

namespace App\Models;

use App\Enums\ScrumPoint;
use App\Enums\SubtaskStatus;
use App\Enums\TicketStatus;
use App\Models\Concerns\TracksTime;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    use HasFactory;
    use TracksTime;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ticket_number',
        'title',
        'description',
        'jira_link',
        'status',
        'scrum_score',
        'estimated_time_minutes',
        'assigned_to',
        'created_by',
        'socialization_result',
        'socialization_decisions',
        'socialization_observations',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'scrum_score' => ScrumPoint::class,
            'estimated_time_minutes' => 'integer',
        ];
    }

    /**
     * The user responsible for the ticket.
     *
     * @return BelongsTo<User, $this>
     */
    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * The user who created the ticket.
     *
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<Subtask, $this>
     */
    public function subtasks(): HasMany
    {
        return $this->hasMany(Subtask::class);
    }

    /**
     * @return HasMany<Reply, $this>
     */
    public function replies(): HasMany
    {
        return $this->hasMany(Reply::class);
    }

    /**
     * Sum of the points estimated on every subtask.
     */
    public function getSubtaskPointsAttribute(): int
    {
        return $this->subtasks->sum(fn (Subtask $subtask): int => $subtask->scrum_score?->value ?? 0);
    }

    /**
     * Seconds logged on the ticket itself plus every subtask.
     */
    public function getTotalTrackedSecondsAttribute(): int
    {
        return $this->tracked_seconds
            + (int) $this->subtasks->sum(fn (Subtask $subtask): int => $subtask->tracked_seconds);
    }

    /**
     * Minutes estimated across every subtask.
     */
    public function getSubtasksEstimatedMinutesAttribute(): int
    {
        return (int) $this->subtasks->sum(fn (Subtask $subtask): int => $subtask->estimated_time_minutes ?? 0);
    }

    /**
     * Number of subtasks already finished.
     */
    public function getCompletedSubtasksCountAttribute(): int
    {
        return $this->subtasks->where('status', SubtaskStatus::Done)->count();
    }

    /**
     * Completion percentage based on finished subtasks.
     */
    public function getProgressAttribute(): int
    {
        $total = $this->subtasks->count();

        if ($total === 0) {
            return $this->status === TicketStatus::Done ? 100 : 0;
        }

        return (int) round($this->completed_subtasks_count / $total * 100);
    }

    /**
     * Whether the ticket already has a written summary.
     */
    public function getHasSummaryAttribute(): bool
    {
        return filled($this->socialization_result)
            || filled($this->socialization_decisions)
            || filled($this->socialization_observations);
    }

    /**
     * Build the plain text summary shared with the team.
     */
    public function generateSocializationText(): string
    {
        $separator = str_repeat('─', 50);

        $text = "TICKET: {$this->ticket_number} - {$this->title}\n{$separator}\n";
        $text .= "SUBTAREAS:\n";

        foreach ($this->subtasks as $subtask) {
            $text .= $subtask->socializationText();
        }

        $text .= "\nPUNTOS DEL TICKET: ".($this->scrum_score?->value ?? 0)." pts\n";
        $text .= "PUNTOS EN SUBTAREAS: {$this->subtask_points} pts\n";
        $text .= 'TIEMPO ESTIMADO: '.TimeLog::formatSeconds(($this->estimated_time_minutes ?? 0) * 60)."\n";
        $text .= 'TIEMPO REAL: '.TimeLog::formatSeconds($this->total_tracked_seconds)."\n";
        $text .= "AVANCE: {$this->progress}%\n{$separator}\n";

        if (filled($this->socialization_result)) {
            $text .= "RESULTADO:\n{$this->socialization_result}\n\n";
        }

        if (filled($this->socialization_decisions)) {
            $text .= "DECISIONES:\n{$this->socialization_decisions}\n\n";
        }

        if (filled($this->socialization_observations)) {
            $text .= "OBSERVACIONES:\n{$this->socialization_observations}\n";
        }

        return $text.$separator;
    }

    /**
     * Generate the next sequential ticket number.
     */
    public static function nextTicketNumber(): string
    {
        $lastId = static::max('id') ?? 0;

        return sprintf('TK-%04d', $lastId + 1);
    }

    /**
     * @param  Builder<Ticket>  $query
     * @return Builder<Ticket>
     */
    public function scopeAssignedToUser(Builder $query, int $userId): Builder
    {
        return $query->where('assigned_to', $userId);
    }

    /**
     * @param  Builder<Ticket>  $query
     * @return Builder<Ticket>
     */
    public function scopeWithStatus(Builder $query, TicketStatus $status): Builder
    {
        return $query->where('status', $status);
    }
}

<?php

namespace App\Models;

use App\Enums\ScrumPoint;
use App\Enums\SubtaskStatus;
use App\Enums\TicketStatus;
use App\Models\Concerns\TracksTime;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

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
     * Every segment logged on the subtasks of this ticket.
     *
     * @return HasManyThrough<TimeLog, Subtask, $this>
     */
    public function subtaskTimeLogs(): HasManyThrough
    {
        return $this->hasManyThrough(TimeLog::class, Subtask::class);
    }

    /**
     * Sum of the points estimated on every subtask.
     */
    public function getSubtaskPointsAttribute(): int
    {
        return $this->subtasks->sum(fn (Subtask $subtask): int => $subtask->scrum_score?->value ?? 0);
    }

    /**
     * Real time spent on the ticket. Its own clock runs while a subtask does,
     * so both sides overlap and only the longest one counts.
     */
    public function getTotalTrackedSecondsAttribute(): int
    {
        return max(
            $this->tracked_seconds,
            (int) $this->subtasks->sum(fn (Subtask $subtask): int => $subtask->tracked_seconds),
        );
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
     * Number of subtasks that still have work left.
     */
    public function getOpenSubtasksCountAttribute(): int
    {
        return $this->subtasks->count() - $this->completed_subtasks_count;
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
     * Start the ticket clock together with a single subtask: the one given, or
     * the next one still open. Any other work of the user is closed first.
     */
    public function startTracking(User $user, ?Subtask $subtask = null): void
    {
        $subtask ??= $this->nextOpenSubtask();

        TimeLog::stopRunningFor($user, $this);

        $this->startTimer($user);
        $this->markInProgress();

        $subtask?->startTimer($user);
        $subtask?->markInProgress();
    }

    /**
     * Pause the ticket clock together with every subtask the user has running.
     */
    public function pauseTracking(User $user): void
    {
        $this->pauseTimer($user);

        $this->runningSubtaskLogsFor($user)->each(fn (TimeLog $log) => $log->stop());
    }

    /**
     * Close the ticket: stop its clocks and mark it and its subtasks as done.
     */
    public function finishTracking(User $user): void
    {
        $this->pauseTracking($user);

        $this->subtasks()->whereNot('status', SubtaskStatus::Done)->update(['status' => SubtaskStatus::Done]);

        $this->update(['status' => TicketStatus::Done]);
    }

    /**
     * Stop the ticket clock as soon as the user has no subtask running on it.
     */
    public function pauseWhenIdle(User $user): void
    {
        if ($this->runningSubtaskLogsFor($user)->isNotEmpty()) {
            return;
        }

        $this->pauseTimer($user);
    }

    /**
     * Move a pending ticket into progress.
     */
    public function markInProgress(): void
    {
        if ($this->status === TicketStatus::Pending) {
            $this->update(['status' => TicketStatus::InProgress]);
        }
    }

    /**
     * The subtask that should take the clock: the one already in progress, or
     * the first one still open.
     */
    public function nextOpenSubtask(): ?Subtask
    {
        $open = $this->subtasks->where('status', '!=', SubtaskStatus::Done)->sortBy('id');

        return $open->firstWhere('status', SubtaskStatus::InProgress) ?? $open->first();
    }

    /**
     * @return Collection<int, TimeLog>
     */
    private function runningSubtaskLogsFor(User $user): Collection
    {
        return $this->subtaskTimeLogs()
            ->running()
            ->where('time_logs.user_id', $user->id)
            ->get();
    }

    /**
     * Build the plain text summary the client reads, where times and story
     * points would only get in the way.
     */
    public function generateClientSummary(): string
    {
        $separator = $this->summarySeparator();

        $text = "TICKET: {$this->ticket_number} - {$this->title}\n{$separator}\n";
        $text .= 'ESTADO: '.$this->status->label()."\n";
        $text .= "AVANCE: {$this->progress}%\n{$separator}\n";
        $text .= "SUBTAREAS:\n";

        foreach ($this->subtasks as $subtask) {
            $text .= $subtask->clientSummary();
        }

        return $text.$separator."\n".$this->summarySections();
    }

    /**
     * Build the plain text summary shared with the team, spelling out every
     * metric of the ticket and of each subtask.
     */
    public function generateSocializationText(): string
    {
        $separator = $this->summarySeparator();
        $points = $this->scrum_score !== null ? "{$this->scrum_score->value} pts" : 'Sin estimar';
        $estimated = $this->estimated_time_minutes !== null
            ? TimeLog::formatSeconds($this->estimated_time_minutes * 60)
            : 'Sin estimar';

        $text = "TICKET: {$this->ticket_number} - {$this->title}\n{$separator}\n";
        $text .= 'ESTADO: '.$this->status->label()."\n";
        $text .= 'RESPONSABLE: '.($this->assignedTo?->name ?? 'Sin asignar')."\n";
        $text .= "PUNTOS DEL TICKET: {$points}\n";
        $text .= "PUNTOS EN SUBTAREAS: {$this->subtask_points} pts\n";
        $text .= "TIEMPO ESTIMADO DEL TICKET: {$estimated}\n";
        $text .= 'TIEMPO ESTIMADO EN SUBTAREAS: '.TimeLog::formatSeconds($this->subtasks_estimated_minutes * 60)."\n";
        $text .= 'TIEMPO REAL: '.TimeLog::formatSeconds($this->total_tracked_seconds)."\n";
        $text .= "AVANCE: {$this->progress}% ({$this->completed_subtasks_count} de {$this->subtasks->count()} subtareas)\n";
        $text .= "{$separator}\nSUBTAREAS:\n";

        foreach ($this->subtasks as $subtask) {
            $text .= $subtask->socializationText();
        }

        return $text.$separator."\n".$this->summarySections();
    }

    private function summarySeparator(): string
    {
        return str_repeat('─', 50);
    }

    /**
     * Closing blocks of both summaries, skipping the ones left empty.
     */
    private function summarySections(): string
    {
        $text = '';

        $sections = [
            'RESULTADO' => $this->socialization_result,
            'DECISIONES' => $this->socialization_decisions,
            'OBSERVACIONES' => $this->socialization_observations,
        ];

        foreach ($sections as $label => $value) {
            if (filled($value)) {
                $text .= "{$label}:\n{$value}\n\n";
            }
        }

        return $text === '' ? '' : $text.$this->summarySeparator();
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

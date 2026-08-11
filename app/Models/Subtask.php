<?php

namespace App\Models;

use App\Enums\ScrumPoint;
use App\Enums\SubtaskStatus;
use App\Models\Concerns\TracksTime;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subtask extends Model
{
    use HasFactory;
    use TracksTime;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ticket_id',
        'title',
        'description',
        'socialization_notes',
        'status',
        'scrum_score',
        'estimated_time_minutes',
        'assigned_to',
        'started_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => SubtaskStatus::class,
            'scrum_score' => ScrumPoint::class,
            'started_at' => 'datetime',
            'estimated_time_minutes' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Ticket, $this>
     */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    /**
     * The user responsible for the subtask.
     *
     * @return BelongsTo<User, $this>
     */
    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * Start this subtask together with the clock of its ticket.
     */
    public function startTracking(User $user): void
    {
        $this->ticket->startTracking($user, $this);
    }

    /**
     * Pause this subtask, and the ticket unless another subtask keeps running.
     */
    public function pauseTracking(User $user): void
    {
        $this->pauseTimer($user);

        $this->ticket->pauseWhenIdle($user);
    }

    /**
     * Close this subtask and hand the ticket clock over to the remaining work.
     */
    public function finishTracking(User $user): void
    {
        $this->pauseTimer($user);

        $this->update(['status' => SubtaskStatus::Done]);

        $this->ticket->pauseWhenIdle($user);
    }

    /**
     * Move a pending subtask into progress.
     */
    public function markInProgress(): void
    {
        if ($this->status === SubtaskStatus::Pending) {
            $this->update(['status' => SubtaskStatus::InProgress]);
        }
    }

    /**
     * Plain text block for the client, without times or story points.
     */
    public function clientSummary(): string
    {
        $text = "{$this->statusMark()} {$this->title} - {$this->status->label()}\n";

        return $text.$this->indentedNotes();
    }

    /**
     * Plain text block for the team, with every metric spelled out.
     */
    public function socializationText(): string
    {
        $points = $this->scrum_score !== null ? "{$this->scrum_score->value} pts" : 'Sin estimar';
        $estimated = $this->estimated_time_minutes !== null
            ? TimeLog::formatSeconds($this->estimated_time_minutes * 60)
            : 'Sin estimar';

        $text = "{$this->statusMark()} {$this->title} ({$points}) - {$this->status->label()}\n";
        $text .= '    Responsable: '.($this->assignedTo?->name ?? 'Sin asignar')."\n";
        $text .= "    Estimado: {$estimated} | Real: ".TimeLog::formatSeconds($this->tracked_seconds)."\n";

        return $text.$this->indentedNotes();
    }

    private function statusMark(): string
    {
        return $this->status === SubtaskStatus::Done ? '[x]' : '[ ]';
    }

    /**
     * The socialization notes as indented lines, empty ones dropped.
     */
    private function indentedNotes(): string
    {
        $text = '';

        foreach (preg_split('/\R/', (string) $this->socialization_notes) ?: [] as $line) {
            if (trim($line) !== '') {
                $text .= '    '.$line."\n";
            }
        }

        return $text;
    }

    /**
     * @param  Builder<Subtask>  $query
     * @return Builder<Subtask>
     */
    public function scopeAssignedToUser(Builder $query, int $userId): Builder
    {
        return $query->where('assigned_to', $userId);
    }

    /**
     * @param  Builder<Subtask>  $query
     * @return Builder<Subtask>
     */
    public function scopeWithStatus(Builder $query, SubtaskStatus $status): Builder
    {
        return $query->where('status', $status);
    }
}

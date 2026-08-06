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
     * Plain text block for this subtask, ready to paste into Jira.
     */
    public function socializationText(): string
    {
        $mark = $this->status === SubtaskStatus::Done ? '[x]' : '[ ]';
        $points = $this->scrum_score?->value ?? 0;

        $text = "{$mark} {$this->title} ({$points} pts) - {$this->status->label()}\n";
        $text .= '    Estimado: '.TimeLog::formatSeconds(($this->estimated_time_minutes ?? 0) * 60);
        $text .= ' | Real: '.TimeLog::formatSeconds($this->tracked_seconds)."\n";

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

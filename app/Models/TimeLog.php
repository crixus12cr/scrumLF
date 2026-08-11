<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A single work segment, always tied to either a ticket or a subtask.
 */
class TimeLog extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ticket_id',
        'subtask_id',
        'user_id',
        'started_at',
        'stopped_at',
        'duration_seconds',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'stopped_at' => 'datetime',
            'duration_seconds' => 'integer',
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
     * @return BelongsTo<Subtask, $this>
     */
    public function subtask(): BelongsTo
    {
        return $this->belongsTo(Subtask::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Close the segment and store how long it lasted.
     */
    public function stop(): void
    {
        if ($this->stopped_at !== null) {
            return;
        }

        $stoppedAt = now();

        $this->update([
            'stopped_at' => $stoppedAt,
            'duration_seconds' => (int) $this->started_at->diffInSeconds($stoppedAt),
        ]);
    }

    /**
     * Seconds elapsed so far, counting an open segment up to now.
     */
    public function getElapsedSecondsAttribute(): int
    {
        if ($this->stopped_at !== null) {
            return $this->duration_seconds ?? 0;
        }

        return (int) $this->started_at->diffInSeconds(now());
    }

    /**
     * Close every open segment of the user, keeping the clock of the given ticket.
     */
    public static function stopRunningFor(User $user, ?Ticket $except = null): void
    {
        static::query()
            ->running()
            ->where('user_id', $user->id)
            ->get()
            ->reject(fn (self $log): bool => $except !== null && $log->ticket_id === $except->id)
            ->each(fn (self $log) => $log->stop());
    }

    /**
     * Render a duration as "2h 35m".
     */
    public static function formatSeconds(int $seconds): string
    {
        return sprintf('%dh %02dm', intdiv($seconds, 3600), intdiv($seconds % 3600, 60));
    }

    /**
     * Render a duration as "02:35:11".
     */
    public static function formatSecondsPrecise(int $seconds): string
    {
        return sprintf('%02d:%02d:%02d', intdiv($seconds, 3600), intdiv($seconds % 3600, 60), $seconds % 60);
    }

    /**
     * @param  Builder<TimeLog>  $query
     * @return Builder<TimeLog>
     */
    public function scopeRunning(Builder $query): Builder
    {
        return $query->whereNull('stopped_at');
    }
}

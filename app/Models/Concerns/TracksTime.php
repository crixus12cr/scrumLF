<?php

namespace App\Models\Concerns;

use App\Models\TimeLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Shared stopwatch behaviour for models that log work segments.
 */
trait TracksTime
{
    /**
     * @return HasMany<TimeLog, $this>
     */
    public function timeLogs(): HasMany
    {
        return $this->hasMany(TimeLog::class);
    }

    /**
     * The open segment belonging to the given user, if there is one.
     */
    public function runningTimeLogFor(User $user): ?TimeLog
    {
        return $this->timeLogs
            ->firstWhere(fn (TimeLog $log): bool => $log->stopped_at === null && $log->user_id === $user->id);
    }

    /**
     * Whether the given user has this item running right now.
     */
    public function isRunningFor(User $user): bool
    {
        return $this->runningTimeLogFor($user) !== null;
    }

    /**
     * Seconds logged by everyone, counting any open segment up to now.
     */
    public function getTrackedSecondsAttribute(): int
    {
        return (int) $this->timeLogs->sum(fn (TimeLog $log): int => $log->elapsed_seconds);
    }

    /**
     * Whether work was started at some point, even if it is paused now.
     */
    public function getWasStartedAttribute(): bool
    {
        return $this->timeLogs->isNotEmpty();
    }

    /**
     * Open a new segment, closing any other stopwatch the user left running.
     */
    public function startTimer(User $user): void
    {
        if ($this->isRunningFor($user)) {
            return;
        }

        TimeLog::stopRunningFor($user);

        $this->timeLogs()->create([
            'user_id' => $user->id,
            'started_at' => now(),
        ]);

        $this->load('timeLogs');
    }

    /**
     * Close the user's open segment on this item.
     */
    public function pauseTimer(User $user): void
    {
        $this->runningTimeLogFor($user)?->stop();

        $this->load('timeLogs');
    }
}

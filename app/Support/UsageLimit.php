<?php

namespace App\Support;

use App\Models\DataEntryJob;
use App\Models\User;

/**
 * Daily upload limits: one per user, plus a cap for the whole site so a
 * busy day can't run up an unexpected API bill.
 */
class UsageLimit
{
    public function limitFor(User $user): int
    {
        return $user->daily_limit ?? config('agent.limits.daily_per_user');
    }

    public function usedToday(User $user): int
    {
        // Each person counts once: a file with 3 biodatas uses 3 uploads.
        // The upload row itself only counts until it is split into people.
        return DataEntryJob::where('user_id', $user->id)
            ->where('created_at', '>=', today())
            ->where('status', '!=', DataEntryJob::SPLIT)
            ->count();
    }

    public function remaining(User $user): int
    {
        return max(0, $this->limitFor($user) - $this->usedToday($user));
    }

    /**
     * How many people may be read from an upload that is being processed now.
     * The upload already holds one slot, so it can always read at least one.
     */
    public function peopleAllowed(User $user): int
    {
        $left = $this->remaining($user);

        $total = config('agent.limits.daily_total');
        if ($total > 0) {
            $usedBySite = DataEntryJob::where('created_at', '>=', today())->where('status', '!=', DataEntryJob::SPLIT)->count();
            $left = min($left, max(0, $total - $usedBySite));
        }

        return 1 + $left;
    }

    /**
     * Why this user can't upload right now, or null if they can.
     */
    public function blockReason(User $user): ?string
    {
        if ($this->remaining($user) === 0) {
            return "You've reached today's limit of {$this->limitFor($user)} uploads. You can upload again tomorrow.";
        }

        $total = config('agent.limits.daily_total');
        if ($total > 0 && DataEntryJob::where('created_at', '>=', today())->where('status', '!=', DataEntryJob::SPLIT)->count() >= $total) {
            return 'The daily upload limit for everyone has been reached. Please try again tomorrow.';
        }

        return null;
    }
}

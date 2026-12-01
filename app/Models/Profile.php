<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Profile extends Model
{
    protected $fillable = [
        'first_name', 'middle_name', 'last_name', 'gender', 'dob', 'mobile', 'email',
        'religion', 'caste', 'marital_status', 'height_cm', 'education', 'occupation',
        'income', 'city', 'district', 'state', 'details', 'created_by',
        'matri_id', 'register_id', 'matched_existing', 'synced_at', 'sync_error',
    ];

    protected function casts(): array
    {
        return [
            'dob' => 'date',
            'details' => 'array',
            'synced_at' => 'datetime',
            'matched_existing' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** The upload this profile was saved from. */
    public function entry(): HasOne
    {
        return $this->hasOne(DataEntryJob::class)->where('status', DataEntryJob::CONFIRMED);
    }

    /** Admins see every profile, staff only the ones they saved. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->role === 'admin' ? $query : $query->where('created_by', $user->id);
    }

    public function canBeViewedBy(User $user): bool
    {
        return $user->role === 'admin' || $this->created_by === $user->id;
    }

    public function fullName(): string
    {
        return trim(implode(' ', array_filter([$this->first_name, $this->middle_name, $this->last_name])));
    }
}

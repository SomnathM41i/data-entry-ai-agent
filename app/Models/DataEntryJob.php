<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataEntryJob extends Model
{
    public const UPLOADED = 'uploaded';
    public const PROCESSING = 'processing';
    public const MATCHING = 'matching';
    public const EXTRACTED = 'extracted';
    public const CONFIRMED = 'confirmed';
    public const FAILED = 'failed';
    public const DUPLICATE = 'duplicate';

    public const STATUSES = [
        self::UPLOADED, self::PROCESSING, self::MATCHING, self::EXTRACTED,
        self::CONFIRMED, self::FAILED, self::DUPLICATE,
    ];

    /** Label and badge colour shown in the list. */
    public const STATUS_LABELS = [
        self::UPLOADED => ['Waiting', 'bg-slate-100 text-slate-700'],
        self::PROCESSING => ['Reading', 'bg-brand-50 text-brand-700'],
        self::MATCHING => ['Matching', 'bg-brand-50 text-brand-700'],
        self::EXTRACTED => ['Needs review', 'bg-amber-50 text-amber-700'],
        self::CONFIRMED => ['Saved', 'bg-green-50 text-green-700'],
        self::FAILED => ['Failed', 'bg-red-50 text-red-700'],
        self::DUPLICATE => ['Duplicate', 'bg-red-50 text-red-700'],
    ];

    protected $fillable = [
        'user_id', 'original_name', 'file_path', 'mime_type', 'file_size', 'status',
        'extracted_data', 'mapped_data', 'final_data', 'profile_id', 'error', 'attempts', 'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'extracted_data' => 'array',
            'mapped_data' => 'array',
            'final_data' => 'array',
            'processed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    /**
     * True once the agent has stopped working on the file, either
     * because it is ready for review or because something went wrong.
     */
    public function isDone(): bool
    {
        return ! in_array($this->status, [self::UPLOADED, self::PROCESSING, self::MATCHING], true);
    }

    public function canBeViewedBy(User $user): bool
    {
        return $user->role === 'admin' || $this->user_id === $user->id;
    }
}

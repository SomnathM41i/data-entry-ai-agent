<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataEntryJob extends Model
{
    public const UPLOADED = 'uploaded';
    public const PROCESSING = 'processing';
    public const EXTRACTED = 'extracted';
    public const CONFIRMED = 'confirmed';
    public const FAILED = 'failed';
    public const DUPLICATE = 'duplicate';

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

    public function isFinished(): bool
    {
        return in_array($this->status, [self::CONFIRMED, self::FAILED], true);
    }
}

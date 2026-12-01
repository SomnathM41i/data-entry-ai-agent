<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DataEntryJob extends Model
{
    public const UPLOADED = 'uploaded';
    public const PROCESSING = 'processing';
    public const MATCHING = 'matching';
    public const EXTRACTED = 'extracted';
    public const CONFIRMED = 'confirmed';
    public const FAILED = 'failed';
    public const DUPLICATE = 'duplicate';
    // An upload that held several biodatas; each person is a child entry
    public const SPLIT = 'split';

    public const STATUSES = [
        self::UPLOADED, self::PROCESSING, self::MATCHING, self::EXTRACTED,
        self::CONFIRMED, self::FAILED, self::DUPLICATE, self::SPLIT,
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
        self::SPLIT => ['Several people', 'bg-violet-50 text-violet-700'],
    ];

    public const SOURCE_UPLOAD = 'upload';
    public const SOURCE_CLAUDE = 'claude';

    protected $attributes = [
        'source' => self::SOURCE_UPLOAD,
    ];

    protected $fillable = [
        'user_id', 'parent_id', 'source', 'person_label', 'original_name', 'file_path', 'mime_type', 'file_size', 'file_hash', 'status',
        'extracted_data', 'mapped_data', 'final_data', 'profile_id', 'error', 'input_tokens', 'output_tokens', 'model', 'cost_usd', 'reused', 'attempts', 'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'extracted_data' => 'array',
            'mapped_data' => 'array',
            'final_data' => 'array',
            'processed_at' => 'datetime',
            'reused' => 'boolean',
        ];
    }

    /**
     * Cost of one AI call in USD, or null if we have no price for the model.
     */
    public static function priceOf(string $model, int $inputTokens, int $outputTokens): ?float
    {
        $prices = config("agent.prices.$model");

        return $prices ? round(($inputTokens * $prices[0] + $outputTokens * $prices[1]) / 1_000_000, 5) : null;
    }

    /**
     * "$0.0123 (≈ ₹1.05)" for display.
     */
    public static function formatCost(?float $usd): string
    {
        if ($usd === null) {
            return '—';
        }

        return '$' . number_format($usd, $usd < 1 ? 4 : 2)
            . ' (≈ ₹' . number_format($usd * config('agent.usd_to_inr'), 2) . ')';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('id');
    }

    /**
     * Everyone the AI read from this file. A single-person upload stores
     * the person directly; a split upload stores ['people' => [...]].
     */
    public function people(): array
    {
        $data = $this->extracted_data ?? [];

        return isset($data['people']) ? $data['people'] : ($data ? [$data] : []);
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

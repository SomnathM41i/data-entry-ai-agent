<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Profile extends Model
{
    protected $fillable = [
        'first_name', 'middle_name', 'last_name', 'gender', 'dob', 'mobile', 'email',
        'religion', 'caste', 'marital_status', 'height_cm', 'education', 'occupation',
        'income', 'city', 'district', 'state', 'details', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'dob' => 'date',
            'details' => 'array',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function fullName(): string
    {
        return trim(implode(' ', array_filter([$this->first_name, $this->middle_name, $this->last_name])));
    }
}

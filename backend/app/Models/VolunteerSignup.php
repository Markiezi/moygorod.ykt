<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VolunteerSignup extends Model
{
    protected $fillable = [
        'name', 'email', 'message', 'district_id', 'status', 'reviewer_id', 'reviewed_at', 'moderation_note',
        'user_id', 'activity', 'age', 'data_consent_at',
    ];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime', 'data_consent_at' => 'datetime', 'age' => 'integer'];
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

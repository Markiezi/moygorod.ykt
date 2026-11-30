<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ballot extends Model
{
    protected $fillable = ['user_id', 'initiative_id', 'choice'];

    public function initiative(): BelongsTo
    {
        return $this->belongsTo(Initiative::class);
    }
}

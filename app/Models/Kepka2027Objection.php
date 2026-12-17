<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kepka2027Objection extends Model
{
    protected $table = 'kepka_2027_objections';

    protected $fillable = [
        'officer_id',
        'user_id',
        'proposed_flag',
        'proposed_offered',
        'proposed_reserve',
        'reason',
    ];

    protected $casts = [
        'proposed_offered' => 'boolean',
        'proposed_reserve' => 'boolean',
    ];

    public function officer(): BelongsTo
    {
        return $this->belongsTo(Officer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

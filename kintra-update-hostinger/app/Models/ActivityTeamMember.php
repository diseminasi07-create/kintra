<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityTeamMember extends Model
{
    use HasFactory;

    protected $fillable = [
        'activity_team_id',
        'ppl_officer_id',
        'member_role',
    ];

    public function team(): BelongsTo
    {
        return $this->belongsTo(ActivityTeam::class, 'activity_team_id');
    }

    public function ppl(): BelongsTo
    {
        return $this->belongsTo(Officer::class, 'ppl_officer_id');
    }
}

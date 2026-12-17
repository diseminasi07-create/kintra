<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ActivityTeam extends Model
{
    use HasFactory;

    protected $fillable = [
        'activity_id',
        'district',
        'team_name',
        'pml_officer_id',
    ];

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function pml(): BelongsTo
    {
        return $this->belongsTo(Officer::class, 'pml_officer_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(ActivityTeamMember::class);
    }
}

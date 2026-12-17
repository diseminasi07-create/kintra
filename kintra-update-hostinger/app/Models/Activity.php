<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Activity extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'year',
        'start_date',
        'end_date',
        'is_active',
        'has_processing',
        'processing_supervisor_officer_id',
        'show_scores_to_mitra',
        'organik_weight',
        'team_weight',
        'description',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'has_processing' => 'boolean',
        'show_scores_to_mitra' => 'boolean',
        'year' => 'integer',
        'organik_weight' => 'integer',
        'team_weight' => 'integer',
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function teams(): HasMany
    {
        return $this->hasMany(ActivityTeam::class);
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class);
    }

    public function processingOfficers(): HasMany
    {
        return $this->hasMany(ActivityProcessingOfficer::class)->where('role_label', '!=', 'Penanggung Jawab Pengolahan');
    }

    public function processingSupervisors(): HasMany
    {
        return $this->hasMany(ActivityProcessingOfficer::class)->where('role_label', 'Penanggung Jawab Pengolahan');
    }

    public function processingSupervisor()
    {
        return $this->belongsTo(Officer::class, 'processing_supervisor_officer_id');
    }
}

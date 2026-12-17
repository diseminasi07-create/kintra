<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'nip',
        'role',
        'position',
        'password',
        'api_token',
        'phone',
        'district',
        'village',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'api_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function officer(): HasOne
    {
        return $this->hasOne(Officer::class);
    }

    public function isStrictAdmin(): bool
    {
        return in_array($this->role, ['admin', 'organik']);
    }

    public function isOrganik(): bool
    {
        return in_array($this->role, ['admin', 'organik']);
    }

    public function isViewer(): bool
    {
        return $this->role === 'viewer';
    }

    /**
     * Akses ke panel Admin/Monitoring (Admin, Organik BPS, Viewer).
     */
    public function isAdmin(): bool
    {
        return in_array($this->role, ['admin', 'organik', 'viewer']);
    }

    public function canManageMasterData(): bool
    {
        return in_array($this->role, ['admin', 'organik']);
    }

    public function canManageOperationalData(): bool
    {
        return in_array($this->role, ['admin', 'organik']);
    }

    public function canEvaluateOrganik(): bool
    {
        return in_array($this->role, ['admin', 'organik']);
    }

    public function canUnlockFinalEvaluation(): bool
    {
        return in_array($this->role, ['admin', 'organik']);
    }

    public function isMitra(): bool
    {
        return $this->role === 'mitra';
    }

    public function getRoleLabelAttribute(): string
    {
        return match ($this->role) {
            'admin' => 'Administrator BPS',
            'organik' => 'Pengawas / Organik BPS',
            'viewer' => 'Viewer (Monitoring)',
            'mitra' => 'Mitra Statistik',
            default => ucfirst((string) $this->role),
        };
    }
}

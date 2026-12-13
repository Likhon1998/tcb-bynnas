<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'role_id',
        'location_id',
        'name',
        'email',
        'password',
        'is_active',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return (bool) $this->role?->hasPermission($permission);
    }

    public function isSuperAdmin(): bool
    {
        return in_array($this->role?->slug, ['super-admin', 'owner'], true);
    }

    public function canApproveChalan(): bool
    {
        return $this->isSuperAdmin();
    }

    public function canAccessLocation(?int $locationId): bool
    {
        return \App\Support\LocationAccess::canAccess($this, $locationId);
    }

    /**
     * @return \Illuminate\Support\Collection<int, \App\Models\Location>
     */
    public function accessibleLocations()
    {
        return \App\Support\LocationAccess::accessibleLocations($this);
    }
}

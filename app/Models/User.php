<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\UserRoles;

class User extends Authenticatable
{
    use HasFactory, HasApiTokens, Notifiable, HasRoles, SoftDeletes;

    protected $table = 'users';
    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'tenant_id',
        'subscription_id',
        'name',
        'email',
        'username',
        'phone_number',
        'email_verified_at',
        'password',
        'is_active',
        'status',
        'coordinates',
        'otp',
        'otp_expires_at'
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_active'         => 'boolean',
        'status'            => 'string',
        'deleted_at'        => 'datetime',
    ];

    protected $dates = ['deleted_at'];

    /**
     * Get the tenant this user belongs to.
     */
    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Get the subscription this user is associated with.
     */
    public function subscription()
    {
        return $this->belongsTo(Subscription::class);
    }

    /**
     * Get geolocation logs for the user.
     */
    public function geolocation()
    {
        return $this->hasMany(UserGeolocation::class);
    }

    /**
     * Get all tenants associated with the user (Multi-Tenancy).
     */
    public function tenants()
    {
        return $this->belongsToMany(Tenant::class, 'tenant_user', 'user_id', 'tenant_id')
            ->withTimestamps()
            ->withPivot('deleted_at');
    }

    /**
     * Get all tenant-scoped roles (custom).
     */
    public function tenantRoles()
    {
        return $this->hasMany(UserRoles::class, 'model_id');
    }

    /**
     * Check if user has a specific role in a given tenant.
     */
    public function hasRoleInTenant(string $roleName, string $tenantUuid): bool
    {
        return UserRoles::where('model_id', $this->id)
            ->where('tenant_uuid', $tenantUuid)
            ->whereHas('role', function ($q) use ($roleName) {
                $q->where('name', $roleName);
            })
            ->exists();
    }
}

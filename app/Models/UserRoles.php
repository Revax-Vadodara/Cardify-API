<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class UserRoles extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'user_roles';
    public $incrementing = false;
    protected $primaryKey = 'id';
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'user_uuid',
        'role_uuid',
        'tenant_uuid',
    ];

    protected $dates = ['deleted_at'];

    /**
     * Get the user associated with the role.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_uuid', 'id');
    }

    /**
     * Get the tenant associated with the role.
     */
    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_uuid', 'id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Str;

class UserRoles extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'model_has_roles';
    public $incrementing = false;
    public $timestamps = true;
    protected $primaryKey = 'id';
    protected $keyType = 'string';

    protected $fillable = [
        'model_id',      // User ID (pivot)
        'role_id',       // Role ID (pivot)
        'tenant_uuid',   // Tenant context
        'model_type',    // Always User::class
    ];

    protected $dates = [
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    /**
     * Use a composite key (model_id, role_id, tenant_uuid, model_type)
     * for updates/deletes.
     */
    protected function setKeysForSaveQuery($query)
    {
        return $query
            ->where('model_id', $this->model_id)
            ->where('role_id', $this->role_id)
            ->where('tenant_uuid', $this->tenant_uuid)
            ->where('model_type', $this->model_type ?? User::class);
    }

    protected static function booted()
    {
        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = (string) Str::uuid();
            }

            if (empty($model->model_type)) {
                $model->model_type = User::class;
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'model_id');
    }

    public function role()
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_uuid');
    }
}

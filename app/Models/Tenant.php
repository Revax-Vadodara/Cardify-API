<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @OA\Schema(
 *     schema="Tenant",
 *     title="Tenant",
 *     description="Tenant model schema",
 *     @OA\Property(property="id", type="string", format="uuid", example="550e8400-e29b-41d4-a716-446655440000"),
 *     @OA\Property(property="name", type="string", example="Acme Corporation"),
 *     @OA\Property(property="domain", type="string", nullable=true, example="acme.com"),
 *     @OA\Property(property="created_at", type="string", format="date-time", example="2025-03-14T12:00:00Z"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", example="2025-03-14T12:00:00Z"),
 *     @OA\Property(property="deleted_at", type="string", format="date-time", nullable=true, example=null)
 * )
 */
class Tenant extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'tenants';
    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'name',
        'domain',
    ];

    protected $dates = ['deleted_at'];

    protected $casts = [
        'deleted_at' => 'datetime',
    ];

    /**
     * Get all users belonging to the tenant.
     */
    public function users()
    {
        return $this->hasMany(User::class, 'tenant_id', 'id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @OA\Schema(
 *     schema="Plan",
 *     title="Plan",
 *     description="Plan model schema",
 *     @OA\Property(property="id", type="string", format="uuid", example="550e8400-e29b-41d4-a716-446655440000"),
 *     @OA\Property(property="name", type="string", example="Premium Plan"),
 *     @OA\Property(property="price", type="number", format="decimal", example=49.99),
 *     @OA\Property(property="duration_days", type="integer", example=30, description="Subscription duration in days"),
 *     @OA\Property(property="features", type="object", description="Feature metadata stored as JSON"),
 *     @OA\Property(property="api_access", type="boolean", example=true, description="Indicates if API access is allowed"),
 *     @OA\Property(property="api_rate_limit", type="integer", nullable=true, example=1000, description="API call rate limit per day"),
 *     @OA\Property(property="created_at", type="string", format="date-time", example="2025-03-14T12:00:00Z"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", example="2025-03-14T12:00:00Z"),
 *     @OA\Property(property="deleted_at", type="string", format="date-time", nullable=true, example=null)
 * )
 */
class Plan extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'plans';
    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'name',
        'price',
        'duration_days',
        'features',
        'api_access',
        'api_rate_limit'
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'features' => 'array', // Treats DB JSON as associative array
        'api_access' => 'boolean',
        'api_rate_limit' => 'integer',
        'created_at' => 'datetime:c',
        'updated_at' => 'datetime:c',
        'deleted_at' => 'datetime:c',
    ];

    protected $dates = ['deleted_at'];

    /**
     * Many-to-Many relationship: Plan has many Features.
     */
    public function features()
    {
        return $this->belongsToMany(Feature::class, 'plan_features', 'plan_id', 'feature_id')
            ->withTimestamps();
    }

    /**
     * Direct relationship to pivot records for detailed access.
     */
    public function planFeatures()
    {
        return $this->hasMany(PlanFeature::class, 'plan_id', 'id');
    }

    /**
     * One-to-Many: Plan has many subscriptions.
     */
    public function subscriptions()
    {
        return $this->hasMany(Subscription::class, 'plan_id', 'id');
    }
}

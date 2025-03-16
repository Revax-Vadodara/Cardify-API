<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @OA\Schema(
 *     schema="Payment",
 *     title="Payment",
 *     description="Payment model schema",
 *     @OA\Property(property="id", type="string", format="uuid", example="550e8400-e29b-41d4-a716-446655440000"),
 *     @OA\Property(property="user_id", type="string", format="uuid", example="123e4567-e89b-12d3-a456-426614174000"),
 *     @OA\Property(property="tenant_id", type="string", format="uuid", example="c5c4f660-2a9d-11ec-8d3d-0242ac130003"),
 *     @OA\Property(property="subscription_id", type="string", format="uuid", nullable=true, example="99a2f850-30b4-11ec-b57c-0242ac130002"),
 *     @OA\Property(property="transaction_reference", type="string", example="txn_1234567890abcdef"),
 *     @OA\Property(property="amount", type="number", format="decimal", example=99.99),
 *     @OA\Property(property="currency", type="string", example="USD"),
 *     @OA\Property(property="payment_method", type="string", example="credit_card"),
 *     @OA\Property(property="status", type="string", example="successful"),
 *     @OA\Property(property="transaction_date", type="string", format="date-time", example="2025-03-14T12:00:00Z"),
 *     @OA\Property(property="created_at", type="string", format="date-time", example="2025-03-14T12:00:00Z"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", example="2025-03-14T12:00:00Z"),
 *     @OA\Property(property="deleted_at", type="string", format="date-time", nullable=true, example=null)
 * )
 */
class Payment extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'payments';
    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'user_id',
        'tenant_id',
        'subscription_id',
        'transaction_reference',
        'amount',
        'currency',
        'payment_method',
        'status',
        'transaction_date'
    ];

    protected $casts = [
        'transaction_date' => 'datetime',
        'created_at'       => 'datetime',
        'updated_at'       => 'datetime',
        'deleted_at'       => 'datetime',
    ];

    protected $dates = ['deleted_at'];
     public function user()
     {
         return $this->belongsTo(User::class, 'user_id', 'id');
     }
}

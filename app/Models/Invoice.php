<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @OA\Schema(
 *     schema="Invoice",
 *     title="Invoice",
 *     description="Invoice model schema",
 *     @OA\Property(property="id", type="string", format="uuid", example="550e8400-e29b-41d4-a716-446655440000"),
 *     @OA\Property(property="user_id", type="string", format="uuid", example="550e8400-e29b-41d4-a716-446655440001"),
 *     @OA\Property(property="tenant_id", type="string", format="uuid", example="550e8400-e29b-41d4-a716-446655440002"),
 *     @OA\Property(property="payment_id", type="string", format="uuid", example="550e8400-e29b-41d4-a716-446655440003"),
 *     @OA\Property(property="subscription_id", type="string", format="uuid", example="550e8400-e29b-41d4-a716-446655440004"),
 *     @OA\Property(property="invoice_number", type="string", example="INV12345"),
 *     @OA\Property(property="amount", type="number", format="float", example=150.75),
 *     @OA\Property(property="currency", type="string", example="USD"),
 *     @OA\Property(property="due_date", type="string", format="date", example="2025-05-01"),
 *     @OA\Property(property="issued_date", type="string", format="date-time", example="2025-04-01T15:30:00Z"),
 *     @OA\Property(property="status", type="string", example="unpaid")
 * )
 */
class Invoice extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'invoices';
    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'user_id',
        'tenant_id',
        'payment_id',
        'subscription_id',
        'invoice_number',
        'amount',
        'currency',
        'due_date',
        'issued_date',
        'status'
    ];

    protected $casts = [
        'due_date'    => 'date',
        'issued_date' => 'datetime',
        'created_at'  => 'datetime',
        'updated_at'  => 'datetime',
        'deleted_at'  => 'datetime',
    ];

    protected $dates = ['deleted_at', 'due_date', 'issued_date'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class, 'payment_id', 'id');
    }

    public function subscription()
    {
        return $this->belongsTo(Subscription::class, 'subscription_id', 'id');
    }
}

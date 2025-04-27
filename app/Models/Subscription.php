<?php

namespace App\Models;

use App\Enums\SubscriptionStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Subscription extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'subscriptions';
    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'status',
        'start_date',
        'end_date',
        'renewal_date',
        'payment_method',
        'payment_id',
        'auto_renew',
        'user_id',
        'plan_id',
        'tenant_id'
    ];

    protected $attributes = [
        'auto_renew' => true,
    ];

    protected $casts = [
        'status' => SubscriptionStatus::class,
        'start_date'    => 'date',
        'end_date'      => 'date',
        'renewal_date'  => 'date',
        'created_at'    => 'datetime',
        'updated_at'    => 'datetime',
        'deleted_at'    => 'datetime',
        'auto_renew'    => 'boolean',
    ];

    protected $dates = ['start_date', 'end_date', 'renewal_date', 'deleted_at'];

    /**
     * The user who owns this subscription.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /**
     * The plan associated with this subscription.
     */
    public function plan()
    {
        return $this->belongsTo(Plan::class, 'plan_id', 'id');
    }

    /**
     * The tenant associated with this subscription.
     */
    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id', 'id');
    }

    /**
     * The payment associated with this subscription.
     * (Ensure that the subscriptions table has a 'payment_id' column.)
     */
    public function payment()
    {
        return $this->belongsTo(Payment::class, 'payment_id', 'id');
    }

    public function isActive(): bool
    {
        return $this->status === SubscriptionStatus::ACTIVE;
    }

    public function isPending(): bool
    {
        return $this->status === SubscriptionStatus::PENDING;
    }

    public function isCanceled(): bool
    {
        return $this->status === SubscriptionStatus::CANCELED;
    }

}

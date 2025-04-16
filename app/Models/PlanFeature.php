<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlanFeature extends Model
{
    protected $table = 'plan_features';

    protected $fillable = [
        'plan_id',
        'feature_id',
        'limit',
        'access',
    ];

    protected $casts = [
        'limit' => 'integer',
        'access' => 'string',
        'created_at' => 'datetime:c',
        'updated_at' => 'datetime:c',
    ];

    public $timestamps = true;

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function feature()
    {
        return $this->belongsTo(Feature::class);
    }
}

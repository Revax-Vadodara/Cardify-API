<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class CardVersion extends Model
{
    use SoftDeletes;

    // ─────────────────────────────────────────────────
    protected $table = 'card_versions';
    protected $primaryKey = 'version_id';
    public $incrementing = false;
    protected $keyType = 'string';
    // ─────────────────────────────────────────────────

    protected $fillable = [
        'version_id',
        'card_id',
        'version_number',
        'version_data',
    ];

    protected $casts = [
        'version_number' => 'integer',
        'version_data' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        // auto‐generate UUID
        static::creating(function ($model) {
            if (!$model->{$model->getKeyName()}) {
                $model->{$model->getKeyName()} = (string)Str::uuid();
            }
        });
    }

    /**
     * The card that this version belongs to.
     */
    public function card()
    {
        return $this->belongsTo(DigitalCard::class, 'card_id', 'card_id');
    }
}

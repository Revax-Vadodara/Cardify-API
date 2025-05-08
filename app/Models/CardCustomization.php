<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class CardCustomization extends Model
{
    use SoftDeletes;

    // ─────────────────────────────────────────────────
    protected $table = 'card_customizations';
    protected $primaryKey = 'customization_id';
    public $incrementing = false;
    protected $keyType = 'string';
    // ─────────────────────────────────────────────────

    /** Mass-assignable fields */
    protected $fillable = [
        'customization_id',
        'card_id',
        'font_family',
        'theme_color',
        'logo_url',
        'additional_css',
        'custom_js',
    ];

    /** Attribute casting */
    protected $casts = [
        'additional_css' => 'string',
        'custom_js' => 'string',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /** Auto-generate UUID on create */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($m) {
            if (!$m->{$m->getKeyName()}) {
                $m->{$m->getKeyName()} = (string)Str::uuid();
            }
        });
    }

    /** Belongs to a DigitalCard */
    public function card()
    {
        return $this->belongsTo(DigitalCard::class, 'card_id', 'card_id');
    }

    /** Use customization_id for route-model binding */
    public function getRouteKeyName(): string
    {
        return 'customization_id';
    }
}

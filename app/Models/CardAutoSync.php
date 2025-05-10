<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class CardAutoSync extends Model
{
    use SoftDeletes;

    // ──────────────────────────────────────────────────────────
    // Table & primary key config
    // ──────────────────────────────────────────────────────────
    protected $table        = 'card_autosync';
    protected $primaryKey   = 'sync_id';
    public    $incrementing = false;
    protected $keyType      = 'string';

    // ──────────────────────────────────────────────────────────
    // Mass-assignable & casts
    // ──────────────────────────────────────────────────────────
    protected $fillable = [
        'sync_id',
        'card_id',
        'is_enabled',
        'last_synced',
        'sync_config',
    ];

    protected $casts = [
        'is_enabled'  => 'boolean',
        'last_synced' => 'datetime',
        'sync_config' => 'array',
        'created_at'  => 'datetime',
        'updated_at'  => 'datetime',
        'deleted_at'  => 'datetime',
    ];

    // ──────────────────────────────────────────────────────────
    // Boot: auto-UUID
    // ──────────────────────────────────────────────────────────
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (! $model->{$model->getKeyName()}) {
                $model->{$model->getKeyName()} = (string) Str::uuid();
            }
        });
    }

    // ──────────────────────────────────────────────────────────
    // Relationships
    // ──────────────────────────────────────────────────────────

    /** The card this autosync config belongs to */
    public function card()
    {
        return $this->belongsTo(DigitalCard::class, 'card_id', 'card_id');
    }

    // ──────────────────────────────────────────────────────────
    // Query scopes
    // ──────────────────────────────────────────────────────────

    /** Only enabled autosyncs */
    public function scopeEnabled($query)
    {
        return $query->where('is_enabled', true);
    }

    /** Only disabled autosyncs */
    public function scopeDisabled($query)
    {
        return $query->where('is_enabled', false);
    }

    /** Filter by a specific card */
    public function scopeForCard($query, string $cardId)
    {
        return $query->where('card_id', $cardId);
    }

    // ──────────────────────────────────────────────────────────
    // Helpers
    // ──────────────────────────────────────────────────────────

    /** Enable this autosync */
    public function enable(): bool
    {
        $this->is_enabled = true;
        return $this->save();
    }

    /** Disable this autosync */
    public function disable(): bool
    {
        $this->is_enabled = false;
        return $this->save();
    }

    // ──────────────────────────────────────────────────────────
    // Route-model binding key
    // ──────────────────────────────────────────────────────────

    public function getRouteKeyName(): string
    {
        return 'sync_id';
    }
}

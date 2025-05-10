<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class CardSharing extends Model
{
    use SoftDeletes;

    // ───────────────────────────────────────────────────────────
    // Table & primary key configuration
    // ───────────────────────────────────────────────────────────
    protected $table = 'card_sharing';
    protected $primaryKey = 'sharing_id';
    public $incrementing = false;
    protected $keyType = 'string';

    // ───────────────────────────────────────────────────────────
    // Mass-assignable & casts
    // ───────────────────────────────────────────────────────────
    protected $fillable = [
        'sharing_id',
        'card_id',
        'share_link',
        'shared_via',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    // ───────────────────────────────────────────────────────────
    // Boot: UUID gen on create
    // ───────────────────────────────────────────────────────────
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($m) {
            if (!$m->{$m->getKeyName()}) {
                $m->{$m->getKeyName()} = (string)Str::uuid();
            }
        });
    }

    // ───────────────────────────────────────────────────────────
    // Relationships
    // ───────────────────────────────────────────────────────────

    /** Which card this share belongs to */
    public function card()
    {
        return $this->belongsTo(DigitalCard::class, 'card_id', 'card_id');
    }

    // ───────────────────────────────────────────────────────────
    // Query Scopes
    // ───────────────────────────────────────────────────────────

    /** Only active share links */
    public function scopeActive($q)
    {
        return $q->where('is_active', true);
    }

    /** Only inactive share links */
    public function scopeInactive($q)
    {
        return $q->where('is_active', false);
    }

    /** Filter by a specific card */
    public function scopeForCard($q, string $cardId)
    {
        return $q->where('card_id', $cardId);
    }

    // ───────────────────────────────────────────────────────────
    // Helpers
    // ───────────────────────────────────────────────────────────

    /** Activate this share link */
    public function activate(): bool
    {
        $this->is_active = true;
        return $this->save();
    }

    /** Deactivate this share link */
    public function deactivate(): bool
    {
        $this->is_active = false;
        return $this->save();
    }

    // ───────────────────────────────────────────────────────────
    // Route-model binding by sharing_id
    // ───────────────────────────────────────────────────────────

    public function getRouteKeyName(): string
    {
        return 'sharing_id';
    }
}

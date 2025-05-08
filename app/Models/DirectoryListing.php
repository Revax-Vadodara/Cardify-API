<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class DirectoryListing extends Model
{
    use SoftDeletes;

    // ──────────────────────────────────────────────────────────
    // Table & PK configuration
    // ──────────────────────────────────────────────────────────
    protected $table = 'directory_listings';
    protected $primaryKey = 'listing_id';
    public $incrementing = false;
    protected $keyType = 'string';

    // ──────────────────────────────────────────────────────────
    // Mass-assignable & casts
    // ──────────────────────────────────────────────────────────
    protected $fillable = [
        'listing_id',
        'card_id',
        'display_name',
        'tagline',
        'industry',
        'location',
        'profile_image',
        'is_verified',
        'public',
    ];

    protected $casts = [
        'is_verified' => 'boolean',
        'public' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    // ──────────────────────────────────────────────────────────
    // Boot: auto-UUID, cascade soft-delete/restore of leads
    // ──────────────────────────────────────────────────────────
    protected static function boot()
    {
        parent::boot();

        // Generate UUID on create
        static::creating(function ($m) {
            if (!$m->{$m->getKeyName()}) {
                $m->{$m->getKeyName()} = (string)Str::uuid();
            }
        });

        // When a listing is soft-deleted, also soft-delete its leads
        static::deleting(function ($m) {
            if (!$m->isForceDeleting()) {
                $m->leads()->delete();
            }
        });

        // When a listing is restored, restore its leads too
        static::restoring(function ($m) {
            $m->leads()->withTrashed()->restore();
        });
    }

    // ──────────────────────────────────────────────────────────
    // Relationships
    // ──────────────────────────────────────────────────────────

    /** The digital card this listing belongs to */
    public function card()
    {
        return $this->belongsTo(DigitalCard::class, 'card_id', 'card_id');
    }

    /** Any inbound leads for this listing */
    public function leads()
    {
        return $this->hasMany(Lead::class, 'listing_id', 'listing_id');
    }

    // ──────────────────────────────────────────────────────────
    // Query Scopes
    // ──────────────────────────────────────────────────────────

    /** Only verified listings */
    public function scopeVerified($q)
    {
        return $q->where('is_verified', true);
    }

    /** Only unverified listings */
    public function scopeUnverified($q)
    {
        return $q->where('is_verified', false);
    }

    /** Only public listings */
    public function scopePublic($q)
    {
        return $q->where('public', true);
    }

    /** Only private listings */
    public function scopePrivate($q)
    {
        return $q->where('public', false);
    }

    /** Listings for a given card */
    public function scopeForCard($q, string $cardId)
    {
        return $q->where('card_id', $cardId);
    }

    // ──────────────────────────────────────────────────────────
    // Helpers
    // ──────────────────────────────────────────────────────────

    /** Mark this listing as verified */
    public function markVerified(): bool
    {
        $this->is_verified = true;
        return $this->save();
    }

    /** Mark this listing as unverified */
    public function markUnverified(): bool
    {
        $this->is_verified = false;
        return $this->save();
    }

    /** Publish this listing */
    public function publish(): bool
    {
        $this->public = true;
        return $this->save();
    }

    /** Unpublish this listing */
    public function unpublish(): bool
    {
        $this->public = false;
        return $this->save();
    }

    // ──────────────────────────────────────────────────────────
    // Route-model binding by listing_id
    // ──────────────────────────────────────────────────────────
    public function getRouteKeyName(): string
    {
        return 'listing_id';
    }
}

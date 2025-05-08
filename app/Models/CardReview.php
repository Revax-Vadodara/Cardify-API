<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class CardReview extends Model
{
    use SoftDeletes;

    // ──────────────────────────────────────────────────────────
    // Table & PK configuration
    // ──────────────────────────────────────────────────────────
    protected $table        = 'card_reviews';
    protected $primaryKey   = 'review_id';
    public    $incrementing = false;
    protected $keyType      = 'string';

    // ──────────────────────────────────────────────────────────
    // Mass-assignable & casts
    // ──────────────────────────────────────────────────────────
    protected $fillable = [
        'review_id',
        'card_id',
        'user_id',
        'rating',
        'review_text',
    ];

    protected $casts = [
        'rating'      => 'integer',
        'review_text' => 'string',
        'created_at'  => 'datetime',
        'updated_at'  => 'datetime',
        'deleted_at'  => 'datetime',
    ];

    // ──────────────────────────────────────────────────────────
    // Boot: auto-UUID + cascade on delete/restore
    // ──────────────────────────────────────────────────────────
    protected static function boot()
    {
        parent::boot();

        // generate UUID
        static::creating(function ($m) {
            if (! $m->{$m->getKeyName()}) {
                $m->{$m->getKeyName()} = (string) Str::uuid();
            }
        });

        // no need to cascade from here—DigitalCard already cascades reviews
    }

    // ──────────────────────────────────────────────────────────
    // Relationships
    // ──────────────────────────────────────────────────────────

    /** The card this review belongs to */
    public function card()
    {
        return $this->belongsTo(DigitalCard::class, 'card_id', 'card_id');
    }

    /** The user who wrote this review */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    // ──────────────────────────────────────────────────────────
    // Query Scopes
    // ──────────────────────────────────────────────────────────

    /** Reviews for a given card */
    public function scopeForCard($q, string $cardId)
    {
        return $q->where('card_id', $cardId);
    }

    /** Reviews by a given user */
    public function scopeByUser($q, string $userId)
    {
        return $q->where('user_id', $userId);
    }

    /** Reviews with ⭐️ rating or higher */
    public function scopeMinRating($q, int $min)
    {
        return $q->where('rating', '>=', $min);
    }

    /** Most recent first */
    public function scopeRecent($q)
    {
        return $q->orderBy('created_at', 'desc');
    }

    // ──────────────────────────────────────────────────────────
    // Helpers
    // ──────────────────────────────────────────────────────────

    /** Update the rating */
    public function updateRating(int $newRating): bool
    {
        $this->rating = $newRating;
        return $this->save();
    }

    /** Update the review text */
    public function updateText(string $text): bool
    {
        $this->review_text = $text;
        return $this->save();
    }

    // ──────────────────────────────────────────────────────────
    // Route-model binding
    // ──────────────────────────────────────────────────────────

    public function getRouteKeyName(): string
    {
        return 'review_id';
    }
}

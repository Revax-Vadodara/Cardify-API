<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * @OA\Schema(
 *   schema="DigitalCard",
 *   title="DigitalCard",
 *   description="A user’s digital business card",
 *   @OA\Property(
 *     property="card_id",
 *     type="string",
 *     format="uuid",
 *     example="43590ed8-3785-4356-b3be-f61807cc71dd"
 *   ),
 *   @OA\Property(
 *     property="user_id",
 *     type="string",
 *     format="uuid",
 *     example="8ce7e6a7-395f-46cf-b41a-c79c3a335d1f"
 *   ),
 *   @OA\Property(
 *     property="template_id",
 *     type="string",
 *     format="uuid",
 *     example="ed662a64-6679-47dd-b238-2754665b36e7"
 *   ),
 *   @OA\Property(
 *     property="custom_data",
 *     type="array",
 *     description="Custom JSON payload defined by the user",
 *     @OA\Items(
 *       type="object",
 *       @OA\Property(property="label", type="string", example="LinkedIn"),
 *       @OA\Property(property="value", type="string", example="https://linkedin.com/in/you")
 *     )
 *   ),
 *   @OA\Property(
 *     property="is_reported",
 *     type="boolean",
 *     example=false
 *   ),
 *   @OA\Property(
 *     property="created_at",
 *     type="string",
 *     format="date-time",
 *     example="2025-05-11T13:19:07Z"
 *   ),
 *   @OA\Property(
 *     property="updated_at",
 *     type="string",
 *     format="date-time",
 *     example="2025-05-11T13:19:07Z"
 *   ),
 *   @OA\Property(
 *     property="deleted_at",
 *     type="string",
 *     format="date-time",
 *     nullable=true,
 *     example=null
 *   )
 * )
 */
class DigitalCard extends Model
{
    use SoftDeletes;

    // ────────────────────────────────────────────────────
    // Primary key & table config
    // ────────────────────────────────────────────────────
    protected $table        = 'digital_cards';
    protected $primaryKey   = 'card_id';
    public    $incrementing = false;
    protected $keyType      = 'string';

    // ────────────────────────────────────────────────────
    // Mass-assignable & casts
    // ────────────────────────────────────────────────────
    protected $fillable = [
        'card_id',
        'user_id',
        'template_id',
        'custom_data',
        'is_reported',
    ];

    protected $casts = [
        'custom_data' => 'array',
        'is_reported' => 'boolean',
        'created_at'  => 'datetime',
        'updated_at'  => 'datetime',
        'deleted_at'  => 'datetime',
    ];

    // ────────────────────────────────────────────────────
    // Boot method: UUID on create, cascade soft-delete/restore
    // ────────────────────────────────────────────────────
    protected static function boot()
    {
        parent::boot();

        // auto-generate UUID if not set
        static::creating(function ($m) {
            if (empty($m->{$m->getKeyName()})) {
                $m->{$m->getKeyName()} = (string) Str::uuid();
            }
        });

        // cascade soft-delete
        static::deleting(function ($m) {
            if (! $m->isForceDeleting()) {
                $m->websites()->delete();
                $m->directoryListings()->delete();
                $m->cardSharing()->delete();
                $m->cardVersions()->delete();
                $m->cardReviews()->delete();
                $m->cardAutosync()->delete();
                $m->cardsAnalytics()->delete();
            }
        });

        // cascade restore
        static::restoring(function ($m) {
            $m->websites()->withTrashed()->restore();
            $m->directoryListings()->withTrashed()->restore();
            $m->cardSharing()->withTrashed()->restore();
            $m->cardVersions()->withTrashed()->restore();
            $m->cardReviews()->withTrashed()->restore();
            $m->cardAutosync()->withTrashed()->restore();
            $m->cardsAnalytics()->withTrashed()->restore();
        });
    }

    // ────────────────────────────────────────────────────
    // Relationships
    // ────────────────────────────────────────────────────

    /** Owner */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /** Which template this card uses */
    public function template()
    {
        return $this->belongsTo(Template::class, 'template_id', 'template_id');
    }

    /** Any custom websites */
    public function websites()
    {
        return $this->hasMany(Website::class, 'card_id', 'card_id');
    }

    public function mediaAssets()
    {
        return $this->hasMany(MediaAsset::class, 'card_id','card_id');
    }

    /** Directory / listings */
    public function directoryListings()
    {
        return $this->hasMany(DirectoryListing::class, 'card_id', 'card_id');
    }

    /** Shared-via links */
    public function cardSharing()
    {
        return $this->hasMany(CardSharing::class, 'card_id', 'card_id');
    }

    /** Version history */
    public function cardVersions()
    {
        return $this->hasMany(CardVersion::class, 'card_id', 'card_id');
    }

    /** User reviews */
    public function cardReviews()
    {
        return $this->hasMany(CardReview::class, 'card_id', 'card_id');
    }

    /** Auto-sync configs */
    public function cardAutosync()
    {
        return $this->hasMany(CardAutosync::class, 'card_id', 'card_id');
    }

    /** Analytics metrics */
    public function cardsAnalytics()
    {
        return $this->hasMany(CardsAnalytics::class, 'card_id', 'card_id');
    }

    // ────────────────────────────────────────────────────
    // Query scopes
    // ────────────────────────────────────────────────────

    /** Only my cards */
    public function scopeOwnedBy($q, $userId)
    {
        return $q->where('user_id', $userId);
    }

    /** Only reported cards */
    public function scopeReported($q)
    {
        return $q->where('is_reported', true);
    }

    /** Only cards not reported */
    public function scopeNotReported($q)
    {
        return $q->where('is_reported', false);
    }

    // ────────────────────────────────────────────────────
    // Helper methods
    // ────────────────────────────────────────────────────

    /** Mark reported */
    public function markAsReported(): bool
    {
        $this->is_reported = true;
        return $this->save();
    }

    /** Clear report flag */
    public function clearReport(): bool
    {
        $this->is_reported = false;
        return $this->save();
    }

    // ────────────────────────────────────────────────────
    // Override route-model binding to use card_id
    // ────────────────────────────────────────────────────

    public function getRouteKeyName()
    {
        return 'card_id';
    }
}

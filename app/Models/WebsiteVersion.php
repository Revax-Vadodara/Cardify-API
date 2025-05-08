<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class WebsiteVersion extends Model
{
    use SoftDeletes;

    // ──────────────────────────────────────────────────────────
    // Table & primary key configuration
    // ──────────────────────────────────────────────────────────
    protected $table        = 'website_versions';
    protected $primaryKey   = 'version_id';
    public    $incrementing = false;
    protected $keyType      = 'string';

    // ──────────────────────────────────────────────────────────
    // Mass‐assignable attributes & casts
    // ──────────────────────────────────────────────────────────
    protected $fillable = [
        'version_id',
        'website_id',
        'version_number',
        'version_data',
    ];

    protected $casts = [
        'version_number' => 'integer',
        'version_data'   => 'array',
        'created_at'     => 'datetime',
        'updated_at'     => 'datetime',
        'deleted_at'     => 'datetime',
    ];

    // ──────────────────────────────────────────────────────────
    // Boot: auto‐UUID on create
    // ──────────────────────────────────────────────────────────
    protected static function boot()
    {
        parent::boot();

        // Auto‐generate UUID
        static::creating(function ($model) {
            if (! $model->{$model->getKeyName()}) {
                $model->{$model->getKeyName()} = (string) Str::uuid();
            }
        });
    }

    // ──────────────────────────────────────────────────────────
    // Relationships
    // ──────────────────────────────────────────────────────────

    /**
     * The website that this version belongs to.
     */
    public function website()
    {
        return $this->belongsTo(Website::class, 'website_id', 'website_id');
    }

    // ──────────────────────────────────────────────────────────
    // Query Scopes
    // ──────────────────────────────────────────────────────────

    /**
     * Only versions for a given website.
     */
    public function scopeForWebsite($query, string $websiteId)
    {
        return $query->where('website_id', $websiteId);
    }

    /**
     * Only the nth version.
     */
    public function scopeOfNumber($query, int $number)
    {
        return $query->where('version_number', $number);
    }

    /**
     * Order by newest versions first.
     */
    public function scopeRecent($query)
    {
        return $query->orderBy('version_number', 'desc');
    }

    // ──────────────────────────────────────────────────────────
    // Helper Methods
    // ──────────────────────────────────────────────────────────

    /**
     * Create a new version for a website, bumping the version_number automatically.
     *
     * @param  string  $websiteId
     * @param  array   $data           // version_data payload
     * @return static
     */
    public static function createNext(string $websiteId, array $data): self
    {
        $latest = static::forWebsite($websiteId)->orderBy('version_number', 'desc')->first();
        $nextNumber = $latest ? $latest->version_number + 1 : 1;

        return static::create([
            'version_id'     => (string) Str::uuid(),
            'website_id'     => $websiteId,
            'version_number' => $nextNumber,
            'version_data'   => $data,
        ]);
    }

    // ──────────────────────────────────────────────────────────
    // Route‐model binding by version_id
    // ──────────────────────────────────────────────────────────

    /**
     * Use the UUID column for implicit route‐model binding.
     */
    public function getRouteKeyName(): string
    {
        return 'version_id';
    }
}

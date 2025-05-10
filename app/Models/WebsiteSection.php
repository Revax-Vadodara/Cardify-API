<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class WebsiteSection extends Model
{
    use SoftDeletes;

    // ──────────────────────────────────────────────────────────
    // Table & primary key configuration
    // ──────────────────────────────────────────────────────────
    protected $table        = 'website_sections';
    protected $primaryKey   = 'section_id';
    public    $incrementing = false;
    protected $keyType      = 'string';

    // ──────────────────────────────────────────────────────────
    // Mass‐assignable & casts
    // ──────────────────────────────────────────────────────────
    protected $fillable = [
        'section_id',
        'website_id',
        'section_type',
        'position',
        'content',
    ];

    protected $casts = [
        'section_type' => 'string',
        'position'     => 'integer',
        'content'      => 'array',
        'created_at'   => 'datetime',
        'updated_at'   => 'datetime',
        'deleted_at'   => 'datetime',
    ];

    // ──────────────────────────────────────────────────────────
    // Boot: auto‐UUID on create
    // ──────────────────────────────────────────────────────────
    protected static function boot()
    {
        parent::boot();

        // Auto‐generate section_id
        static::creating(function ($model) {
            if (! $model->{$model->getKeyName()}) {
                $model->{$model->getKeyName()} = (string) Str::uuid();
            }
        });
    }

    // ──────────────────────────────────────────────────────────
    // Relationships
    // ──────────────────────────────────────────────────────────

    /** The website this section belongs to */
    public function website()
    {
        return $this->belongsTo(Website::class, 'website_id', 'website_id');
    }

    // ──────────────────────────────────────────────────────────
    // Query Scopes
    // ──────────────────────────────────────────────────────────

    /** Only sections for a given website */
    public function scopeForWebsite($q, string $websiteId)
    {
        return $q->where('website_id', $websiteId);
    }

    /** Only sections of a certain type */
    public function scopeOfType($q, string $type)
    {
        return $q->where('section_type', $type);
    }

    /** Order by position ascending */
    public function scopeOrdered($q)
    {
        return $q->orderBy('position', 'asc');
    }

    // ──────────────────────────────────────────────────────────
    // Helper Methods
    // ──────────────────────────────────────────────────────────

    /**
     * Move this section to a new position.
     * Note: you should adjust other sections' positions accordingly in your service layer.
     */
    public function moveTo(int $newPosition): bool
    {
        $this->position = $newPosition;
        return $this->save();
    }

    /**
     * Update the JSON content payload.
     */
    public function updateContent(array $data): bool
    {
        $this->content = $data;
        return $this->save();
    }

    // ──────────────────────────────────────────────────────────
    // Route‐model binding by section_id
    // ──────────────────────────────────────────────────────────

    public function getRouteKeyName(): string
    {
        return 'section_id';
    }
}

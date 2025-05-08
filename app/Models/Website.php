<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Website extends Model
{
    use SoftDeletes;

    // ──────────────────────────────────────────────────────────
    // Table & primary key configuration
    // ──────────────────────────────────────────────────────────
    protected $table        = 'websites';
    protected $primaryKey   = 'website_id';
    public    $incrementing = false;
    protected $keyType      = 'string';

    // ──────────────────────────────────────────────────────────
    // Always enforce SSL on
    // ──────────────────────────────────────────────────────────
    protected $attributes = [
        'ssl_status' => true,
    ];

    // ──────────────────────────────────────────────────────────
    // Mass-assignable attributes (ssl_status is excluded)
    // ──────────────────────────────────────────────────────────
    protected $fillable = [
        'website_id',
        'user_id',
        'card_id',
        'template_id',
        'business_type',
        'layout',
        'subdomain',
        'custom_domain',
        'dns_records',
        'publish_status',
        'seo_meta',
        'social_meta',
    ];

    // ──────────────────────────────────────────────────────────
    // Attribute casting
    // ──────────────────────────────────────────────────────────
    protected $casts = [
        'layout'        => 'array',
        'dns_records'   => 'array',
        'seo_meta'      => 'array',
        'social_meta'   => 'array',
        'ssl_status'    => 'boolean',
        'created_at'    => 'datetime',
        'updated_at'    => 'datetime',
        'deleted_at'    => 'datetime',
    ];

    // ──────────────────────────────────────────────────────────
    // Boot: UUID, enforce SSL, cascade soft-delete/restore
    // ──────────────────────────────────────────────────────────
    protected static function boot()
    {
        parent::boot();

        // Auto-generate UUID on create
        static::creating(function ($model) {
            if (! $model->{$model->getKeyName()}) {
                $model->{$model->getKeyName()} = (string) Str::uuid();
            }
        });

        // Always keep ssl_status = true
        static::saving(function ($model) {
            $model->ssl_status = true;
        });

        // Cascade soft-delete to children
        static::deleting(function ($model) {
            if (! $model->isForceDeleting()) {
                $model->sections()->delete();
                $model->mediaAssets()->delete();
                $model->versions()->delete();
                $model->analytics()->delete();
                $model->schedules()->delete();
            }
        });

        // Cascade restore to children
        static::restoring(function ($model) {
            $model->sections()->withTrashed()->restore();
            $model->mediaAssets()->withTrashed()->restore();
            $model->versions()->withTrashed()->restore();
            $model->analytics()->withTrashed()->restore();
            $model->schedules()->withTrashed()->restore();
        });
    }

    // ──────────────────────────────────────────────────────────
    // Relationships
    // ──────────────────────────────────────────────────────────

    /** Owner (User) */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /** Origin card */
    public function card()
    {
        return $this->belongsTo(DigitalCard::class, 'card_id', 'card_id');
    }

    /** Optional template */
    public function template()
    {
        return $this->belongsTo(Template::class, 'template_id', 'template_id');
    }

    /** Custom page sections */
    public function sections()
    {
        return $this->hasMany(WebsiteSection::class, 'website_id', 'website_id');
    }

    /** Uploaded media assets */
    public function mediaAssets()
    {
        return $this->hasMany(MediaAsset::class, 'website_id', 'website_id');
    }

    /** Version history */
    public function versions()
    {
        return $this->hasMany(WebsiteVersion::class, 'website_id', 'website_id');
    }

    /** Analytics metrics */
    public function analytics()
    {
        return $this->hasMany(WebsiteAnalytics::class, 'website_id', 'website_id');
    }

    /** Meeting schedules */
    public function schedules()
    {
        return $this->hasMany(Schedule::class, 'website_id', 'website_id');
    }

    // ──────────────────────────────────────────────────────────
    // Query Scopes
    // ──────────────────────────────────────────────────────────

    /** Only published sites */
    public function scopePublished($q)
    {
        return $q->where('publish_status', 'published');
    }

    /** Only draft sites */
    public function scopeDraft($q)
    {
        return $q->where('publish_status', 'draft');
    }

    /** SSL-enabled sites (always true) */
    public function scopeSslEnabled($q)
    {
        return $q->where('ssl_status', true);
    }

    /** Sites by a specific user */
    public function scopeForUser($q, string $userId)
    {
        return $q->where('user_id', $userId);
    }

    /** Sites for a given card */
    public function scopeForCard($q, string $cardId)
    {
        return $q->where('card_id', $cardId);
    }

    /** Sites using a particular template */
    public function scopeForTemplate($q, string $templateId)
    {
        return $q->where('template_id', $templateId);
    }

    // ──────────────────────────────────────────────────────────
    // Helper Methods
    // ──────────────────────────────────────────────────────────

    /** Publish the site */
    public function publish(): bool
    {
        $this->publish_status = 'published';
        return $this->save();
    }

    /** Unpublish (set as draft) */
    public function unpublish(): bool
    {
        $this->publish_status = 'draft';
        return $this->save();
    }

    /** Ensure SSL is enabled (idempotent) */
    public function enableSsl(): bool
    {
        if (! $this->ssl_status) {
            $this->ssl_status = true;
            return $this->save();
        }
        return true;
    }

    /** Update DNS records JSON */
    public function updateDns(array $records): bool
    {
        $this->dns_records = $records;
        return $this->save();
    }

    /** Update layout JSON */
    public function updateLayout(array $layout): bool
    {
        $this->layout = $layout;
        return $this->save();
    }

    // ──────────────────────────────────────────────────────────
    // Route-model binding by website_id
    // ──────────────────────────────────────────────────────────
    public function getRouteKeyName(): string
    {
        return 'website_id';
    }
}

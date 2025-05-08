<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class WebsiteAnalytics extends Model
{
    use SoftDeletes;

    // ──────────────────────────────────────────────────────────
    // Table & primary key configuration
    // ──────────────────────────────────────────────────────────
    protected $table        = 'website_analytics';
    protected $primaryKey   = 'analytics_id';
    public    $incrementing = false;
    protected $keyType      = 'string';

    // ──────────────────────────────────────────────────────────
    // Mass‐assignable attributes & casts
    // ──────────────────────────────────────────────────────────
    protected $fillable = [
        'analytics_id',
        'website_id',
        'metric_date',
        'page_views',
        'unique_visitors',
        'cta_clicks',
        'form_submissions',
        'bounce_rate',
        'additional_metrics',
    ];

    protected $casts = [
        'metric_date'        => 'date',
        'page_views'         => 'integer',
        'unique_visitors'    => 'integer',
        'cta_clicks'         => 'integer',
        'form_submissions'   => 'integer',
        'bounce_rate'        => 'decimal:2',
        'additional_metrics' => 'array',
        'created_at'         => 'datetime',
        'updated_at'         => 'datetime',
        'deleted_at'         => 'datetime',
    ];

    // ──────────────────────────────────────────────────────────
    // Boot: auto‐UUID on create
    // ──────────────────────────────────────────────────────────
    protected static function boot()
    {
        parent::boot();

        static::creating(function (self $m) {
            if (! $m->{$m->getKeyName()}) {
                $m->{$m->getKeyName()} = (string) Str::uuid();
            }
        });
    }

    // ──────────────────────────────────────────────────────────
    // Relationship
    // ──────────────────────────────────────────────────────────

    /** The website this analytics row belongs to */
    public function website()
    {
        return $this->belongsTo(Website::class, 'website_id', 'website_id');
    }

    // ──────────────────────────────────────────────────────────
    // Query Scopes
    // ──────────────────────────────────────────────────────────

    /** Analytics for a specific website */
    public function scopeForWebsite($q, string $websiteId)
    {
        return $q->where('website_id', $websiteId);
    }

    /** Analytics for a specific date */
    public function scopeOnDate($q, string $date)
    {
        return $q->where('metric_date', $date);
    }

    /** Analytics between two dates (inclusive) */
    public function scopeBetweenDates($q, string $start, string $end)
    {
        return $q->whereBetween('metric_date', [$start, $end]);
    }

    // ──────────────────────────────────────────────────────────
    // Helper Methods
    // ──────────────────────────────────────────────────────────

    /** Increment page views by $n (default 1) */
    public function incrementPageViews(int $n = 1): static
    {
        $this->increment('page_views', $n);
        return $this;
    }

    /** Increment unique visitors by $n (default 1) */
    public function incrementUniqueVisitors(int $n = 1): static
    {
        $this->increment('unique_visitors', $n);
        return $this;
    }

    /** Increment CTA clicks by $n (default 1) */
    public function incrementCtaClicks(int $n = 1): static
    {
        $this->increment('cta_clicks', $n);
        return $this;
    }

    /** Increment form submissions by $n (default 1) */
    public function incrementFormSubmissions(int $n = 1): static
    {
        $this->increment('form_submissions', $n);
        return $this;
    }

    /** Update bounce rate */
    public function setBounceRate(float $rate): static
    {
        $this->bounce_rate = $rate;
        $this->save();
        return $this;
    }

    /** Set or merge an entry in the additional_metrics JSON */
    public function setAdditionalMetric(string $key, $value): static
    {
        $data = $this->additional_metrics ?? [];
        $data[$key] = $value;
        $this->additional_metrics = $data;
        $this->save();
        return $this;
    }

    // ──────────────────────────────────────────────────────────
    // Route‐model binding by analytics_id
    // ──────────────────────────────────────────────────────────
    public function getRouteKeyName(): string
    {
        return 'analytics_id';
    }
}

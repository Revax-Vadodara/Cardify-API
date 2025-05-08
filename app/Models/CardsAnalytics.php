<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class CardsAnalytics extends Model
{
    use SoftDeletes;

    // ──────────────────────────────────────────────────────────
    // Table & PK configuration
    // ──────────────────────────────────────────────────────────
    protected $table = 'cards_analytics';
    protected $primaryKey = 'analytics_id';
    public $incrementing = false;
    protected $keyType = 'string';

    // ──────────────────────────────────────────────────────────
    // Mass-assignable & casts
    // ──────────────────────────────────────────────────────────
    protected $fillable = [
        'analytics_id',
        'card_id',
        'metric_date',
        'views',
        'unique_views',
        'clicks',
        'qr_scans',
        'additional_metrics',
    ];

    protected $casts = [
        'metric_date' => 'date',
        'views' => 'integer',
        'unique_views' => 'integer',
        'clicks' => 'integer',
        'qr_scans' => 'integer',
        'additional_metrics' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    // ──────────────────────────────────────────────────────────
    // Boot: auto-UUID
    // ──────────────────────────────────────────────────────────
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (!$model->{$model->getKeyName()}) {
                $model->{$model->getKeyName()} = (string)Str::uuid();
            }
        });
    }

    // ──────────────────────────────────────────────────────────
    // Relationships
    // ──────────────────────────────────────────────────────────

    /** The card this analytics row belongs to */
    public function card()
    {
        return $this->belongsTo(DigitalCard::class, 'card_id', 'card_id');
    }

    // ──────────────────────────────────────────────────────────
    // Query Scopes
    // ──────────────────────────────────────────────────────────

    /** Filter by card_id */
    public function scopeForCard($q, string $cardId)
    {
        return $q->where('card_id', $cardId);
    }

    /** Filter for a single date */
    public function scopeOnDate($q, string $date)
    {
        return $q->where('metric_date', $date);
    }

    /** Filter between two dates (inclusive) */
    public function scopeBetweenDates($q, string $start, string $end)
    {
        return $q->whereBetween('metric_date', [$start, $end]);
    }

    // ──────────────────────────────────────────────────────────
    // Metrics Helpers
    // ──────────────────────────────────────────────────────────

    /** Increment views by $n */
    public function incrementViews(int $n = 1): static
    {
        $this->increment('views', $n);
        return $this;
    }

    /** Increment unique_views by $n */
    public function incrementUniqueViews(int $n = 1): static
    {
        $this->increment('unique_views', $n);
        return $this;
    }

    /** Increment clicks by $n */
    public function incrementClicks(int $n = 1): static
    {
        $this->increment('clicks', $n);
        return $this;
    }

    /** Increment qr_scans by $n */
    public function incrementQrScans(int $n = 1): static
    {
        $this->increment('qr_scans', $n);
        return $this;
    }

    /** Add or update an entry in the additional_metrics JSON */
    public function setAdditionalMetric(string $key, $value): static
    {
        $data = $this->additional_metrics ?? [];
        $data[$key] = $value;
        $this->additional_metrics = $data;
        $this->save();
        return $this;
    }

    // ──────────────────────────────────────────────────────────
    // Route-model binding key
    // ──────────────────────────────────────────────────────────

    public function getRouteKeyName(): string
    {
        return 'analytics_id';
    }
}

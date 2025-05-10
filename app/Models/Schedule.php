<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class Schedule extends Model
{
    use SoftDeletes;

    // ──────────────────────────────────────────────────────────
    // Table & primary key configuration
    // ──────────────────────────────────────────────────────────
    protected $table        = 'schedules';
    protected $primaryKey   = 'schedule_id';
    public    $incrementing = false;
    protected $keyType      = 'string';

    // ──────────────────────────────────────────────────────────
    // Default attributes
    // ──────────────────────────────────────────────────────────
    protected $attributes = [
        'status' => 'scheduled',  // default status
    ];

    // ──────────────────────────────────────────────────────────
    // Mass‐assignable & casts
    // ──────────────────────────────────────────────────────────
    protected $fillable = [
        'schedule_id',
        'website_id',
        'user_id',
        'meeting_type',
        'start_time',
        'end_time',
        'external_calendar_sync',
        'status',
    ];

    protected $casts = [
        'start_time'             => 'datetime',
        'end_time'               => 'datetime',
        'external_calendar_sync' => 'array',
        'created_at'             => 'datetime',
        'updated_at'             => 'datetime',
        'deleted_at'             => 'datetime',
    ];

    // ──────────────────────────────────────────────────────────
    // Boot: auto‐UUID, enforce consistency
    // ──────────────────────────────────────────────────────────
    protected static function boot()
    {
        parent::boot();

        // Generate schedule_id if missing
        static::creating(function (self $model) {
            if (! $model->{$model->getKeyName()}) {
                $model->{$model->getKeyName()} = (string) Str::uuid();
            }
        });

        // Ensure start_time ≤ end_time and status normalization
        static::saving(function (self $model) {
            if ($model->start_time->greaterThan($model->end_time)) {
                // swap or throw — here we swap
                [$model->start_time, $model->end_time] = [
                    $model->end_time,
                    $model->start_time,
                ];
            }
            // Normalize status
            $model->status = strtolower($model->status);
        });
    }

    // ──────────────────────────────────────────────────────────
    // Relationships
    // ──────────────────────────────────────────────────────────

    /** The website this schedule belongs to */
    public function website()
    {
        return $this->belongsTo(Website::class, 'website_id', 'website_id');
    }

    /** The user who will host or attend */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    // ──────────────────────────────────────────────────────────
    // Query Scopes
    // ──────────────────────────────────────────────────────────

    /** Filter schedules for a given website */
    public function scopeForWebsite($q, string $websiteId)
    {
        return $q->where('website_id', $websiteId);
    }

    /** Filter schedules for a given user */
    public function scopeForUser($q, string $userId)
    {
        return $q->where('user_id', $userId);
    }

    /** Only upcoming (start_time ≥ now) */
    public function scopeUpcoming($q)
    {
        return $q->where('start_time', '>=', Carbon::now());
    }

    /** Only past (end_time < now) */
    public function scopePast($q)
    {
        return $q->where('end_time', '<', Carbon::now());
    }

    /** Filter by status (e.g. 'scheduled', 'cancelled', 'completed') */
    public function scopeStatus($q, string $status)
    {
        return $q->where('status', strtolower($status));
    }

    // ──────────────────────────────────────────────────────────
    // Helper Methods
    // ──────────────────────────────────────────────────────────

    /** Reschedule to new start & end */
    public function reschedule(Carbon $newStart, Carbon $newEnd): bool
    {
        $this->start_time = $newStart;
        $this->end_time   = $newEnd;
        return $this->save();
    }

    /** Cancel this meeting */
    public function cancel(): bool
    {
        $this->status = 'cancelled';
        return $this->save();
    }

    /** Mark this meeting as completed */
    public function complete(): bool
    {
        $this->status = 'completed';
        return $this->save();
    }

    /** Update external calendar sync config JSON */
    public function updateExternalSync(array $config): bool
    {
        $this->external_calendar_sync = $config;
        return $this->save();
    }

    /** Get meeting duration in minutes */
    public function getDurationInMinutes(): int
    {
        return $this->end_time->diffInMinutes($this->start_time);
    }

    // ──────────────────────────────────────────────────────────
    // Route‐model binding by schedule_id
    // ──────────────────────────────────────────────────────────

    public function getRouteKeyName(): string
    {
        return 'schedule_id';
    }
}

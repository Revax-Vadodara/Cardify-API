<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaAsset extends Model
{
    use SoftDeletes;

    // ──────────────────────────────────────────────────────────
    // Table & primary key configuration
    // ──────────────────────────────────────────────────────────
    protected $table = 'media_assets';
    protected $primaryKey = 'media_id';
    public $incrementing = false;
    protected $keyType = 'string';

    // ──────────────────────────────────────────────────────────
    // Mass‐assignable attributes & casts
    // ──────────────────────────────────────────────────────────
    protected $fillable = [
        'media_id',
        'user_id',
        'website_id',
        'card_id',
        'asset_type',
        'file_path',
        'base64_data',
        'alt_text',
        'caption',
    ];

    protected $casts = [
        'asset_type' => 'string',
        'file_path' => 'string',
        'base64_data' => 'string',
        'alt_text' => 'string',
        'caption' => 'string',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    // ──────────────────────────────────────────────────────────
    // Boot: auto‐UUID on create
    // ──────────────────────────────────────────────────────────
    protected static function boot()
    {
        parent::boot();

        // Generate a UUID if not provided
        static::creating(function ($model) {
            if (!$model->{$model->getKeyName()}) {
                $model->{$model->getKeyName()} = (string)Str::uuid();
            }
        });
    }

    // ──────────────────────────────────────────────────────────
    // Relationships
    // ──────────────────────────────────────────────────────────

    /** Who uploaded this asset */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function card()
    {
        return $this->belongsTo(DigitalCard::class, 'card_id', 'card_id');
    }

    /** The website this asset belongs to */
    public function website()
    {
        return $this->belongsTo(Website::class, 'website_id', 'website_id');
    }

    // ──────────────────────────────────────────────────────────
    // Query Scopes
    // ──────────────────────────────────────────────────────────

    /** Assets of a given type (e.g. 'image', 'video', 'pdf') */
    public function scopeOfType($query, string $type)
    {
        return $query->where('asset_type', $type);
    }

    /** Assets uploaded by a specific user */
    public function scopeForUser($query, string $userId)
    {
        return $query->where('user_id', $userId);
    }

    /** Assets belonging to a specific website */
    public function scopeForWebsite($query, string $websiteId)
    {
        return $query->where('website_id', $websiteId);
    }

    /** Assets stored as base64 (no file_path) */
    public function scopeWithBase64($query)
    {
        return $query->whereNotNull('base64_data');
    }

    /** Assets with an external file path */
    public function scopeWithFile($query)
    {
        return $query->whereNotNull('file_path');
    }

    // ──────────────────────────────────────────────────────────
    // Helper Methods
    // ──────────────────────────────────────────────────────────

    /**
     * Get a fully qualified URL to the stored file (if file_path is set).
     */
    public function getUrl(): ?string
    {
        if ($this->file_path) {
            return Storage::url($this->file_path);
        }
        return null;
    }

    /**
     * Save & clear the base64_data (e.g. after writing to storage).
     *
     * @param string $disk Storage disk name
     * @param string $directory Directory to store under
     * @return bool
     */
    public function persistBase64(string $disk = 'public', string $directory = 'uploads'): bool
    {
        if (empty($this->base64_data)) {
            return false;
        }

        // Decode & store
        $binary = base64_decode($this->base64_data);
        $ext = $this->guessExtension($binary) ?: 'dat';
        $name = $directory . '/' . (string)Str::uuid() . '.' . $ext;
        Storage::disk($disk)->put($name, $binary);

        // Update record
        $this->file_path = $name;
        $this->base64_data = null;
        return $this->save();
    }

    /** Simple MIME‐based extension guess */
    protected function guessExtension($binary): ?string
    {
        if (!function_exists('finfo_open')) {
            return null;
        }
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_buffer($finfo, $binary);
        finfo_close($finfo);

        return match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            'video/mp4' => 'mp4',
            'application/pdf' => 'pdf',
            default => null,
        };
    }

    /** Remove the stored file and clear file_path */
    public function removeFile(string $disk = 'public'): bool
    {
        if ($this->file_path && Storage::disk($disk)->exists($this->file_path)) {
            Storage::disk($disk)->delete($this->file_path);
        }
        $this->file_path = null;
        return $this->save();
    }

    // ──────────────────────────────────────────────────────────
    // Route‐model binding by media_id
    // ──────────────────────────────────────────────────────────
    public function getRouteKeyName(): string
    {
        return 'media_id';
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * @OA\Schema(
 *   schema="Template",
 *   title="Template",
 *   description="Template model schema",
 *   @OA\Property(
 *     property="template_id",
 *     type="string",
 *     format="uuid",
 *     example="550e8400-e29b-41d4-a716-446655440000"
 *   ),
 *   @OA\Property(
 *     property="template_name",
 *     type="string",
 *     example="Modern CV"
 *   ),
 *   @OA\Property(
 *     property="business_type",
 *     type="string",
 *     example="Consulting"
 *   ),
 *   @OA\Property(
 *     property="design",
 *     type="object",
 *     description="Design JSON blob: colors, fonts, layout sections, etc.",
 *     example={
 *       "colors"={
 *         "primary":"#0055AA",
 *         "secondary":"#EEEEEE",
 *         "text":"#222222"
 *       },
 *       "fonts"={
 *         "heading"={"family":"Montserrat","size":"32px"},
 *         "body"   ={"family":"Open Sans"  ,"size":"16px"}
 *       },
 *       "layout"={
 *         {
 *           "id":"hero",
 *           "type":"hero",
 *           "content"={
 *             "title":"John Doe",
 *             "subtitle":"Digital Transformation Consultant"
 *           },
 *           "style"={
 *             "backgroundImage":"https://example.com/hero.jpg",
 *             "textAlign":"center"
 *           }
 *         },
 *         {
 *           "id":"services",
 *           "type":"list",
 *           "content"={"Strategy Workshops","Process Automation","Cloud Migration"},
 *           "style"={
 *             "columns":3,
 *             "iconSet":"check-circle"
 *           }
 *         }
 *       }
 *     }
 *   ),
 *   @OA\Property(
 *     property="template_type",
 *     type="string",
 *     example="one_pager"
 *   ),
 *   @OA\Property(
 *     property="created_at",
 *     type="string",
 *     format="date-time",
 *     example="2025-05-07T21:00:00Z"
 *   ),
 *   @OA\Property(
 *     property="updated_at",
 *     type="string",
 *     format="date-time",
 *     example="2025-05-07T21:00:00Z"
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
class Template extends Model
{
    use SoftDeletes;

    // ──────────────────────────────────────────────────────────
    // Table & primary key configuration
    // ──────────────────────────────────────────────────────────
    protected $table        = 'templates';
    protected $primaryKey   = 'template_id';
    public    $incrementing = false;
    protected $keyType      = 'string';

    // ──────────────────────────────────────────────────────────
    // Mass-assignable & casts
    // ──────────────────────────────────────────────────────────
    protected $fillable = [
        'template_id',
        'template_name',
        'business_type',
        'design',
        'template_type',
    ];

    protected $casts = [
        'design'      => 'array',
        'created_at'  => 'datetime',
        'updated_at'  => 'datetime',
        'deleted_at'  => 'datetime',
    ];

    // ──────────────────────────────────────────────────────────
    // Boot: auto-UUID + cascade soft-delete/restore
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

        // When a template is soft-deleted, soft-delete its dependents
        static::deleting(function ($model) {
            if (! $model->isForceDeleting()) {
                $model->digitalCards()->delete();
                $model->websites()->delete();
            }
        });

        // When a template is restored, restore its dependents
        static::restoring(function ($model) {
            $model->digitalCards()->withTrashed()->restore();
            $model->websites()->withTrashed()->restore();
        });
    }

    // ──────────────────────────────────────────────────────────
    // Relationships
    // ──────────────────────────────────────────────────────────

    /** All cards built from this template */
    public function digitalCards()
    {
        return $this->hasMany(DigitalCard::class, 'template_id', 'template_id');
    }

    /** All websites built from this template */
    public function websites()
    {
        return $this->hasMany(Website::class, 'template_id', 'template_id');
    }

    // ──────────────────────────────────────────────────────────
    // Query Scopes
    // ──────────────────────────────────────────────────────────

    /** Filter by business type */
    public function scopeBusinessType($q, string $type)
    {
        return $q->where('business_type', $type);
    }

    /** Filter by template_type */
    public function scopeOfType($q, string $tplType)
    {
        return $q->where('template_type', $tplType);
    }

    /** Recent first */
    public function scopeRecent($q)
    {
        return $q->orderBy('created_at', 'desc');
    }

    // ──────────────────────────────────────────────────────────
    // Helper Methods
    // ──────────────────────────────────────────────────────────

    /** Quickly update the design JSON */
    public function updateDesign(array $design): bool
    {
        $this->design = $design;
        return $this->save();
    }

    // ──────────────────────────────────────────────────────────
    // Route-model binding by template_id
    // ──────────────────────────────────────────────────────────
    public function getRouteKeyName(): string
    {
        return 'template_id';
    }
}

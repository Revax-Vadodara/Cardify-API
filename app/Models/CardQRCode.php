<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class CardQRCode extends Model
{
    use SoftDeletes;

    // adjust if your table is named differently:
    protected $table        = 'card_qrcodes';
    protected $primaryKey   = 'qrcode_id';
    public    $incrementing = false;
    protected $keyType      = 'string';

    // TODO: fill in your real columns here:
    protected $fillable = [
        'qrcode_id',
        'card_id',
        // 'some_qr_field',
        // ...
    ];

    protected $casts = [
        // 'some_qr_field' => 'string|array|etc',
        'created_at'    => 'datetime',
        'updated_at'    => 'datetime',
        'deleted_at'    => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($m) {
            if (! $m->{$m->getKeyName()}) {
                $m->{$m->getKeyName()} = (string) Str::uuid();
            }
        });
    }

    public function card()
    {
        return $this->belongsTo(DigitalCard::class, 'card_id', 'card_id');
    }
}

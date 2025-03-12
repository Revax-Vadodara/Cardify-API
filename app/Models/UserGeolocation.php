<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserGeolocation extends Model
{
    use HasFactory;

    protected $table = 'user_geolocation';
    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = true;

    protected $fillable = [
        'id',
        'user_id',
        'session_id',
        'event_type',
        'coordinates',
        'latitude',
        'longitude',
        'city',
        'state',
        'country',
        'location_accuracy',
        'created_at',
        'updated_at'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function session()
    {
        return $this->belongsTo(Session::class);
    }
}

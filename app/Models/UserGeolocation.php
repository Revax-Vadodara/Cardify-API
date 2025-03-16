<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class UserGeolocation extends Model
{
    use HasFactory, SoftDeletes;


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
        'latitude',
        'longitude',
        'city',
        'state',
        'country',
        'location_accuracy',
        'created_at',
        'updated_at'
    ];

    protected $casts = [
        'deleted_at' => 'datetime',
    ];

    protected $dates = ['deleted_at'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function session()
    {
        return $this->belongsTo(Session::class);
    }
}

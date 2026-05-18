<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    use HasFactory;

    protected $fillable = ['city','country','street_address'];

    protected $hidden = [
        'created_at', 'updated_at'
    ];

    public function profile(){
        return $this->belongsTo(Profile::class,'location_id');
    }
}

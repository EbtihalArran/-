<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Profile extends Model
{
    use HasFactory;


    protected $fillable = ['user_id', 'first_name', 'last_name', 'gender', 'birthdate', 'location_id', 'image'];

    protected $hidden = [
        'created_at', 'updated_at'
    ];

     public function user(){
        return $this->belongsTo(User::class);
     }


     public function location(){
        return $this->belongsTo(Location::class,'location_id');
     }




}

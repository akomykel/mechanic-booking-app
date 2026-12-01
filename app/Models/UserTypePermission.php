<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserTypePermission extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_type_id', 'permission'];
}

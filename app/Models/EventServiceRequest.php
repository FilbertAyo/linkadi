<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EventServiceRequest extends Model
{
    protected $fillable = [
        'name',
        'phone',
        'email',
        'package_name',
        'ip_address',
    ];
}

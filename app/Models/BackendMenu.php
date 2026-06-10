<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BackendMenu extends Model
{
    protected $table = 'backend_menus';

    protected $fillable = [
        'name',
        'link',
        'icon',
        'parent_id',
        'priority',
        'status'
    ];
}

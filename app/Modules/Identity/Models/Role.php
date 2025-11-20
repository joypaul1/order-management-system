<?php

namespace App\Modules\Identity\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    protected $fillable = ['name', 'slug', 'is_active'];

    public function users()
    {
        return $this->belongsToMany(User::class);
    }
}

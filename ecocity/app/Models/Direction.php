<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Direction extends Model
{
    protected $fillable = ['name', 'description', 'icon', 'placeholder', 'position'];

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }
}

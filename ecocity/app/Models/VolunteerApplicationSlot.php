<?php

namespace App\Models;

use App\Enums\TimeSlot;
use Illuminate\Database\Eloquent\Model;

class VolunteerApplicationSlot extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = null;

    protected $fillable = ['slot'];

    protected function casts(): array
    {
        return ['slot' => TimeSlot::class];
    }
}

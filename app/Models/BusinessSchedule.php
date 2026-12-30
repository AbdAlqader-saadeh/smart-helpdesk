<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Working hours and holidays of one organization, used by SLA deadlines. */
class BusinessSchedule extends Model
{
    protected $fillable = ['timezone', 'days', 'holidays'];

    protected function casts(): array
    {
        return ['days' => 'array', 'holidays' => 'array'];
    }
}

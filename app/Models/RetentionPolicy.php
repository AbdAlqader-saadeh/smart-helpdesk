<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** After how many days closed tickets are permanently deleted (null = never). */
class RetentionPolicy extends Model
{
    protected $fillable = ['closed_ticket_days'];

    protected function casts(): array
    {
        return ['closed_ticket_days' => 'integer'];
    }
}

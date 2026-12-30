<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A change the agent proposed. Nothing happens until a staff member approves it. */
class AiAction extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['arguments' => 'array', 'decided_at' => 'datetime'];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** AI review of a resolved conversation. Staff with analytics permission only. */
class TicketQualityScore extends Model
{
    protected function casts(): array
    {
        return ['clarity' => 'integer', 'tone' => 'integer', 'resolution' => 'integer'];
    }
}

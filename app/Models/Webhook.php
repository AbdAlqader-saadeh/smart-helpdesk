<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Webhook extends Model
{
    public const EVENTS = ['ticket.created', 'ticket.updated', 'ticket.replied'];

    protected $hidden = ['url', 'secret'];

    protected function casts(): array
    {
        return ['url' => 'encrypted', 'secret' => 'encrypted', 'events' => 'array', 'last_sent_at' => 'datetime'];
    }
}

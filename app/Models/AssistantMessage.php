<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssistantMessage extends Model
{
    protected $fillable = ['role', 'content', 'citations'];

    protected function casts(): array
    {
        return ['citations' => 'array'];
    }
}

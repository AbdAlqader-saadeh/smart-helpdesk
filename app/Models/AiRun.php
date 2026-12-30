<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One request to the agent on one ticket. */
class AiRun extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['tools_used' => 'array'];
    }

    public function actions(): HasMany
    {
        return $this->hasMany(AiAction::class)->orderBy('id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A way customers reach one company from outside the app. */
class Channel extends Model
{
    public const TYPES = ['email', 'telegram', 'whatsapp', 'widget'];

    protected $hidden = ['token_hash', 'credentials'];

    protected function casts(): array
    {
        return ['credentials' => 'encrypted:array'];
    }

    public static function findByToken(string $token): ?self
    {
        return static::where('token_hash', hash('sha256', $token))->first();
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}

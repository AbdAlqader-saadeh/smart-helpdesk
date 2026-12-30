<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;

/** The secret a company's identity provider uses. Only its hash is stored. */
class ScimToken extends Model
{
    use BelongsToOrganization;

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }
}

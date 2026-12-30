<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;

/** Extra rights an admin grants to agents, on top of what every agent can do. */
class CustomRole extends Model
{
    use BelongsToOrganization;

    /** Managing members, roles and integrations is never grantable: it would let an agent become admin. */
    public const PERMISSIONS = ['analytics.view', 'knowledge.manage'];

    protected $fillable = ['name', 'permissions'];

    protected function casts(): array
    {
        return ['permissions' => 'array'];
    }
}

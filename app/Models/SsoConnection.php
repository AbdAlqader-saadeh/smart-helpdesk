<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;

/** A company's own identity provider (Google Workspace, Entra ID, Okta, any OpenID Connect). */
class SsoConnection extends Model
{
    use BelongsToOrganization;

    protected $fillable = ['issuer', 'client_id', 'client_secret'];

    protected $hidden = ['client_secret'];

    protected function casts(): array
    {
        return ['client_secret' => 'encrypted'];
    }
}

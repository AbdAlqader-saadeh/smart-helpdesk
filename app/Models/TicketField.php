<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;

/** A ticket field an organization defines for itself. */
class TicketField extends Model
{
    use BelongsToOrganization;

    public const TYPES = ['text', 'number', 'select', 'checkbox'];

    public const MAX_PER_ORGANIZATION = 20;

    protected $fillable = ['label', 'type', 'options', 'is_required', 'is_staff_only'];

    protected function casts(): array
    {
        return ['options' => 'array', 'is_required' => 'boolean', 'is_staff_only' => 'boolean'];
    }
}

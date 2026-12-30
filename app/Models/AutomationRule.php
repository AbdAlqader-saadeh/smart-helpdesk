<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use App\Observers\AuditObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

/** "When <trigger> and all <conditions> hold, then run <actions>." */
#[ObservedBy(AuditObserver::class)]
class AutomationRule extends Model
{
    use BelongsToOrganization;

    public const TRIGGERS = ['ticket_created', 'ticket_updated', 'customer_replied'];

    /** Text fields are matched with "contains", the others with "is" / "is_not". */
    public const TEXT_FIELDS = ['title', 'description'];

    public const FIELDS = ['priority', 'category', 'sentiment', 'status', 'channel', ...self::TEXT_FIELDS];

    public const CHANNELS = ['web', 'email', 'telegram', 'whatsapp', 'widget'];

    public const ACTIONS = ['set_priority', 'set_status', 'assign_team', 'assign_agent', 'add_note'];

    protected $fillable = ['name', 'trigger', 'conditions', 'actions', 'is_active'];

    protected function casts(): array
    {
        return ['conditions' => 'array', 'actions' => 'array', 'is_active' => 'boolean'];
    }
}

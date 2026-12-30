<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Append-only record of who changed what.
 */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    /** Fields whose old and new values are safe and useful to keep. */
    private const TRACKED = ['status', 'priority', 'category', 'assignee_id', 'team_id', 'is_published', 'is_internal', 'name', 'csat_rating', 'role'];

    /** Fields recorded as "changed" only, so customer text is not copied into the log. */
    private const REDACTED = ['title', 'description', 'body', 'suggested_reply'];

    protected function casts(): array
    {
        return ['changes' => 'array', 'created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(static fn (): bool => false);
        static::deleting(static fn (): bool => false);
    }

    public static function record(string $action, Model $subject, array $changes = [], ?Ticket $ticket = null): void
    {
        $ticket ??= $subject instanceof Ticket ? $subject : null;

        (new static)->forceFill([
            'organization_id' => $subject->organization_id ?? $ticket?->organization_id,
            'user_id' => auth()->id(),
            'ticket_id' => $ticket?->id,
            'action' => $action,
            'subject_id' => $subject->getKey(),
            'changes' => $changes ?: null,
        ])->save();
    }

    /**
     * Describe the fields changed by the last save.
     *
     * @return array<string, mixed>
     */
    public static function diff(Model $model): array
    {
        $changes = [];

        foreach (array_keys($model->getChanges()) as $field) {
            if (in_array($field, self::TRACKED, true)) {
                $changes[$field] = ['from' => $model->getPrevious()[$field] ?? null, 'to' => $model->getAttribute($field)];
            } elseif (in_array($field, self::REDACTED, true)) {
                $changes[$field] = 'changed';
            }
        }

        return $changes;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

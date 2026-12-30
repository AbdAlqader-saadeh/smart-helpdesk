<?php

namespace App\Models;

use App\Observers\AuditObserver;
use App\Observers\BroadcastObserver;
use App\Observers\ChannelReplyObserver;
use App\Observers\WebhookObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ObservedBy([AuditObserver::class, WebhookObserver::class, ChannelReplyObserver::class, BroadcastObserver::class])]
class TicketReply extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'body',
    ];

    protected function casts(): array
    {
        return ['is_internal' => 'boolean', 'is_automated' => 'boolean'];
    }

    /**
     * Register model lifecycle hooks to keep ticket summary caches fresh.
     */
    protected static function booted(): void
    {
        $invalidate = static function (self $reply): void {
            Ticket::forgetSummaryCache((int) $reply->ticket_id);
        };

        static::created($invalidate);
        // The first reply from staff answers the SLA response target.
        static::created(static function (self $reply): void {
            if (! $reply->is_internal && $reply->user?->isStaff()) {
                Ticket::query()->whereKey($reply->ticket_id)->whereNull('first_responded_at')
                    ->update(['first_responded_at' => now()]);
            }
        });
        static::updated($invalidate);
        static::deleted($invalidate);
    }

    /**
     * Get the ticket that owns this reply.
     */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    /**
     * Get the user who authored this reply.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

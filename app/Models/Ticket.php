<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use App\Observers\AuditObserver;
use App\Observers\BroadcastObserver;
use App\Observers\QualityScoreObserver;
use App\Observers\TicketSlaObserver;
use App\Observers\WebhookObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

#[ObservedBy([TicketSlaObserver::class, AuditObserver::class, WebhookObserver::class, BroadcastObserver::class, QualityScoreObserver::class])]
class Ticket extends Model
{
    use BelongsToOrganization;

    public const STATUSES = ['open', 'in_progress', 'resolved', 'closed'];

    public const PRIORITIES = ['low', 'medium', 'high', 'urgent'];

    public const SENTIMENTS = ['positive', 'neutral', 'negative', 'angry'];

    /** Language-neutral keys; labels are the "category_<key>" lines of the ui language files. */
    public const CATEGORIES = ['billing', 'account', 'technical', 'security', 'feature_request', 'general'];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'description',
        'category',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'embedding',
        'embedding_model',
        'priority_set_by_agent',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'embedding' => 'array',
            'priority_set_by_agent' => 'boolean',
            'first_response_due_at' => 'datetime',
            'first_responded_at' => 'datetime',
            'response_breached_at' => 'datetime',
            'resolution_due_at' => 'datetime',
            'resolved_at' => 'datetime',
            'csat_rating' => 'integer',
            'auto_replied_at' => 'datetime',
            'csat_submitted_at' => 'datetime',
            'resolution_breached_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // A ticket always belongs to its owner's organization.
        static::deleted(static function (self $ticket): void {
            // Rows cascade in the database; the files have to be removed here.
            Storage::disk('local')->deleteDirectory("attachments/{$ticket->id}");
        });

        static::creating(static function (self $ticket): void {
            $ticket->organization_id ??= User::query()->whereKey($ticket->user_id)->value('organization_id');
        });
    }

    /**
     * Raise a priority value by one level, capped at the highest priority.
     */
    public static function raisePriority(string $priority): string
    {
        $index = array_search($priority, self::PRIORITIES, true);
        if ($index === false) {
            return $priority;
        }

        return self::PRIORITIES[min(count(self::PRIORITIES) - 1, $index + 1)];
    }

    /**
     * Return whichever of two priority levels is higher.
     */
    public static function maxPriority(string $current, string $proposed): string
    {
        $currentIndex = array_search($current, self::PRIORITIES, true);
        $proposedIndex = array_search($proposed, self::PRIORITIES, true);

        if ($currentIndex === false) {
            return $proposed;
        }
        if ($proposedIndex === false) {
            return $current;
        }

        return self::PRIORITIES[max($currentIndex, $proposedIndex)];
    }

    /**
     * Build the cache key for a localized ticket conversation summary.
     */
    public static function summaryCacheKey(int $ticketId, string $locale): string
    {
        $normalizedLocale = $locale === 'ar' ? 'ar' : 'en';

        return "ticket_summary:{$ticketId}:{$normalizedLocale}";
    }

    /**
     * Invalidate cached conversation summaries across supported locales.
     */
    public static function forgetSummaryCache(int $ticketId): void
    {
        Cache::forget(self::summaryCacheKey($ticketId, 'en'));
        Cache::forget(self::summaryCacheKey($ticketId, 'ar'));
    }

    /**
     * Translated name of a category key; values outside the fixed set are returned as they are.
     */
    public static function categoryLabel(string $category, ?string $locale = null): string
    {
        return in_array($category, self::CATEGORIES, true) ? trans("ui.category_{$category}", [], $locale) : $category;
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class)->orderBy('name');
    }

    /**
     * Get the user that owns the ticket.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Tickets this user is allowed to list: their organization, and for customers their own.
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->where('organization_id', $user->organization_id)
            ->when($user->isCustomer(), fn (Builder $q) => $q->where('user_id', $user->id));
    }

    /**
     * Match the title, description, category or ticket number.
     */
    public function scopeSearch(Builder $query, string $term): void
    {
        // "!" escapes the LIKE wildcards on both MySQL and SQLite.
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';

        $query->where(function (Builder $q) use ($term, $like): void {
            foreach (['title', 'description', 'category'] as $column) {
                $q->orWhereRaw("{$column} like ? escape '!'", [$like]);
            }

            // People search by the label they see, in either language.
            $q->orWhereIn('category', array_filter(self::CATEGORIES, static fn (string $key): bool => collect(['en', 'ar'])
                ->contains(fn (string $locale): bool => mb_stripos(self::categoryLabel($key, $locale), $term) !== false)));

            if (preg_match('/^#?(\d+)$/', $term, $match)) {
                $q->orWhere('id', (int) $match[1]);
            }
        });
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class);
    }

    /**
     * Get the replies associated with the ticket in chronological order.
     */
    public function replies(): HasMany
    {
        return $this->hasMany(TicketReply::class)->orderBy('created_at')->orderBy('id');
    }
}

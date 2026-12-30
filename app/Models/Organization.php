<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Organization extends Model
{
    public const DEFAULT_SLUG = 'default';

    protected $fillable = ['name'];

    protected $hidden = ['telegram_chat_id'];

    public static function default(): self
    {
        return static::query()->where('slug', self::DEFAULT_SLUG)->first()
            ?? static::createWithSlug('Default', self::DEFAULT_SLUG);
    }

    /**
     * Create an organization with a unique URL slug (Arabic names are supported).
     */
    public static function createWithSlug(string $name, ?string $preferred = null): self
    {
        $base = $preferred ?? Str::slug($name);
        if ($base === '') {
            $base = 'org-'.Str::lower(Str::random(8));
        }

        $slug = $base;
        for ($counter = 2; static::query()->where('slug', $slug)->exists(); $counter++) {
            $slug = "{$base}-{$counter}";
        }

        $organization = new static(['name' => $name]);
        $organization->forceFill(['slug' => $slug])->save();

        return $organization;
    }

    /**
     * Telegram chat for this organization's alerts. The chat in .env belongs to the
     * default organization only, so one company never sees another's alerts.
     */
    public function alertChatId(): string
    {
        $own = trim((string) $this->telegram_chat_id);

        if ($own !== '') {
            return $own;
        }

        return $this->slug === self::DEFAULT_SLUG
            ? trim((string) config('services.telegram.chat_id', ''))
            : '';
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}

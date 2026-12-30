<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use App\Observers\AuditObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[ObservedBy(AuditObserver::class)]
class KnowledgeArticle extends Model
{
    use BelongsToOrganization;

    public const LOCALES = ['en', 'ar'];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'body',
        'locale',
        'is_published',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(static function (self $article): void {
            $article->organization_id ??= Organization::default()->id;
        });
    }

    /**
     * Get the ordered text chunks for the article.
     */
    public function chunks(): HasMany
    {
        return $this->hasMany(KnowledgeArticleChunk::class)->orderBy('chunk_index');
    }

    /**
     * Get the admin user who created the article.
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Build a unique URL-safe slug, supporting non-Latin titles (e.g. Arabic).
     */
    public static function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title);
        if ($base === '') {
            $base = 'article-'.substr(hash('sha256', trim($title)), 0, 10);
        }

        $slug = $base;
        $counter = 2;

        while (static::query()
            ->when($ignoreId !== null, static fn ($q) => $q->whereKeyNot($ignoreId))
            ->where('slug', $slug)
            ->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}

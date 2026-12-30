<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KnowledgeArticleChunk extends Model
{
    /**
     * Chunks are written strictly by the embedding pipeline, never via mass assignment.
     *
     * @var list<string>
     */
    protected $fillable = [];

    /**
     * Keep raw vectors and model metadata hidden from serialized responses.
     *
     * @var list<string>
     */
    protected $hidden = [
        'embedding',
        'embedding_model',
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
            'chunk_index' => 'integer',
        ];
    }

    /**
     * Get the parent knowledge-base article.
     */
    public function article(): BelongsTo
    {
        return $this->belongsTo(KnowledgeArticle::class, 'knowledge_article_id');
    }
}

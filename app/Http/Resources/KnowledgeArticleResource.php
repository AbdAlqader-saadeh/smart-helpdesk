<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KnowledgeArticleResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'body' => $this->body,
            'locale' => $this->locale,
            'is_published' => $this->is_published,
            'created_by' => $this->created_by,
            'chunks_count' => $this->whenCounted('chunks'),
            'embedded_chunks_count' => $this->when(
                isset($this->embedded_chunks_count),
                fn (): int => (int) $this->embedded_chunks_count,
            ),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

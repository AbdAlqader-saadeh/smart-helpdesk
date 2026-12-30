<?php

namespace App\Console\Commands;

use App\Models\KnowledgeArticle;
use App\Services\VectorStore;
use Illuminate\Console\Command;

class SyncVectors extends Command
{
    protected $signature = 'vectors:sync';

    protected $description = 'Copy the stored knowledge-base embeddings into Qdrant';

    public function handle(VectorStore $vectors): int
    {
        if (! $vectors->enabled()) {
            $this->error('Set QDRANT_URL first.');

            return self::FAILURE;
        }

        $count = 0;
        KnowledgeArticle::query()->lazyById()->each(function (KnowledgeArticle $article) use ($vectors, &$count): void {
            $vectors->index($article);
            $count++;
        });
        $this->info("Synced {$count} articles.");

        return self::SUCCESS;
    }
}

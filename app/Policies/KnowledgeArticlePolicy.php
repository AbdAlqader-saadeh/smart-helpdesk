<?php

namespace App\Policies;

use App\Models\KnowledgeArticle;
use App\Models\User;
use App\Policies\Concerns\ChecksOrganization;

class KnowledgeArticlePolicy
{
    use ChecksOrganization;

    /**
     * Admins, and agents granted it, get full CRUD access to knowledge-base articles.
     */
    public function before(User $user, string $ability, mixed ...$arguments): ?bool
    {
        if ($this->crossesOrganization($user, $arguments)) {
            return false;
        }

        if ($user->hasPermission('knowledge.manage')) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, KnowledgeArticle $knowledgeArticle): bool
    {
        return false;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, KnowledgeArticle $knowledgeArticle): bool
    {
        return false;
    }

    public function delete(User $user, KnowledgeArticle $knowledgeArticle): bool
    {
        return false;
    }

    public function restore(User $user, KnowledgeArticle $knowledgeArticle): bool
    {
        return false;
    }

    public function forceDelete(User $user, KnowledgeArticle $knowledgeArticle): bool
    {
        return false;
    }
}

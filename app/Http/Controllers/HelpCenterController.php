<?php

namespace App\Http\Controllers;

use App\Models\KnowledgeArticle;
use App\Models\Organization;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Public, read-only help center. An unknown company and one with nothing published
 * answer the same way, as do a missing, draft and foreign article.
 */
class HelpCenterController extends Controller
{
    public function index(Request $request, string $slug): View
    {
        $organization = Organization::where('slug', $slug)->firstOrFail();
        abort_unless($this->published($organization)->exists(), 404);

        $search = $request->query('q');
        $search = is_string($search) ? mb_substr(trim($search), 0, 100) : '';
        // "!" escapes the LIKE wildcards on both MySQL and SQLite.
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';

        $articles = $this->published($organization)
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $q) => $q
                ->whereRaw("title like ? escape '!'", [$like])
                ->orWhereRaw("body like ? escape '!'", [$like])))
            ->orderByRaw('case when locale = ? then 0 else 1 end', [app()->getLocale()])
            ->latest('updated_at')
            ->paginate(20)
            ->withQueryString();

        return view('help.index', compact('organization', 'articles', 'search'));
    }

    public function show(string $slug, string $article): View
    {
        $organization = Organization::where('slug', $slug)->firstOrFail();
        $article = $this->published($organization)->where('slug', $article)->firstOrFail();

        return view('help.show', compact('organization', 'article'));
    }

    private function published(Organization $organization): Builder
    {
        return KnowledgeArticle::query()
            ->where('organization_id', $organization->id)
            ->where('is_published', true);
    }
}

<?php

namespace Tests\Feature;

use App\Models\KnowledgeArticle;
use App\Models\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HelpCenterTest extends TestCase
{
    use RefreshDatabase;

    private function article(Organization $organization, string $title, bool $published = true): KnowledgeArticle
    {
        $article = new KnowledgeArticle(['title' => $title, 'body' => "Body of {$title}", 'locale' => 'en', 'is_published' => $published]);
        $article->forceFill(['organization_id' => $organization->id, 'slug' => KnowledgeArticle::generateUniqueSlug($title)])->save();

        return $article;
    }

    public function test_only_published_articles_of_that_company_are_listed_searched_and_shown(): void
    {
        $this->withoutVite();
        $acme = Organization::createWithSlug('Acme');
        $other = Organization::createWithSlug('Other');
        $public = $this->article($acme, 'Reset password');
        $this->article($acme, 'Printer setup');
        $draft = $this->article($acme, 'Secret draft', false);
        $foreign = $this->article($other, 'Foreign article');

        $this->get('/help/acme')->assertOk()->assertSee('Reset password')->assertDontSee('Secret draft')->assertDontSee('Foreign article');
        $this->get('/help/acme?q=printer')->assertSee('Printer setup')->assertDontSee('Reset password');
        $this->get('/help/acme?q=%25')->assertOk()->assertDontSee('Printer setup');
        $this->get("/help/acme/{$public->slug}")->assertOk()->assertSee('Body of Reset password');
        $this->get("/help/acme/{$draft->slug}")->assertNotFound();
        $this->get("/help/acme/{$foreign->slug}")->assertNotFound();
    }

    public function test_unknown_and_empty_companies_look_the_same_and_html_is_escaped(): void
    {
        $this->withoutVite();
        $empty = Organization::createWithSlug('Empty');
        $this->article($empty, 'Draft', false);
        $this->get('/help/empty')->assertNotFound();
        $this->get('/help/nobody')->assertNotFound();

        $acme = Organization::createWithSlug('Acme');
        $article = $this->article($acme, '<script>alert(1)</script>');
        $this->get("/help/acme/{$article->slug}")->assertOk()->assertDontSee('<script>alert(1)', false);
    }

    public function test_it_is_rate_limited(): void
    {
        foreach (range(1, 30) as $i) {
            $this->get('/help/nobody')->assertNotFound();
        }

        $this->get('/help/nobody')->assertTooManyRequests();
    }
}

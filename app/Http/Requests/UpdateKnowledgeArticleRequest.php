<?php

namespace App\Http\Requests;

use App\Models\KnowledgeArticle;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateKnowledgeArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $article = $this->route('knowledge_article');

        return $article instanceof KnowledgeArticle
            && ($this->user()?->can('update', $article) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'min:3', 'max:255'],
            'body' => ['sometimes', 'required', 'string', 'min:10', 'max:12000'],
            'locale' => ['sometimes', 'required', 'string', Rule::in(KnowledgeArticle::LOCALES)],
            'is_published' => ['sometimes', 'boolean'],
            'slug' => ['missing'],
            'created_by' => ['missing'],
        ];
    }
}

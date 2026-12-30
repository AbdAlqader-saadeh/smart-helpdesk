<?php

namespace App\Http\Requests;

use App\Models\KnowledgeArticle;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreKnowledgeArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', KnowledgeArticle::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:255'],
            'body' => ['required', 'string', 'min:10', 'max:12000'],
            'locale' => ['required', 'string', Rule::in(KnowledgeArticle::LOCALES)],
            'is_published' => ['sometimes', 'boolean'],
            'slug' => ['missing'],
            'created_by' => ['missing'],
        ];
    }
}

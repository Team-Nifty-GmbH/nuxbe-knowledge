<?php

namespace TeamNiftyGmbH\NuxbeKnowledge\Actions\KnowledgeArticle;

use FluxErp\Actions\FluxAction;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticleVersion;
use TeamNiftyGmbH\NuxbeKnowledge\Rulesets\KnowledgeArticle\CreateKnowledgeArticleRuleset;
use TeamNiftyGmbH\NuxbeKnowledge\Support\KnowledgeHtml;
use TeamNiftyGmbH\NuxbeKnowledge\Support\KnowledgeMarkdown;

class CreateKnowledgeArticle extends FluxAction
{
    public static function models(): array
    {
        return [KnowledgeArticle::class];
    }

    protected function getRulesets(): string|array
    {
        return CreateKnowledgeArticleRuleset::class;
    }

    public function performAction(): KnowledgeArticle
    {
        $changeSummary = Arr::pull($this->data, 'change_summary');
        $categories = Arr::pull($this->data, 'categories');
        $roles = Arr::pull($this->data, 'roles');
        $tenants = Arr::pull($this->data, 'tenants');
        $users = Arr::pull($this->data, 'users');
        $visibilityMode = Arr::pull($this->data, 'visibility_mode');

        if (filled($this->data['content'] ?? null)) {
            // Nothing back means the filter gave up, and saving that would empty the article
            $this->data['content'] = KnowledgeHtml::sanitize($this->data['content'])
                ?? throw ValidationException::withMessages([
                    'content' => [__('This text cannot be saved, a part of it is too large.')],
                ]);
        }

        if (! empty($this->data['content'])) {
            $this->data['content_markdown'] = KnowledgeMarkdown::fromHtml($this->data['content']);
        }

        $article = app(KnowledgeArticle::class, ['attributes' => $this->data]);

        if (! is_null($visibilityMode)) {
            $article->visibility_mode = $visibilityMode;
        }

        $article->save();

        if (is_array($categories)) {
            $article->categories()->sync($categories);
        }

        if (is_array($tenants)) {
            $article->tenants()->sync($tenants);
        }

        if (is_array($roles)) {
            $syncData = [];
            foreach ($roles as $role) {
                $syncData[$role['role_id']] = ['permission_level' => $role['permission_level']];
            }
            $article->roles()->sync($syncData);
        }

        if (is_array($users)) {
            $syncData = [];
            foreach ($users as $user) {
                $syncData[$user['user_id']] = ['permission_level' => $user['permission_level']];
            }
            $article->users()->sync($syncData);
        }

        app(KnowledgeArticleVersion::class, ['attributes' => [
            'knowledge_article_id' => $article->getKey(),
            'title' => $article->title,
            'content' => $article->content ?? '',
            'content_markdown' => $article->content_markdown,
            'version_number' => 1,
            'change_summary' => $changeSummary,
        ]])->save();

        return $article->withoutRelations()->fresh();
    }
}

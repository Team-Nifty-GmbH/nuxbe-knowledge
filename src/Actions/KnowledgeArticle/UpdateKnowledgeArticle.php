<?php

namespace TeamNiftyGmbH\NuxbeKnowledge\Actions\KnowledgeArticle;

use FluxErp\Actions\FluxAction;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use League\HTMLToMarkdown\HtmlConverter;
use TeamNiftyGmbH\NuxbeKnowledge\Actions\KnowledgeArticle\Concerns\ChecksArticleEditPermission;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticleVersion;
use TeamNiftyGmbH\NuxbeKnowledge\Rulesets\KnowledgeArticle\UpdateKnowledgeArticleRuleset;

class UpdateKnowledgeArticle extends FluxAction
{
    use ChecksArticleEditPermission;

    public static function models(): array
    {
        return [KnowledgeArticle::class];
    }

    protected function validateData(): void
    {
        parent::validateData();

        if (resolve_static(KnowledgeArticle::class, 'query')->whereKey($this->getData('id'))->value('is_locked')) {
            throw ValidationException::withMessages([
                'is_locked' => [__('This article is locked and cannot be changed.')],
            ]);
        }
    }

    protected function getRulesets(): string|array
    {
        return UpdateKnowledgeArticleRuleset::class;
    }

    public function performAction(): KnowledgeArticle
    {
        $article = resolve_static(KnowledgeArticle::class, 'query')
            ->whereKey($this->getData('id'))
            ->first();

        $changeSummary = Arr::pull($this->data, 'change_summary');
        $categories = Arr::pull($this->data, 'categories');
        $roles = Arr::pull($this->data, 'roles');
        $tenants = Arr::pull($this->data, 'tenants');
        $users = Arr::pull($this->data, 'users');
        $visibilityMode = Arr::pull($this->data, 'visibility_mode');

        if (! empty($this->data['content'])) {
            $converter = new HtmlConverter;
            $this->data['content_markdown'] = $converter->convert($this->data['content']);
        }

        $article->fill($this->data);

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

        $lastVersion = resolve_static(KnowledgeArticleVersion::class, 'query')
            ->where('knowledge_article_id', $article->getKey())
            ->max('version_number') ?? 0;

        app(KnowledgeArticleVersion::class, ['attributes' => [
            'knowledge_article_id' => $article->getKey(),
            'title' => $article->title,
            'content' => $article->content ?? '',
            'content_markdown' => $article->content_markdown,
            'version_number' => $lastVersion + 1,
            'change_summary' => $changeSummary,
        ]])->save();

        return $article->withoutRelations()->fresh();
    }
}

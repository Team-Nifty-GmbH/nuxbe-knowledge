<?php

namespace TeamNiftyGmbH\NuxbeKnowledge\Actions\KnowledgeArticle;

use FluxErp\Actions\FluxAction;
use FluxErp\Models\Tenant;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use TeamNiftyGmbH\NuxbeKnowledge\Actions\KnowledgeArticle\Concerns\ChecksArticleEditPermission;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticleVersion;
use TeamNiftyGmbH\NuxbeKnowledge\Rulesets\KnowledgeArticle\UpdateKnowledgeArticleRuleset;
use TeamNiftyGmbH\NuxbeKnowledge\Support\KnowledgeHtml;
use TeamNiftyGmbH\NuxbeKnowledge\Support\KnowledgeMarkdown;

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
        // The row lock makes two saves of one article wait for each other, so each gets its own version number
        $article = resolve_static(KnowledgeArticle::class, 'query')
            ->whereKey($this->getData('id'))
            ->lockForUpdate()
            ->first();

        $changeSummary = Arr::pull($this->data, 'change_summary');
        $categories = Arr::pull($this->data, 'categories');
        $roles = Arr::pull($this->data, 'roles');
        $tenants = Arr::pull($this->data, 'tenants');
        $users = Arr::pull($this->data, 'users');
        $visibilityMode = Arr::pull($this->data, 'visibility_mode');

        if (filled($this->data['content'] ?? null)) {
            $this->data['content'] = KnowledgeHtml::embedLinkedImages(
                $this->data['content'],
                $article->getKey(),
                $article->textsWithImages()
            );

            // Nothing back means the filter gave up, and saving that would empty the article
            $this->data['content'] = KnowledgeHtml::sanitize($this->data['content'])
                ?? throw ValidationException::withMessages([
                    'content' => [__('This text cannot be saved, a part of it is too large.')],
                ]);
        }

        if (array_key_exists('content', $this->data)) {
            $this->data['content_markdown'] = blank($this->data['content'])
                ? null
                : KnowledgeMarkdown::fromHtml($this->data['content']);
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
            // A user bound to tenants only gets their own to choose from. The others stay as they are.
            $hidden = $article->tenants()
                ->newPivotQuery()
                ->pluck('tenant_id')
                ->diff(resolve_static(Tenant::class, 'query')->pluck('id'))
                ->all();

            $article->tenants()->sync(array_merge($tenants, $hidden));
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

        $version = app(KnowledgeArticleVersion::class, ['attributes' => [
            'knowledge_article_id' => $article->getKey(),
            'title' => $article->title,
            'content' => $article->content ?? '',
            'content_markdown' => $article->content_markdown,
            'version_number' => $lastVersion + 1,
            'change_summary' => $changeSummary,
        ]]);

        // Saving in another language moved the text into the translations of the article and
        // put the base text back on it. The version keeps the same split, otherwise restoring
        // it in the default language would replace the base text with the other language.
        $version->translations = $article->translations;
        $version->save();

        return $article->withoutRelations()->fresh();
    }
}

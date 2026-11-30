<?php

namespace TeamNiftyGmbH\NuxbeKnowledge\Actions\KnowledgeArticle\Concerns;

use Spatie\Permission\Exceptions\UnauthorizedException;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticle;

/**
 * The action permission says whether a user may change knowledge articles at all,
 * userCanEdit whether they may change this one. Every caller that checks permissions
 * (the wiki UI, the MCP tools) hits both, so none can skip the per article check.
 */
trait ChecksArticleEditPermission
{
    public function checkPermission(): static
    {
        parent::checkPermission();

        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            return $this;
        }

        $article = resolve_static(KnowledgeArticle::class, 'query')
            ->visibleToUser(auth()->user())
            ->whereKey($this->getData('id'))
            ->first();

        // An article the user may not see counts as one they may not edit
        if (! $article?->userCanEdit(auth()->user())) {
            throw new UnauthorizedException(403, __('You are not allowed to edit this article.'));
        }

        return $this;
    }
}

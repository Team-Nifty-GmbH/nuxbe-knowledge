<?php

namespace TeamNiftyGmbH\NuxbeKnowledge\Mcp\Concerns;

use Illuminate\Contracts\Auth\Authenticatable;
use League\CommonMark\CommonMarkConverter;
use League\CommonMark\Extension\Table\TableExtension;
use TeamNiftyGmbH\NuxbeKnowledge\Actions\KnowledgeArticle\UpdateKnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticle;

trait ResolvesKnowledgeArticles
{
    /**
     * The article behind an id, or null when the acting user may not see it. Drafts
     * only for whoever may edit articles and the author, the same rule the wiki applies.
     */
    protected function visibleArticle(int $id, Authenticatable $user): ?KnowledgeArticle
    {
        return resolve_static(KnowledgeArticle::class, 'query')
            ->visibleToUser($user)
            ->draftsOnlyForEditors($user, UpdateKnowledgeArticle::canPerformAction(false))
            ->whereKey($id)
            ->first();
    }

    /**
     * Escapes raw HTML and script in the agent's markdown instead of passing it
     * through, and drops unsafe (e.g. javascript:) link schemes.
     */
    protected function markdownToHtml(string $markdown): string
    {
        $converter = new CommonMarkConverter([
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
        ]);

        // Tables only: a task list becomes checkboxes, and the filter on saving drops those with their state
        $converter->getEnvironment()->addExtension(new TableExtension);

        return $converter->convert($markdown)->getContent();
    }
}

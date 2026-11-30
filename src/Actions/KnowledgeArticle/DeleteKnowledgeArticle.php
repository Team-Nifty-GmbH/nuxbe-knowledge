<?php

namespace TeamNiftyGmbH\NuxbeKnowledge\Actions\KnowledgeArticle;

use FluxErp\Actions\FluxAction;
use Illuminate\Validation\ValidationException;
use TeamNiftyGmbH\NuxbeKnowledge\Actions\KnowledgeArticle\Concerns\ChecksArticleEditPermission;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Rulesets\KnowledgeArticle\DeleteKnowledgeArticleRuleset;

class DeleteKnowledgeArticle extends FluxAction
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
        return DeleteKnowledgeArticleRuleset::class;
    }

    public function performAction(): ?bool
    {
        return resolve_static(KnowledgeArticle::class, 'query')
            ->whereKey($this->getData('id'))
            ->first()
            ->delete();
    }
}

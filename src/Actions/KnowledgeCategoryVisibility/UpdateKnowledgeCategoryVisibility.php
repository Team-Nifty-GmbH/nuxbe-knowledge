<?php

namespace TeamNiftyGmbH\NuxbeKnowledge\Actions\KnowledgeCategoryVisibility;

use FluxErp\Actions\FluxAction;
use FluxErp\Models\Category;
use TeamNiftyGmbH\NuxbeKnowledge\Rulesets\KnowledgeCategoryVisibility\UpdateKnowledgeCategoryVisibilityRuleset;

class UpdateKnowledgeCategoryVisibility extends FluxAction
{
    public static function models(): array
    {
        return [Category::class];
    }

    protected function getRulesets(): string|array
    {
        return UpdateKnowledgeCategoryVisibilityRuleset::class;
    }

    public function performAction(): Category
    {
        $category = resolve_static(Category::class, 'query')
            ->whereKey($this->getData('category_id'))
            ->first();
        $mode = $this->getData('visibility_mode');

        // The permission level of an entry that stays is not touched, new ones start with read
        $category->knowledgeRoles()->sync(
            array_fill_keys($this->getData('roles', []), ['visibility_mode' => $mode])
        );
        $category->knowledgeUsers()->sync(
            array_fill_keys($this->getData('users', []), ['visibility_mode' => $mode])
        );

        return $category->withoutRelations()->fresh();
    }
}

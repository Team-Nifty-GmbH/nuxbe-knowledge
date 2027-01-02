<?php

namespace TeamNiftyGmbH\NuxbeKnowledge\Rulesets\KnowledgeCategoryVisibility;

use FluxErp\Models\Category;
use FluxErp\Models\Role;
use FluxErp\Models\User;
use FluxErp\Rules\ModelExists;
use FluxErp\Rulesets\FluxRuleset;
use Illuminate\Validation\Rule;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticle;

class UpdateKnowledgeCategoryVisibilityRuleset extends FluxRuleset
{
    protected static ?string $model = Category::class;

    public function rules(): array
    {
        return [
            'category_id' => [
                'required',
                'integer',
                app(ModelExists::class, ['model' => Category::class])
                    ->where('model_type', morph_alias(KnowledgeArticle::class)),
            ],
            'visibility_mode' => [
                'required',
                'string',
                Rule::in(['public', 'whitelist', 'blacklist']),
            ],
            'roles' => [
                'exclude_if:visibility_mode,public',
                'array',
            ],
            'roles.*' => [
                'required',
                'integer',
                app(ModelExists::class, ['model' => Role::class]),
            ],
            // Without any entry the mode could not be stored and the category would stay open to everyone
            'users' => [
                'exclude_if:visibility_mode,public',
                'required_without:roles',
                'array',
            ],
            'users.*' => [
                'required',
                'integer',
                app(ModelExists::class, ['model' => User::class]),
            ],
        ];
    }
}

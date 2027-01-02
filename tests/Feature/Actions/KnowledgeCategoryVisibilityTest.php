<?php

use FluxErp\Models\Category;
use FluxErp\Models\Language;
use FluxErp\Models\Permission;
use FluxErp\Models\Role;
use FluxErp\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Exceptions\UnauthorizedException;
use TeamNiftyGmbH\NuxbeKnowledge\Actions\KnowledgeCategoryVisibility\UpdateKnowledgeCategoryVisibility;
use TeamNiftyGmbH\NuxbeKnowledge\Livewire\Knowledge;
use TeamNiftyGmbH\NuxbeKnowledge\Mcp\Servers\KnowledgeServer;
use TeamNiftyGmbH\NuxbeKnowledge\Mcp\Tools\SearchKnowledgeTool;
use TeamNiftyGmbH\NuxbeKnowledge\Mcp\Tools\ShowKnowledgeArticleTool;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeCategoryRole;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeCategoryUser;
use TeamNiftyGmbH\NuxbeKnowledge\Support\KnowledgeHtml;
use TeamNiftyGmbH\NuxbeKnowledge\Support\KnowledgeSearch;

beforeEach(function (): void {
    $language = Language::factory()->create();
    $this->member = User::factory()->create(['language_id' => $language->getKey()]);
    $this->outsider = User::factory()->create(['language_id' => $language->getKey()]);
    $this->role = Role::query()->create(['name' => 'Office', 'guard_name' => 'web']);
    $this->member->assignRole($this->role);
    $this->category = Category::query()->create(['name' => 'Internal', 'model_type' => 'knowledge_article']);
});

function setCategoryVisibility(Category $category, string $mode, array $roles = [], array $users = []): void
{
    UpdateKnowledgeCategoryVisibility::make([
        'category_id' => $category->getKey(),
        'visibility_mode' => $mode,
        'roles' => $roles,
        'users' => $users,
    ])->validate()->execute();
}

function articleIn(string $mode, Category ...$categories): KnowledgeArticle
{
    $article = KnowledgeArticle::factory()->create([
        'title' => 'Zebra procedure',
        'content' => '<p>Zebra procedure</p>',
        'visibility_mode' => $mode,
        'is_published' => true,
    ]);
    $article->categories()->attach(array_map(fn (Category $category): int => $category->getKey(), $categories));

    return $article;
}

function sees(User $user, KnowledgeArticle $article): bool
{
    return KnowledgeArticle::query()->visibleToUser($user->fresh())->whereKey($article->getKey())->exists();
}

test('whitelist stores the roles and users with their mode', function (): void {
    setCategoryVisibility($this->category, 'whitelist', [$this->role->getKey()], [$this->outsider->getKey()]);

    expect(KnowledgeCategoryRole::query()->get(['category_id', 'role_id', 'visibility_mode', 'permission_level'])->toArray())
        ->toBe([[
            'category_id' => $this->category->getKey(),
            'role_id' => $this->role->getKey(),
            'visibility_mode' => 'whitelist',
            'permission_level' => 'read',
        ]])
        ->and(KnowledgeCategoryUser::query()->where('visibility_mode', 'whitelist')->pluck('user_id')->all())
        ->toBe([$this->outsider->getKey()]);
});

test('another mode replaces the entries, everyone removes them', function (): void {
    setCategoryVisibility($this->category, 'whitelist', [$this->role->getKey()], [$this->member->getKey()]);
    setCategoryVisibility($this->category, 'blacklist', users: [$this->member->getKey()]);

    expect(KnowledgeCategoryRole::query()->count())->toBe(0)
        ->and(KnowledgeCategoryUser::query()->pluck('visibility_mode')->all())->toBe(['blacklist']);

    setCategoryVisibility($this->category, 'public', users: [$this->member->getKey()]);

    expect(KnowledgeCategoryUser::query()->count())->toBe(0);
});

test('an entry that stays keeps its edit permission', function (): void {
    KnowledgeCategoryRole::query()->create([
        'category_id' => $this->category->getKey(),
        'role_id' => $this->role->getKey(),
        'permission_level' => 'edit',
    ]);

    setCategoryVisibility($this->category, 'whitelist', [$this->role->getKey()], [$this->outsider->getKey()]);

    expect(KnowledgeCategoryRole::query()->value('permission_level'))->toBe('edit')
        ->and(KnowledgeCategoryUser::query()->value('permission_level'))->toBe('read');
});

test('whitelist and blacklist without roles and users are refused', function (string $mode): void {
    setCategoryVisibility($this->category, 'whitelist', [$this->role->getKey()]);

    expect(fn () => setCategoryVisibility($this->category, $mode))->toThrow(ValidationException::class)
        ->and(KnowledgeCategoryRole::query()->count())->toBe(1);
})->with(['whitelist', 'blacklist']);

test('a category of another model is refused', function (): void {
    $category = Category::query()->create(['name' => 'Goods', 'model_type' => 'product']);

    expect(fn () => setCategoryVisibility($category, 'whitelist', [$this->role->getKey()]))
        ->toThrow(ValidationException::class)
        ->and(KnowledgeCategoryRole::query()->count())->toBe(0);
});

test('the action needs its permission', function (): void {
    $permission = Permission::findOrCreate('action.knowledge_category_visibility.update', 'web');
    $action = fn () => UpdateKnowledgeCategoryVisibility::make([])->checkPermission();

    $this->actingAs($this->outsider, 'web');
    expect($action)->toThrow(UnauthorizedException::class);

    $this->outsider->givePermissionTo($permission);
    expect($action())->toBeInstanceOf(UpdateKnowledgeCategoryVisibility::class);
});

test('a category only rules articles of its own mode', function (string $categoryMode, string $articleMode, bool $member, bool $outsider): void {
    setCategoryVisibility($this->category, $categoryMode, [$this->role->getKey()]);
    $article = articleIn($articleMode, $this->category);

    expect(sees($this->member, $article))->toBe($member)
        ->and(sees($this->outsider, $article))->toBe($outsider);
})->with([
    'whitelist on whitelist' => ['whitelist', 'whitelist', true, false],
    'blacklist on blacklist' => ['blacklist', 'blacklist', false, true],
    'whitelist on blacklist' => ['whitelist', 'blacklist', true, true],
    'blacklist on whitelist' => ['blacklist', 'whitelist', true, true],
    'whitelist on public' => ['whitelist', 'public', true, true],
    'blacklist on public' => ['blacklist', 'public', true, true],
]);

test('roles and users of the article replace those of the category', function (): void {
    setCategoryVisibility($this->category, 'whitelist', [$this->role->getKey()]);
    $article = articleIn('whitelist', $this->category);
    $article->users()->attach($this->outsider->getKey(), ['permission_level' => 'read']);

    expect(sees($this->member, $article))->toBeFalse()
        ->and(sees($this->outsider, $article))->toBeTrue();
});

test('with two categories one whitelist match opens and one blacklist match hides', function (): void {
    $open = Category::query()->create(['name' => 'Open', 'model_type' => 'knowledge_article']);
    $second = Category::query()->create(['name' => 'Second', 'model_type' => 'knowledge_article']);

    setCategoryVisibility($this->category, 'whitelist', [$this->role->getKey()]);
    $article = articleIn('whitelist', $this->category, $open);

    // A category without a setting does not open what the other one limits
    expect(sees($this->outsider, $article))->toBeFalse();

    setCategoryVisibility($second, 'whitelist', users: [$this->outsider->getKey()]);
    $article->categories()->attach($second->getKey());

    expect(sees($this->outsider, $article))->toBeTrue()
        ->and(sees($this->member, $article))->toBeTrue();

    setCategoryVisibility($this->category, 'blacklist', [$this->role->getKey()]);
    setCategoryVisibility($second, 'blacklist', users: [$this->outsider->getKey()]);
    $article->update(['visibility_mode' => 'blacklist']);

    expect(sees($this->outsider, $article))->toBeFalse()
        ->and(sees($this->member, $article))->toBeFalse();
});

test('a subcategory does not inherit the setting', function (): void {
    setCategoryVisibility($this->category, 'whitelist', [$this->role->getKey()]);
    $child = Category::query()->create([
        'name' => 'Child',
        'model_type' => 'knowledge_article',
        'parent_id' => $this->category->getKey(),
    ]);

    expect(sees($this->outsider, articleIn('whitelist', $child)))->toBeTrue()
        ->and(sees($this->outsider, articleIn('whitelist', $this->category)))->toBeFalse();
});

test('the author loses the article with the category, a super admin keeps it', function (): void {
    $this->actingAs($this->outsider, 'web');
    $article = articleIn('whitelist', $this->category);
    setCategoryVisibility($this->category, 'whitelist', [$this->role->getKey()]);

    expect($article->userCanEdit($this->outsider))->toBeTrue()
        ->and(sees($this->outsider, $article))->toBeFalse();

    $this->outsider->assignRole(Role::findOrCreate('Super Admin', 'web'));

    expect(sees($this->outsider, $article))->toBeTrue();
});

test('every way to an article follows the category', function (): void {
    Storage::fake('local');
    $article = articleIn('whitelist', $this->category);
    $article->update(['content' => '<p>Zebra procedure <img src="data:image/png;base64,iVBORw0KGgo="></p>']);
    $media = $article->addMediaFromString('secret')->usingFileName('plan.txt')->toMediaCollection('attachments');
    preg_match('/src="([^"]+)"/', KnowledgeHtml::forReading($article), $image);
    setCategoryVisibility($this->category, 'whitelist', [$this->role->getKey()]);

    foreach ([[$this->member, true], [$this->outsider, false]] as [$user, $visible]) {
        $user = $user->fresh();
        $this->actingAs($user, 'web');

        // List in the sidebar, and its title filter
        $tree = Livewire::actingAs($user)->test(Knowledge::class)->set('search', 'Zebra')->get('categories');
        expect(array_column(data_get($tree, '0.articles', []), 'id'))->toBe($visible ? [$article->getKey()] : []);

        // Direct link, with attachments and versions behind it
        Livewire::withQueryParams(['selectedArticleId' => $article->getKey()])
            ->actingAs($user)
            ->test(Knowledge::class)
            ->assertSet('articleForm.id', $visible ? $article->getKey() : null)
            ->assertCount('attachments.stagedFiles', $visible ? 1 : 0);

        // Full text and semantic search share this filter behind the index
        $hits = array_filter(
            app(KnowledgeSearch::class)->search('Zebra', $user),
            fn (array $hit): bool => $hit['type'] === 'article'
        );
        expect(array_column($hits, 'id'))->toBe($visible ? [$article->getKey()] : []);

        // Files
        $this->get(route('knowledge.media', ['media' => $media->getKey(), 'filename' => 'plan.txt']))
            ->assertStatus($visible ? 200 : 404);
        expect($article->allowsMediaAccess())->toBe($visible);
        $this->get($image[1])->assertStatus($visible ? 200 : 404);

        // Agents and assistants
        $search = KnowledgeServer::actingAs($user)->tool(SearchKnowledgeTool::class, ['query' => 'Zebra']);
        $show = KnowledgeServer::actingAs($user)->tool(ShowKnowledgeArticleTool::class, ['id' => $article->getKey()]);

        if ($visible) {
            $search->assertSee('Zebra procedure');
            $show->assertOk()->assertSee('Zebra procedure');
        } else {
            $search->assertDontSee('Zebra procedure');
            $show->assertHasErrors();
        }
    }
});

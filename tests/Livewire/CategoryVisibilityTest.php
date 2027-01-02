<?php

use FluxErp\Livewire\Settings\Categories;
use FluxErp\Models\Category;
use FluxErp\Models\Language;
use FluxErp\Models\Permission;
use FluxErp\Models\Role;
use FluxErp\Models\User;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use TeamNiftyGmbH\NuxbeKnowledge\Livewire\CategoryVisibility;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeCategoryRole;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeCategoryUser;

beforeEach(function (): void {
    $this->user = User::factory()->create(['language_id' => Language::factory()->create()->getKey()]);
    $this->role = Role::query()->create(['name' => 'Office', 'guard_name' => 'web']);
    $this->category = Category::query()->create(['name' => 'Internal', 'model_type' => 'knowledge_article']);
    $this->other = Category::query()->create(['name' => 'Other', 'model_type' => 'knowledge_article']);
    $this->actingAs($this->user, 'web');
});

function denyCategoryVisibility(): void
{
    Permission::findOrCreate('action.knowledge_category_visibility.update', 'web');
}

test('the category form carries the setting only with the permission', function (): void {
    Livewire::test(Categories::class)->assertOk()->assertSeeLivewire(CategoryVisibility::class);

    denyCategoryVisibility();

    Livewire::test(Categories::class)->assertOk()->assertDontSeeLivewire(CategoryVisibility::class);
});

test('switching between categories loads the entries of each', function (): void {
    KnowledgeCategoryRole::query()->create([
        'category_id' => $this->category->getKey(),
        'role_id' => $this->role->getKey(),
        'visibility_mode' => 'whitelist',
    ]);
    KnowledgeCategoryUser::query()->create([
        'category_id' => $this->other->getKey(),
        'user_id' => $this->user->getKey(),
        'visibility_mode' => 'blacklist',
    ]);

    Livewire::test(CategoryVisibility::class)
        ->call('load', $this->category->getKey())
        ->assertSet('visibilityMode', 'whitelist')
        ->assertSet('roles', [$this->role->getKey()])
        ->assertSet('users', [])
        ->call('load', $this->other->getKey())
        ->assertSet('visibilityMode', 'blacklist')
        ->assertSet('roles', [])
        ->assertSet('users', [$this->user->getKey()])
        ->call('load', null)
        ->assertSet('visibilityMode', 'public')
        ->assertSet('users', []);
});

test('saving stores the choice, also for a category that was just created', function (): void {
    Livewire::test(CategoryVisibility::class)
        ->call('load', $this->category->getKey())
        ->set('visibilityMode', 'whitelist')
        ->set('roles', [$this->role->getKey()])
        ->call('save', $this->category->getKey())
        ->assertReturned(true);

    Livewire::test(CategoryVisibility::class)
        ->call('load', null)
        ->set('visibilityMode', 'blacklist')
        ->set('users', [$this->user->getKey()])
        ->call('save', $this->other->getKey())
        ->assertReturned(true);

    expect(KnowledgeCategoryRole::query()->pluck('visibility_mode', 'category_id')->all())
        ->toBe([$this->category->getKey() => 'whitelist'])
        ->and(KnowledgeCategoryUser::query()->pluck('visibility_mode', 'category_id')->all())
        ->toBe([$this->other->getKey() => 'blacklist']);
});

test('the entries of one category are never written to another', function (): void {
    Livewire::test(CategoryVisibility::class)
        ->call('load', $this->category->getKey())
        ->set('visibilityMode', 'whitelist')
        ->set('roles', [$this->role->getKey()])
        ->call('save', $this->other->getKey())
        ->assertReturned(false);

    expect(KnowledgeCategoryRole::query()->count())->toBe(0);
});

test('an untouched form writes nothing', function (): void {
    // Entries of both modes: one comes from the blacklist here, the other from an agent
    KnowledgeCategoryRole::query()->create([
        'category_id' => $this->category->getKey(),
        'role_id' => $this->role->getKey(),
        'visibility_mode' => 'blacklist',
    ]);
    KnowledgeCategoryUser::query()->create([
        'category_id' => $this->category->getKey(),
        'user_id' => $this->user->getKey(),
    ]);

    Livewire::test(CategoryVisibility::class)
        ->call('load', $this->category->getKey())
        ->assertSet('visibilityMode', 'blacklist')
        ->assertSet('users', [])
        ->assertSee(__('This category also has whitelist entries, for example from an agent. Changing the setting here removes them.'))
        ->call('save', $this->category->getKey())
        ->assertReturned(true);

    expect(KnowledgeCategoryUser::query()->count())->toBe(1);
});

test('a list emptied with the clear button is saved as empty', function (): void {
    // The clear button of the select sends null
    foreach (['roles', 'users'] as $list) {
        Livewire::test(CategoryVisibility::class)
            ->call('load', $this->category->getKey())
            ->set('visibilityMode', 'whitelist')
            ->set('roles', [$this->role->getKey()])
            ->set('users', [$this->user->getKey()])
            ->call('save', $this->category->getKey())
            ->assertReturned(true)
            ->set($list, null)
            ->assertOk()
            ->call('save', $this->category->getKey())
            ->assertReturned(true);

        expect(KnowledgeCategoryRole::query()->count())->toBe($list === 'roles' ? 0 : 1)
            ->and(KnowledgeCategoryUser::query()->count())->toBe($list === 'users' ? 0 : 1);
    }
});

test('a role picked again for the other mode keeps its edit permission', function (): void {
    KnowledgeCategoryRole::query()->create([
        'category_id' => $this->category->getKey(),
        'role_id' => $this->role->getKey(),
        'visibility_mode' => 'whitelist',
        'permission_level' => 'edit',
    ]);

    Livewire::test(CategoryVisibility::class)
        ->call('load', $this->category->getKey())
        ->set('visibilityMode', 'blacklist')
        ->assertViewHas('losesEdit', true)
        ->set('roles', [$this->role->getKey()])
        ->assertViewHas('losesEdit', false)
        ->call('save', $this->category->getKey())
        ->assertReturned(true);

    expect(KnowledgeCategoryRole::query()->sole()->permission_level)->toBe('edit');
});

test('a list without entries is refused and said so', function (): void {
    Livewire::test(CategoryVisibility::class)
        ->call('load', $this->category->getKey())
        ->set('visibilityMode', 'whitelist')
        ->assertSee(__('Choose at least one role or user, otherwise the setting is not saved.'))
        ->call('save', $this->category->getKey())
        ->assertReturned(false)
        ->assertDispatched('ts-ui:toast', title: __('The visibility of this category was not saved.'), description: __('Choose at least one role or user, otherwise the setting is not saved.'));
});

test('the form counts the articles that do not follow the setting', function (): void {
    $articles = collect(['public', 'public', 'whitelist', 'whitelist', 'blacklist'])
        ->map(function (string $mode): KnowledgeArticle {
            $article = KnowledgeArticle::factory()->create(['visibility_mode' => $mode, 'is_published' => true]);
            $article->categories()->attach($this->category->getKey());

            return $article;
        });
    // Own entries take over from the category
    $articles[2]->users()->attach($this->user->getKey(), ['permission_level' => 'read']);
    // An article the user may not see is not counted either
    $hidden = KnowledgeArticle::factory()->create(['visibility_mode' => 'whitelist', 'is_published' => true]);
    $hidden->categories()->attach($this->category->getKey());
    $hidden->roles()->attach($this->role->getKey(), ['permission_level' => 'read']);

    Livewire::test(CategoryVisibility::class)
        ->call('load', $this->category->getKey())
        ->assertSet('notFollowing', ['whitelist' => 4, 'blacklist' => 4])
        ->assertDontSee(__('Articles in this category that do not follow this setting: :count.', ['count' => 4]))
        ->set('visibilityMode', 'whitelist')
        ->assertSee(__('Articles in this category that do not follow this setting: :count.', ['count' => 4]));
});

test('changing the mode says how many articles open to everyone', function (string $mode): void {
    KnowledgeCategoryRole::query()->create([
        'category_id' => $this->category->getKey(),
        'role_id' => $this->role->getKey(),
        'visibility_mode' => 'whitelist',
    ]);
    KnowledgeCategoryRole::query()->create([
        'category_id' => $this->other->getKey(),
        'role_id' => $this->role->getKey(),
        'visibility_mode' => 'whitelist',
    ]);
    $this->user->assignRole($this->role);

    $follower = KnowledgeArticle::factory()->create(['visibility_mode' => 'whitelist', 'is_published' => true]);
    $follower->categories()->attach($this->category->getKey());
    // The other category keeps this one closed
    $covered = KnowledgeArticle::factory()->create(['visibility_mode' => 'whitelist', 'is_published' => true]);
    $covered->categories()->attach([$this->category->getKey(), $this->other->getKey()]);
    $public = KnowledgeArticle::factory()->create(['visibility_mode' => 'public', 'is_published' => true]);
    $public->categories()->attach($this->category->getKey());

    $warning = __('Articles that follow the current setting become visible to everyone. Of those you can see: :count.', ['count' => 1]);

    Livewire::test(CategoryVisibility::class)
        ->call('load', $this->category->getKey())
        ->assertDontSee($warning)
        ->set('visibilityMode', $mode)
        ->assertSee($warning)
        ->set('visibilityMode', 'whitelist')
        ->assertDontSee($warning);
})->with(['public', 'blacklist']);

test('another mode starts with empty lists, going back brings the stored ones', function (): void {
    KnowledgeCategoryRole::query()->create([
        'category_id' => $this->category->getKey(),
        'role_id' => $this->role->getKey(),
    ]);
    KnowledgeCategoryUser::query()->create([
        'category_id' => $this->category->getKey(),
        'user_id' => $this->user->getKey(),
    ]);

    Livewire::test(CategoryVisibility::class)
        ->call('load', $this->category->getKey())
        ->set('visibilityMode', 'blacklist')
        ->assertSet('roles', [])
        ->assertSet('users', [])
        ->set('visibilityMode', 'whitelist')
        ->assertSet('roles', [$this->role->getKey()])
        ->assertSet('users', [$this->user->getKey()]);
});

test('the form says when entries of users or edit permissions get lost', function (): void {
    KnowledgeCategoryRole::query()->create([
        'category_id' => $this->category->getKey(),
        'role_id' => $this->role->getKey(),
        'permission_level' => 'edit',
    ]);
    KnowledgeCategoryUser::query()->create([
        'category_id' => $this->category->getKey(),
        'user_id' => $this->user->getKey(),
    ]);
    $users = __('Saving removes existing user entries. An agent whose entry is removed loses this category.');
    $edit = __('Saving also removes the permission to edit articles of this category from roles or users.');

    Livewire::test(CategoryVisibility::class)
        ->call('load', $this->category->getKey())
        ->assertDontSee($users)
        ->assertDontSee($edit)
        ->set('users', [])
        ->assertSee($users)
        ->assertDontSee($edit)
        ->set('users', [$this->user->getKey()])
        ->set('roles', [])
        ->assertDontSee($users)
        ->assertSee($edit)
        ->set('visibilityMode', 'public')
        ->assertSee($users)
        ->assertSee($edit);
});

test('the form says that new articles start as public', function (): void {
    Livewire::test(CategoryVisibility::class)
        ->call('load', $this->category->getKey())
        ->set('visibilityMode', 'whitelist')
        ->assertSee(__('New articles start as Public.'));
});

test('a refusal names its own reason', function (): void {
    $missing = __('Choose at least one role or user, otherwise the setting is not saved.');
    $component = Livewire::test(CategoryVisibility::class)
        ->call('load', $this->category->getKey())
        ->set('visibilityMode', 'whitelist');

    denyCategoryVisibility();

    $component->call('save', $this->category->getKey())
        ->assertReturned(false)
        ->assertDispatched('ts-ui:toast', fn (string $event, array $params): bool => filled($params['description'])
            && $params['description'] !== $missing);

    Permission::query()->where('name', 'action.knowledge_category_visibility.update')->delete();
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    $this->category->delete();

    $component->call('save', $this->category->getKey())
        ->assertReturned(false)
        ->assertDispatched('ts-ui:toast', fn (string $event, array $params): bool => filled($params['description'])
            && $params['description'] !== $missing);
});

test('nobody reads or writes the setting without the permission', function (): void {
    denyCategoryVisibility();
    KnowledgeCategoryUser::query()->create([
        'category_id' => $this->category->getKey(),
        'user_id' => $this->user->getKey(),
    ]);

    Livewire::test(CategoryVisibility::class)
        ->call('load', $this->category->getKey())
        ->assertForbidden();

    Livewire::test(CategoryVisibility::class)
        ->set('visibilityMode', 'whitelist')
        ->set('roles', [$this->role->getKey()])
        ->call('save', $this->category->getKey())
        ->assertReturned(false);

    expect(KnowledgeCategoryRole::query()->count())->toBe(0);
});

test('the loaded category can not be set from the client', function (): void {
    Livewire::test(CategoryVisibility::class)->set('categoryId', $this->category->getKey());
})->throws(CannotUpdateLockedPropertyException::class);

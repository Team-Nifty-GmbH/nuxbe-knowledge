<?php

use FluxErp\Models\Language;
use FluxErp\Models\Role;
use FluxErp\Models\Tenant;
use FluxErp\Models\User;
use Illuminate\Support\Facades\Context;
use Livewire\Livewire;
use TeamNiftyGmbH\NuxbeKnowledge\Actions\KnowledgeArticle\CreateKnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Actions\KnowledgeArticle\UpdateKnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Livewire\Knowledge;
use TeamNiftyGmbH\NuxbeKnowledge\Mcp\Servers\KnowledgeServer;
use TeamNiftyGmbH\NuxbeKnowledge\Mcp\Tools\CreateKnowledgeArticleTool;
use TeamNiftyGmbH\NuxbeKnowledge\Mcp\Tools\SearchKnowledgeTool;
use TeamNiftyGmbH\NuxbeKnowledge\Mcp\Tools\ShowKnowledgeArticleTool;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticle;

beforeEach(function (): void {
    $this->language = Language::factory()->create();
    $this->hotel = Tenant::factory()->create(['name' => 'Hotel']);
    $this->apartments = Tenant::factory()->create(['name' => 'Apartments']);

    $this->hotelArticle = KnowledgeArticle::factory()->create(['title' => 'Fruehstueck Hotel']);
    $this->hotelArticle->tenants()->sync([$this->hotel->getKey()]);

    $this->apartmentArticle = KnowledgeArticle::factory()->create(['title' => 'Fruehstueck Apartments']);
    $this->apartmentArticle->tenants()->sync([$this->apartments->getKey()]);

    $this->sharedArticle = KnowledgeArticle::factory()->create(['title' => 'Fruehstueck allgemein']);
});

function tenantUser(mixed $test, array $tenants): User
{
    $user = User::factory()->create(['language_id' => $test->language->getKey()]);
    $user->tenants()->sync($tenants);
    Context::forget('user_tenant_ids');

    return $user;
}

test('a user confined to a tenant sees its articles and the ones without tenant', function (): void {
    $this->actingAs(tenantUser($this, [$this->apartments->getKey()]));

    expect(KnowledgeArticle::query()->pluck('title')->all())
        ->toEqualCanonicalizing(['Fruehstueck allgemein', 'Fruehstueck Apartments']);
});

test('a user without tenant assignment sees every article', function (): void {
    $this->actingAs(tenantUser($this, []));

    expect(KnowledgeArticle::query()->count())->toBe(3);
});

test('search-knowledge only returns articles of the user tenants', function (): void {
    KnowledgeServer::actingAs(tenantUser($this, [$this->apartments->getKey()]))
        ->tool(SearchKnowledgeTool::class, ['query' => 'Fruehstueck'])
        ->assertOk()
        ->assertSee('Fruehstueck Apartments')
        ->assertSee('Fruehstueck allgemein')
        ->assertDontSee('Fruehstueck Hotel');
});

test('show-knowledge-article refuses an article of another tenant', function (): void {
    $user = tenantUser($this, [$this->apartments->getKey()]);

    KnowledgeServer::actingAs($user)
        ->tool(ShowKnowledgeArticleTool::class, ['id' => $this->hotelArticle->getKey()])
        ->assertHasErrors();

    KnowledgeServer::actingAs($user)
        ->tool(ShowKnowledgeArticleTool::class, ['id' => $this->apartmentArticle->getKey()])
        ->assertOk()
        ->assertSee('Fruehstueck Apartments');
});

test('the actions assign and replace the tenants of an article', function (): void {
    $article = CreateKnowledgeArticle::make([
        'title' => 'Check in',
        'tenants' => [$this->hotel->getKey()],
    ])->validate()->execute();

    expect($article->tenants()->pluck('id')->all())->toBe([$this->hotel->getKey()]);

    UpdateKnowledgeArticle::make([
        'id' => $article->getKey(),
        'tenants' => [],
    ])->validate()->execute();

    expect($article->tenants()->count())->toBe(0);
});

test('create-knowledge-article takes the tenants of the article', function (): void {
    $user = User::factory()->create(['language_id' => $this->language->getKey()]);

    KnowledgeServer::actingAs($user)
        ->tool(CreateKnowledgeArticleTool::class, [
            'title' => 'Anreise',
            'content_markdown' => 'Schluessel im Kasten',
            'tenants' => [$this->apartments->getKey()],
        ])
        ->assertOk();

    expect(KnowledgeArticle::query()->where('title', 'Anreise')->sole()->tenants()->pluck('id')->all())
        ->toBe([$this->apartments->getKey()]);
});

test('the wiki edits the tenants of an article', function (): void {
    $admin = User::factory()->create(['language_id' => $this->language->getKey()]);
    $admin->assignRole(Role::findOrCreate('Super Admin', 'web'));

    Livewire::actingAs($admin)
        ->test(Knowledge::class)
        ->call('selectArticle', $this->hotelArticle->getKey())
        ->call('editArticle')
        ->assertSet('articleForm.tenants', [$this->hotel->getKey()])
        ->assertSee(__('Tenants'))
        ->set('articleForm.tenants', [$this->apartments->getKey()])
        ->call('saveArticle')
        ->assertHasNoErrors();

    expect($this->hotelArticle->tenants()->pluck('id')->all())->toBe([$this->apartments->getKey()]);
});

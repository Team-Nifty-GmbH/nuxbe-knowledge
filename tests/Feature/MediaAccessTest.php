<?php

use FluxErp\Models\Language;
use FluxErp\Models\Permission;
use FluxErp\Models\Tenant;
use FluxErp\Models\User;
use Illuminate\Support\Facades\Context;
use TeamNiftyGmbH\NuxbeKnowledge\Actions\KnowledgeArticle\UpdateKnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticle;

beforeEach(function (): void {
    $this->user = User::factory()->create(['language_id' => Language::factory()->create()->getKey()]);
    $this->actingAs($this->user, 'web');

    $this->allows = fn (KnowledgeArticle $article): bool => (bool) KnowledgeArticle::query()
        ->whereKey($article->getKey())
        ->first()
        ?->allowsMediaAccess();
});

test('whoever may read an article may read its files', function (): void {
    $article = KnowledgeArticle::factory()->create(['is_published' => true, 'visibility_mode' => 'whitelist']);
    $article->users()->attach(
        User::factory()->create(['language_id' => $this->user->language_id])->getKey(),
        ['permission_level' => 'read']
    );

    expect(($this->allows)($article))->toBeFalse();

    $article->users()->attach($this->user->getKey(), ['permission_level' => 'read']);

    expect(($this->allows)($article))->toBeTrue();
});

test('the files of a draft are for editors', function (): void {
    $permission = Permission::findOrCreate('action.'.UpdateKnowledgeArticle::name(), 'web');
    $draft = KnowledgeArticle::factory()->create(['is_published' => false, 'visibility_mode' => 'public']);
    $draft->newQuery()->whereKey($draft->getKey())->toBase()->update(['created_by' => null]);

    expect(($this->allows)($draft))->toBeFalse();

    $this->user->givePermissionTo($permission);

    expect(($this->allows)($draft))->toBeTrue();
});

test('the files of an article of another tenant stay closed', function (): void {
    [$own, $foreign] = Tenant::factory()->count(2)->create()->map(function (Tenant $tenant): KnowledgeArticle {
        $article = KnowledgeArticle::factory()->create(['is_published' => true, 'visibility_mode' => 'public']);
        $article->tenants()->sync([$tenant->getKey()]);

        return $article;
    })->all();
    $this->user->tenants()->sync($own->tenants()->pluck('tenants.id')->all());
    Context::forget('user_tenant_ids');

    expect(($this->allows)($foreign))->toBeFalse()
        ->and(($this->allows)($own))->toBeTrue();
});

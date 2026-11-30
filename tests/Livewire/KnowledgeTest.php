<?php

use FluxErp\Models\Language;
use FluxErp\Models\User;
use Livewire\Livewire;
use TeamNiftyGmbH\NuxbeKnowledge\Livewire\Knowledge;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticle;

test('knowledge component can render', function (): void {
    $language = Language::factory()->create();
    $user = User::factory()->create([
        'language_id' => $language->getKey(),
    ]);

    Livewire::actingAs($user)
        ->test(Knowledge::class)
        ->assertStatus(200);
});

test('article view renders heading anchors', function (): void {
    $language = Language::factory()->create();
    $user = User::factory()->create([
        'language_id' => $language->getKey(),
    ]);

    $article = KnowledgeArticle::factory()->create([
        'content' => '<h2>Dunning Levels</h2><p>body</p>',
        'is_published' => true,
    ]);

    Livewire::actingAs($user)
        ->test(Knowledge::class)
        ->call('selectArticle', $article->getKey())
        ->assertSeeHtml('id="dunning-levels"')
        ->assertSeeHtml('<a href="#dunning-levels" class="heading-anchor" data-heading-anchor>#</a>');
});

test('saving an article the user may see but not edit is refused', function (): void {
    $language = Language::factory()->create();
    $user = User::factory()->create(['language_id' => $language->getKey()]);
    $article = KnowledgeArticle::factory()->create(['title' => 'Fremd', 'visibility_mode' => 'public']);

    Livewire::actingAs($user)
        ->test(Knowledge::class)
        ->call('selectArticle', $article->getKey())
        ->assertSet('canEdit', false)
        ->set('articleForm.title', 'Überschrieben')
        ->call('saveArticle');

    expect($article->fresh()->title)->toBe('Fremd');
});

test('deleting an article the user may see but not edit is refused', function (): void {
    $language = Language::factory()->create();
    $user = User::factory()->create(['language_id' => $language->getKey()]);
    $article = KnowledgeArticle::factory()->create(['visibility_mode' => 'public']);

    Livewire::actingAs($user)
        ->test(Knowledge::class)
        ->call('selectArticle', $article->getKey())
        ->call('deleteArticle');

    expect(KnowledgeArticle::query()->whereKey($article->getKey())->exists())->toBeTrue();
});

test('the author can save their own public article', function (): void {
    $language = Language::factory()->create();
    $user = User::factory()->create(['language_id' => $language->getKey()]);
    $this->actingAs($user);
    $article = KnowledgeArticle::factory()->create([
        'title' => 'Eigen',
        'visibility_mode' => 'public',
    ]);

    Livewire::actingAs($user)
        ->test(Knowledge::class)
        ->call('selectArticle', $article->getKey())
        ->assertSet('canEdit', true)
        ->set('articleForm.title', 'Eigen geändert')
        ->call('saveArticle');

    expect($article->fresh()->title)->toBe('Eigen geändert');
});

test('an editor can reveal unpublished drafts in the tree', function (): void {
    $language = Language::factory()->create();
    $user = User::factory()->create(['language_id' => $language->getKey()]);

    KnowledgeArticle::factory()->create([
        'title' => 'Geheimer Entwurf',
        'is_published' => false,
        'visibility_mode' => 'public',
    ]);

    Livewire::actingAs($user)
        ->test(Knowledge::class)
        // A draft stays hidden in the normal tree...
        ->assertDontSee('Geheimer Entwurf')
        // ...until an editor asks to see drafts.
        ->set('showDrafts', true)
        ->assertSee('Geheimer Entwurf');
});

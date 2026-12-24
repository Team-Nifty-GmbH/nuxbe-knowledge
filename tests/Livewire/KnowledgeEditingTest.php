<?php

use FluxErp\Models\Language;
use FluxErp\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Session;
use Livewire\Livewire;
use TeamNiftyGmbH\NuxbeKnowledge\Livewire\Knowledge;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticleVersion;

beforeEach(function (): void {
    $this->language = Language::factory()->create(['is_default' => true]);
    $this->user = User::factory()->create(['language_id' => $this->language->getKey()]);
});

function editableArticle(mixed $test, array $attributes = []): KnowledgeArticle
{
    $article = KnowledgeArticle::factory()->create($attributes + ['is_published' => true]);
    $article->users()->attach($test->user->getKey(), ['permission_level' => 'edit']);

    return $article;
}

test('cancel throws the unsaved edits away', function (): void {
    $article = editableArticle($this, ['title' => 'Saved title']);

    Livewire::actingAs($this->user)
        ->test(Knowledge::class)
        ->call('editArticle', $article->getKey())
        ->set('articleForm.title', 'Unsaved title')
        ->call('cancelEdit')
        ->assertSet('editing', false)
        ->assertSet('articleForm.title', 'Saved title');
});

test('switching the language keeps the edit mode', function (): void {
    $other = Language::factory()->create(['is_default' => false]);
    $article = editableArticle($this);

    Livewire::actingAs($this->user)
        ->test(Knowledge::class)
        ->call('editArticle', $article->getKey())
        ->set('languageId', $other->getKey())
        ->call('switchLanguage')
        ->assertSet('editing', true);
});

test('the language shown is the language edits are saved in', function (): void {
    $userLanguage = Language::factory()->create(['is_default' => false, 'language_code' => app()->getLocale()]);
    $this->user->update(['language_id' => $userLanguage->getKey()]);
    $article = editableArticle($this, ['content' => '<p>Base text</p>']);

    Livewire::actingAs($this->user)
        ->test(Knowledge::class)
        ->assertSet('languageId', $userLanguage->getKey())
        ->call('editArticle', $article->getKey())
        ->set('articleForm.content', '<p>Translated text</p>')
        ->call('saveArticle');

    Session::forget('selectedLanguageId');
    app()->setLocale('xx');

    expect(KnowledgeArticle::query()->whereKey($article->getKey())->toBase()->value('content'))
        ->toBe('<p>Base text</p>');
});

test('a link to an article the user may not see ends on the empty state', function (): void {
    $article = KnowledgeArticle::factory()->create(['is_published' => true, 'visibility_mode' => 'whitelist']);
    $article->users()->attach(User::factory()->create(['language_id' => $this->language->getKey()])->getKey(), ['permission_level' => 'read']);

    Livewire::actingAs($this->user)
        ->withQueryParams(['selectedArticleId' => $article->getKey()])
        ->test(Knowledge::class)
        ->assertSet('selectedArticleId', null);
});

test('the version list of one article is not kept for the next and carries no content', function (): void {
    $first = editableArticle($this);
    $second = editableArticle($this);

    KnowledgeArticleVersion::factory()->create([
        'knowledge_article_id' => $first->getKey(),
        'content' => '<p>Long body</p>',
    ]);

    $component = Livewire::actingAs($this->user)
        ->test(Knowledge::class)
        ->call('selectArticle', $first->getKey())
        ->call('loadVersions');

    expect($component->get('versions'))->toHaveCount(1)
        ->and($component->get('versions')[0])->not->toHaveKey('content');

    $component->call('selectArticle', $second->getKey())
        ->assertSet('versions', [])
        ->assertSet('comparisonVersions', []);
});

test('an uploaded scan is listed at the article', function (): void {
    $article = editableArticle($this);

    Livewire::actingAs($this->user)
        ->test(Knowledge::class)
        ->call('selectArticle', $article->getKey())
        ->set('scanUpload', UploadedFile::fake()->image('delivery-note.png', 600, 800))
        ->call('uploadScan')
        ->assertSee('delivery-note.png');
});

test('the manual keeps the chapter when the language changes on a chapter index', function (): void {
    $german = Language::factory()->create(['is_default' => false, 'language_code' => 'de']);
    $english = Language::factory()->create(['is_default' => false, 'language_code' => 'en']);
    Session::put('selectedLanguageId', $german->getKey());

    Livewire::actingAs($this->user)
        ->test(Knowledge::class)
        ->call('selectPackageDoc', 'nuxbe-knowledge', '1-lesen/0-index.md')
        ->set('languageId', $english->getKey())
        ->call('switchLanguage')
        ->assertSet('selectedPackageDoc.path', '1-reading/0-index.md');
});

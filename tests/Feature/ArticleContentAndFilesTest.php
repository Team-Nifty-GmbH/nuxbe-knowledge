<?php

use FluxErp\Contracts\ExcludedFromSearch;
use FluxErp\Models\Language;
use FluxErp\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use TeamNiftyGmbH\NuxbeKnowledge\Actions\KnowledgeArticle\CreateKnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Actions\KnowledgeArticle\UpdateKnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Livewire\Knowledge;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticleVersion;
use TeamNiftyGmbH\NuxbeKnowledge\Support\KnowledgeManager;

beforeEach(function (): void {
    Storage::fake('local');
    Storage::fake('public');

    $this->language = Language::factory()->create(['is_default' => true]);
    $this->user = User::factory()->create(['language_id' => $this->language->getKey()]);
    $this->stranger = User::factory()->create(['language_id' => $this->language->getKey()]);

    $this->article = KnowledgeArticle::factory()->create(['is_published' => true, 'visibility_mode' => 'whitelist']);
    $this->article->users()->attach($this->user->getKey(), ['permission_level' => 'edit']);
});

test('articles and versions are only found through the search of the wiki', function (string $model): void {
    expect($model)->toImplement(ExcludedFromSearch::class);
})->with([
    'article' => [KnowledgeArticle::class],
    'version' => [KnowledgeArticleVersion::class],
]);

test('the download serves the files of the open article', function (): void {
    $media = $this->article->addMedia(UploadedFile::fake()->create('plan.pdf', 10, 'application/pdf'))
        ->toMediaCollection('attachments');
    $other = KnowledgeArticle::factory()->create()
        ->addMedia(UploadedFile::fake()->create('other.pdf', 10, 'application/pdf'))
        ->toMediaCollection('attachments');

    Livewire::actingAs($this->user)
        ->test(Knowledge::class)
        ->call('selectArticle', $this->article->getKey())
        ->call('download', $media->getKey())
        ->assertFileDownloaded('plan.pdf')
        ->call('download', $other->getKey())
        ->assertForbidden();
});

test('article content is filtered on save and on output', function (): void {
    $this->actingAs($this->user);

    $created = CreateKnowledgeArticle::make([
        'title' => 'Created',
        'content' => '<p>Text</p><script>x</script><img src="x" onerror="x">',
    ])->validate()->execute();

    UpdateKnowledgeArticle::make([
        'id' => $this->article->getKey(),
        'content' => '<p onclick="x">Text</p><iframe src="https://example.com"></iframe>',
    ])->validate()->execute();

    expect($created->content)->not->toContain('<script')->not->toContain('onerror')
        ->and($this->article->fresh()->content)->not->toContain('onclick')->not->toContain('<iframe');

    KnowledgeArticle::query()->whereKey($this->article->getKey())->toBase()
        ->update(['content' => '<p>Old</p><script>y</script>']);

    Livewire::actingAs($this->user)
        ->test(Knowledge::class)
        ->call('selectArticle', $this->article->getKey())
        ->assertDontSeeHtml('<script>y</script>');
});

test('a large image pasted into the text survives saving and reading', function (): void {
    $image = 'data:image/png;base64,'.str_repeat('iVBO', 500000);
    $this->actingAs($this->user);

    UpdateKnowledgeArticle::make([
        'id' => $this->article->getKey(),
        'content' => '<p>Text</p><img src="'.$image.'" onerror="x"><p>End</p>',
    ])->validate()->execute();

    expect($this->article->fresh()->content === '<p>Text</p><img src="'.$image.'" /><p>End</p>')->toBeTrue();
});

test('pictures, pdf, audio and video open in the page, other files are downloaded', function (): void {
    $media = $this->article->addMedia(UploadedFile::fake()->createWithContent('page.html', '<p>Page</p>'))
        ->toMediaCollection('attachments');

    $response = $this->actingAs($this->user, 'web')
        ->get(route('knowledge.media', ['media' => $media->getKey(), 'filename' => $media->file_name]))
        ->assertOk();

    expect($response->headers->get('Content-Disposition'))->toStartWith('attachment')
        ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff');
});

test('the manual asset route serves the pictures of the manuals', function (): void {
    $this->actingAs($this->user, 'web')
        ->get(route('knowledge.docs.asset', ['package' => 'nuxbe-knowledge', 'path' => 'STRUCTURE.md']))
        ->assertNotFound();

    $this->actingAs($this->user, 'web')
        ->get(route('knowledge.docs.asset', ['package' => 'nuxbe-knowledge', 'path' => 'de/0-index.md']))
        ->assertNotFound();

    $image = collect(glob(__DIR__.'/../../docs/de/screenshots/*.jpg'))->first();

    app(KnowledgeManager::class)->registerDocs(package: 'gone', path: '/nonexistent-docs-folder', label: 'Gone');

    $this->actingAs($this->user, 'web')
        ->get(route('knowledge.docs.asset', ['package' => 'gone', 'path' => ltrim(realpath($image), '/')]))
        ->assertNotFound();

    $this->actingAs($this->user, 'web')
        ->get(route('knowledge.docs.asset', ['package' => 'nuxbe-knowledge', 'path' => 'de/screenshots/'.basename($image)]))
        ->assertOk();

    app(KnowledgeManager::class)->savePackageSetting('nuxbe-knowledge', 'whitelist', [], [$this->stranger->getKey()]);

    $this->actingAs($this->user, 'web')
        ->get(route('knowledge.docs.asset', ['package' => 'nuxbe-knowledge', 'path' => 'de/screenshots/'.basename($image)]))
        ->assertNotFound();
});

test('the page state holds the fields of the article only', function (): void {
    $snapshot = Livewire::actingAs($this->user)
        ->test(Knowledge::class)
        ->call('selectArticle', $this->article->getKey())
        ->snapshot;

    expect(json_encode($snapshot))->not->toContain($this->user->email);
});

test('the wiki routes ask for the two factor setup like the core pages', function (string $name): void {
    expect(Route::getRoutes()->getByName($name)->gatherMiddleware())->toContain('2fa.setup');
})->with(['knowledge', 'knowledge.media', 'knowledge.docs.asset', 'knowledge.palette-search']);

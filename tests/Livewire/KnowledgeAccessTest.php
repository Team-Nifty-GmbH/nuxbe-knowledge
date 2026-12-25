<?php

use FluxErp\Models\Language;
use FluxErp\Models\Permission;
use FluxErp\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Permission\Models\Role;
use TeamNiftyGmbH\NuxbeKnowledge\Livewire\Knowledge;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticleVersion;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgePackageSetting;
use TeamNiftyGmbH\NuxbeKnowledge\Support\KnowledgeManager;

beforeEach(function (): void {
    $this->language = Language::factory()->create();
    $this->user = User::factory()->create(['language_id' => $this->language->getKey()]);

    app(KnowledgeManager::class)->registerDocs(
        package: 'test-package',
        path: __DIR__.'/../fixtures',
        label: 'Test Package',
    );
});

test('package settings can not be saved without the super admin role', function (): void {
    Livewire::actingAs($this->user)
        ->test(Knowledge::class)
        ->call('openPackageSettings', 'test-package')
        ->assertForbidden();

    Livewire::actingAs($this->user)
        ->test(Knowledge::class)
        ->call('savePackageSettings')
        ->assertForbidden();

    expect(KnowledgePackageSetting::query()->where('package', 'test-package')->exists())->toBeFalse();
});

test('package settings package can not be set from the client', function (): void {
    Livewire::actingAs($this->user)
        ->test(Knowledge::class)
        ->set('packageSettingsPackage', 'test-package');
})->throws(CannotUpdateLockedPropertyException::class);

test('a super admin saves package settings', function (): void {
    $this->user->assignRole(Role::findOrCreate('Super Admin', 'web'));

    Livewire::actingAs($this->user)
        ->test(Knowledge::class)
        ->call('openPackageSettings', 'test-package')
        ->set('packageVisibilityMode', 'whitelist')
        ->call('savePackageSettings')
        ->assertOk();

    expect(KnowledgePackageSetting::query()->where('package', 'test-package')->value('visibility_mode'))
        ->toBe('whitelist');
});

test('versions of an article the user may not see can not be compared or restored', function (): void {
    $hidden = KnowledgeArticle::factory()->whitelist()->create(['title' => 'Geheim']);
    $hidden->users()->attach(User::factory()->create(['language_id' => $this->language->getKey()]), ['permission_level' => 'read']);
    $secret = KnowledgeArticleVersion::factory()->create([
        'knowledge_article_id' => $hidden->getKey(),
        'title' => 'Geheim',
        'content' => '<p>geheimer Inhalt</p>',
    ]);

    $visible = KnowledgeArticle::factory()->create(['title' => 'Offen']);
    $own = KnowledgeArticleVersion::factory()->create(['knowledge_article_id' => $visible->getKey()]);

    Livewire::actingAs($this->user)
        ->test(Knowledge::class)
        ->call('selectArticle', $visible->getKey())
        ->call('compareVersions', $own->getKey(), $secret->getKey())
        ->assertSet('comparisonVersions', [])
        ->call('restoreVersion', $secret->getKey())
        ->assertSet('articleForm.title', 'Offen')
        ->assertSet('articleForm.content', null)
        ->assertDontSeeHtml('geheimer Inhalt');
});

test('versions of the selected article can be compared and restored', function (): void {
    $article = KnowledgeArticle::factory()->create(['title' => 'Aktuell']);
    $a = KnowledgeArticleVersion::factory()->create(['knowledge_article_id' => $article->getKey(), 'title' => 'Alt A']);
    $b = KnowledgeArticleVersion::factory()->create(['knowledge_article_id' => $article->getKey(), 'title' => 'Alt B']);

    $component = Livewire::actingAs($this->user)
        ->test(Knowledge::class)
        ->call('selectArticle', $article->getKey())
        ->call('compareVersions', $a->getKey(), $b->getKey())
        ->call('restoreVersion', $a->getKey())
        ->assertSet('articleForm.title', 'Alt A');

    expect(data_get($component->get('comparisonVersions'), 'b.title'))->toBe('Alt B');
});

test('saving attachments can not delete media of another record', function (): void {
    $this->actingAs($this->user);
    $article = KnowledgeArticle::factory()->create();
    $foreign = KnowledgeArticle::factory()->create();
    $foreignMedia = $foreign->addMedia(UploadedFile::fake()->create('fremd.pdf', 10, 'application/pdf'))
        ->toMediaCollection('attachments');

    Livewire::actingAs($this->user)
        ->test(Knowledge::class)
        ->call('selectArticle', $article->getKey())
        ->set('attachments.stagedFiles', [['id' => $foreignMedia->getKey(), 'shouldDelete' => true]])
        ->call('saveArticle');

    expect(Media::query()->whereKey($foreignMedia->getKey())->exists())->toBeTrue();
});

test('saving attachments can not attach an arbitrary server file', function (): void {
    $this->actingAs($this->user);
    $article = KnowledgeArticle::factory()->create();
    $path = tempnam(sys_get_temp_dir(), 'knowledge');
    file_put_contents($path, 'secret');

    Livewire::actingAs($this->user)
        ->test(Knowledge::class)
        ->call('selectArticle', $article->getKey())
        ->set('attachments.stagedFiles', [['name' => 'secret', 'file_name' => 'secret.txt', 'media' => $path]])
        ->call('saveArticle');

    expect($article->getMedia('attachments'))->toHaveCount(0)
        ->and(file_exists($path))->toBeTrue();

    @unlink($path);
});

test('saving attachments uploads new files and deletes own ones', function (): void {
    Storage::fake('public');
    $this->actingAs($this->user);
    $article = KnowledgeArticle::factory()->create();
    $old = $article->addMedia(UploadedFile::fake()->create('alt.pdf', 10, 'application/pdf'))
        ->toMediaCollection('attachments');

    $component = Livewire::actingAs($this->user)
        ->test(Knowledge::class)
        ->call('selectArticle', $article->getKey())
        ->set('attachments.file', [UploadedFile::fake()->create('neu.pdf', 10, 'application/pdf')]);

    $staged = collect($component->get('attachments.stagedFiles'))
        ->map(fn (array $file): array => ($file['id'] ?? null) === $old->getKey() ? [...$file, 'shouldDelete' => true] : $file)
        ->all();

    $component->set('attachments.stagedFiles', $staged)->call('saveArticle');

    expect($article->fresh()->getMedia('attachments')->pluck('file_name')->all())->toBe(['neu.pdf']);
});

test('a locked article can not be saved through the wiki', function (): void {
    $this->actingAs($this->user);
    $article = KnowledgeArticle::factory()->create(['title' => 'Gesperrt', 'is_locked' => true]);

    Livewire::actingAs($this->user)
        ->test(Knowledge::class)
        ->call('selectArticle', $article->getKey())
        ->set('articleForm.title', 'Geändert')
        ->call('saveArticle');

    expect($article->fresh()->title)->toBe('Gesperrt');
});

test('a draft can not be opened by a user who may not edit articles', function (): void {
    $draft = KnowledgeArticle::factory()->unpublished()->create(['title' => 'Entwurf']);
    Permission::findOrCreate('action.knowledge_article.update');

    Livewire::actingAs($this->user)
        ->test(Knowledge::class)
        ->call('selectArticle', $draft->getKey())
        ->assertSet('selectedArticleId', null);

    $this->user->givePermissionTo('action.knowledge_article.update');

    Livewire::actingAs($this->user->fresh())
        ->test(Knowledge::class)
        ->call('selectArticle', $draft->getKey())
        ->assertSet('selectedArticleId', $draft->getKey())
        ->assertSet('canEdit', false);
});

test('a non numeric attachment id can not delete media of another record', function (): void {
    $this->actingAs($this->user);
    $foreign = KnowledgeArticle::factory()->create();
    $foreignMedia = $foreign->addMedia(UploadedFile::fake()->create('fremd.pdf', 10, 'application/pdf'))
        ->toMediaCollection('attachments');
    // true becomes 1 on the form's int id, so the foreign file has to be media 1
    if ($foreignMedia->getKey() !== 1) {
        DB::table('media')->where('id', 1)->delete();
        DB::table('media')->where('id', $foreignMedia->getKey())->update(['id' => 1]);
    }
    $article = KnowledgeArticle::factory()->create();
    $article->addMedia(UploadedFile::fake()->create('eigen.pdf', 10, 'application/pdf'))->toMediaCollection('attachments');

    Livewire::actingAs($this->user)
        ->test(Knowledge::class)
        ->call('selectArticle', $article->getKey())
        ->set('attachments.stagedFiles', [['id' => true, 'shouldDelete' => true], ['id' => $foreignMedia->getKey().'x', 'shouldDelete' => true]])
        ->call('saveArticle');

    expect(DB::table('media')->where('id', 1)->value('model_id'))->toBe($foreign->getKey());
});

test('scans and editor images can not be added to a locked article', function (): void {
    $this->actingAs($this->user);
    $article = KnowledgeArticle::factory()->create(['is_locked' => true]);

    Livewire::actingAs($this->user)
        ->test(Knowledge::class)
        ->call('selectArticle', $article->getKey())
        ->assertSet('canEdit', false)
        ->set('scanUpload', UploadedFile::fake()->image('scan.png', 100, 100))
        ->call('uploadScan')
        ->set('editorImage', UploadedFile::fake()->image('bild.png', 100, 100))
        ->call('processEditorImage');

    expect($article->fresh()->getMedia('scans'))->toHaveCount(0)
        ->and($article->fresh()->getMedia('editor-images'))->toHaveCount(0);
});

test('the author opens their own draft without the update permission', function (): void {
    Permission::findOrCreate('action.knowledge_article.update');
    $this->actingAs($this->user);
    $draft = KnowledgeArticle::factory()->unpublished()->create();

    Livewire::actingAs($this->user)
        ->test(Knowledge::class)
        ->call('selectArticle', $draft->getKey())
        ->assertSet('selectedArticleId', $draft->getKey())
        ->assertSet('canEdit', false);
});

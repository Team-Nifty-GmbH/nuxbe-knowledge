<?php

use FluxErp\Models\Contact;
use FluxErp\Models\Language;
use FluxErp\Models\Permission;
use FluxErp\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use TeamNiftyGmbH\NuxbeKnowledge\Livewire\Knowledge;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticleVersion;

beforeEach(function (): void {
    Storage::fake('local');
    Storage::fake('public');

    $language = Language::factory()->create();
    $this->user = User::factory()->create(['language_id' => $language->getKey()]);
    $this->stranger = User::factory()->create(['language_id' => $language->getKey()]);
});

function whitelistedArticleFor(User $user): KnowledgeArticle
{
    $article = KnowledgeArticle::factory()->create(['is_published' => true, 'visibility_mode' => 'whitelist']);
    $article->users()->attach($user->getKey(), ['permission_level' => 'edit']);

    return $article;
}

test('an editor image is stored on the private disk and linked through the wiki', function (): void {
    $article = whitelistedArticleFor($this->user);

    $url = Livewire::actingAs($this->user)
        ->test(Knowledge::class)
        ->call('selectArticle', $article->getKey())
        ->call('editArticle')
        ->set('editorImage', UploadedFile::fake()->image('diagram.png', 80, 60))
        ->instance()
        ->processEditorImage();

    $media = $article->fresh()->getFirstMedia('editor-images');

    expect($media->disk)->toBe('local')
        ->and(Storage::disk('local')->exists($media->getPathRelativeToRoot()))->toBeTrue()
        ->and(Storage::disk('public')->exists($media->getPathRelativeToRoot()))->toBeFalse()
        ->and($url)->toBe(route('knowledge.media', ['media' => $media->getKey(), 'filename' => 'diagram.png'], false));
});

test('attachments saved with an article are stored on the private disk', function (): void {
    $article = whitelistedArticleFor($this->user);

    Livewire::actingAs($this->user)
        ->test(Knowledge::class)
        ->call('selectArticle', $article->getKey())
        ->set('attachments.file', [UploadedFile::fake()->create('plan.pdf', 10, 'application/pdf')])
        ->call('saveArticle');

    $media = $article->fresh()->getFirstMedia('attachments');

    expect($media->file_name)->toBe('plan.pdf')
        ->and($media->disk)->toBe('local')
        ->and(Storage::disk('public')->exists($media->getPathRelativeToRoot()))->toBeFalse();
});

test('the wiki serves an article file only to users who may read the article', function (): void {
    $article = whitelistedArticleFor($this->user);
    $media = $article->addMedia(UploadedFile::fake()->image('diagram.png', 80, 60))
        ->toMediaCollection('editor-images');
    $url = route('knowledge.media', ['media' => $media->getKey(), 'filename' => $media->file_name]);

    $this->actingAs($this->user, 'web')->get($url)->assertOk();
    $this->actingAs($this->stranger, 'web')->get($url)->assertNotFound();
});

test('the wiki route does not serve files of other records', function (): void {
    $contact = Contact::factory()->create();
    // an article that anyone may read, with the same key as the contact
    KnowledgeArticle::factory()->create([
        'id' => $contact->getKey(),
        'is_published' => true,
        'visibility_mode' => 'public',
    ]);
    $media = $contact->addMedia(UploadedFile::fake()->create('vertrag.pdf', 10, 'application/pdf'))
        ->toMediaCollection('default');

    $this->actingAs($this->user, 'web')
        ->get(route('knowledge.media', ['media' => $media->getKey(), 'filename' => $media->file_name]))
        ->assertNotFound();
});

test('the wiki route keeps drafts to their editors', function (): void {
    // once the permission exists, only users holding it count as editors
    Permission::findOrCreate('action.knowledge_article.update', 'web');
    $article = KnowledgeArticle::factory()->create(['is_published' => false, 'visibility_mode' => 'public']);
    $media = $article->addMedia(UploadedFile::fake()->image('diagram.png', 80, 60))
        ->toMediaCollection('editor-images');

    $this->actingAs($this->stranger, 'web')
        ->get(route('knowledge.media', ['media' => $media->getKey(), 'filename' => $media->file_name]))
        ->assertNotFound();
});

test('the wiki route needs a login', function (): void {
    $article = KnowledgeArticle::factory()->create(['is_published' => true, 'visibility_mode' => 'public']);
    $media = $article->addMedia(UploadedFile::fake()->image('diagram.png', 80, 60))
        ->toMediaCollection('editor-images');

    $this->get(route('knowledge.media', ['media' => $media->getKey(), 'filename' => $media->file_name]))
        ->assertRedirect();
});

test('existing public wiki files move to the private disk and article links follow', function (): void {
    $article = whitelistedArticleFor($this->user);
    $image = $article->addMedia(UploadedFile::fake()->image('diagram.png', 80, 60))
        ->toMediaCollection('editor-images', 'public');
    $attachment = $article->addMedia(UploadedFile::fake()->create('plan.pdf', 10, 'application/pdf'))
        ->toMediaCollection('attachments', 'public');
    $oldUrl = $image->getUrl();
    $article->update([
        'content' => '<p><img src="'.$oldUrl.'"></p>',
        'content_markdown' => '![diagram]('.$oldUrl.')',
    ]);
    $version = $article->versions()->create([
        'title' => $article->title,
        'content' => '<img src="'.$oldUrl.'">',
        'version_number' => 1,
    ]);
    $translationId = DB::table('attribute_translations')->insertGetId([
        'language_id' => Language::factory()->create()->getKey(),
        'model_type' => morph_alias(KnowledgeArticleVersion::class),
        'model_id' => $version->getKey(),
        'attribute' => 'content',
        'value' => '<img src="'.parse_url($oldUrl, PHP_URL_PATH).'">',
    ]);
    $contactFile = Contact::factory()->create()
        ->addMedia(UploadedFile::fake()->create('logo.png', 10, 'image/png'))
        ->toMediaCollection('default', 'public');

    (include __DIR__.'/../../database/migrations/2026_12_01_000001_move_knowledge_media_to_private_disk.php')->up();

    $newPath = route('knowledge.media', ['media' => $image->getKey(), 'filename' => 'diagram.png'], false);
    $newUrl = $newPath;
    $article->refresh();

    expect($image->fresh()->disk)->toBe('local')
        ->and($attachment->fresh()->disk)->toBe('local')
        ->and(Storage::disk('local')->exists($image->fresh()->getPathRelativeToRoot()))->toBeTrue()
        ->and(Storage::disk('public')->exists($image->getPathRelativeToRoot()))->toBeFalse()
        ->and(Storage::disk('public')->exists($attachment->getPathRelativeToRoot()))->toBeFalse()
        ->and($article->content)->toBe('<p><img src="'.$newUrl.'"></p>')
        ->and($article->content_markdown)->toBe('![diagram]('.$newUrl.')')
        ->and($version->fresh()->content)->toBe('<img src="'.$newUrl.'">')
        ->and(DB::table('attribute_translations')->where('id', $translationId)->value('value'))->toBe('<img src="'.$newPath.'">')
        ->and($contactFile->fresh()->disk)->toBe('public')
        ->and(Storage::disk('public')->exists($contactFile->getPathRelativeToRoot()))->toBeTrue();
});

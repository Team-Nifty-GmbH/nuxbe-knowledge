<?php

use FluxErp\Models\Language;
use FluxErp\Models\User;
use Illuminate\Support\Facades\Session;
use Livewire\Livewire;
use TeamNiftyGmbH\NuxbeKnowledge\Actions\KnowledgeArticle\UpdateKnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Livewire\Knowledge;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticle;

beforeEach(function (): void {
    $this->language = Language::factory()->create(['is_default' => true]);
    $this->user = User::factory()->create(['language_id' => $this->language->getKey()]);
    $this->article = KnowledgeArticle::factory()->create(['is_published' => true, 'visibility_mode' => 'whitelist']);
    $this->article->users()->attach($this->user->getKey(), ['permission_level' => 'edit']);

    // Written past the save, like the articles from before images went to the media library
    $this->setContent = fn (string $content): int => KnowledgeArticle::query()
        ->whereKey($this->article->getKey())
        ->toBase()
        ->update(['content' => $content]);
});

test('an article with many megabytes of pasted images opens as a small page', function (): void {
    ($this->setContent)(str_repeat(
        '<h2>Part</h2><img src="data:image/png;base64,'.str_repeat('iVBO', 250000).'">',
        33
    ));

    gc_collect_cycles();
    memory_reset_peak_usage();
    $before = memory_get_usage();

    $component = Livewire::actingAs($this->user)
        ->withQueryParams(['selectedArticleId' => $this->article->getKey()])
        ->test(Knowledge::class)
        ->assertSeeHtml('id="part-33"');

    expect(strlen($component->html()))->toBeLessThan(1_000_000)
        ->and(strlen(json_encode($component->snapshot)))->toBeLessThan(1_000_000)
        ->and(memory_get_peak_usage() - $before)->toBeLessThan(160 * 1024 * 1024);
});

test('a pasted image is served to readers of the article only', function (): void {
    $bytes = random_bytes(3000);
    ($this->setContent)('<img src="data:image/gif;base64,'.base64_encode(random_bytes(3000)).'"><img src="data:image/png;base64,'.base64_encode($bytes).'">');

    $html = Livewire::actingAs($this->user)
        ->test(Knowledge::class)
        ->call('selectArticle', $this->article->getKey())
        ->assertDontSeeHtml('data:image/png')
        ->html();

    preg_match_all('~/knowledge/articles/\d+/images/[a-f0-9]+~', $html, $links);
    expect($links[0])->toHaveCount(2);

    $response = $this->actingAs($this->user, 'web')
        ->get($links[0][1])
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($response->getContent() === $bytes)->toBeTrue();

    $this->get(substr($links[0][1], 0, -4).'0000')->assertNotFound();

    $stranger = User::factory()->create(['language_id' => $this->language->getKey()]);
    $this->actingAs($stranger, 'web')->get($links[0][1])->assertNotFound();
});

test('an svg on its own address cannot run scripts', function (): void {
    ($this->setContent)('<img src="data:image/svg+xml;base64,'.base64_encode('<svg><script>1</script></svg>').'">');

    $html = Livewire::actingAs($this->user)
        ->test(Knowledge::class)
        ->call('selectArticle', $this->article->getKey())
        ->assertDontSeeHtml('data:image/svg')
        ->html();

    preg_match('~/knowledge/articles/\d+/images/[a-f0-9]+~', $html, $link);

    $policy = $this->actingAs($this->user, 'web')
        ->get($link[0])
        ->assertOk()
        ->headers->get('Content-Security-Policy');

    expect($policy)->toContain("default-src 'none'")->toContain('sandbox');
});

test('saving without the text in the page state keeps the text', function (): void {
    ($this->setContent)('<p>Kept</p>');

    Livewire::actingAs($this->user)
        ->test(Knowledge::class)
        ->call('selectArticle', $this->article->getKey())
        ->assertSet('articleForm.content', null)
        ->set('articleForm.title', 'Renamed')
        ->call('saveArticle');

    expect($this->article->fresh())
        ->title->toBe('Renamed')
        ->content->toBe('<p>Kept</p>');
});

test('the editor gets links instead of embedded images and saving puts the images back', function (): void {
    // The editor drops images that sit in the text, whatever their size and type
    $small = 'data:image/svg+xml;base64,'.base64_encode('<svg></svg>');
    $large = 'data:image/png;base64,'.base64_encode(random_bytes(3000));
    $content = '<p>Text</p><img src="'.$large.'" /><img src="'.$small.'" />';
    ($this->setContent)($content);

    $component = Livewire::actingAs($this->user)
        ->test(Knowledge::class)
        ->call('editArticle', $this->article->getKey());

    $edited = $component->get('articleForm.content');
    expect($edited)->not->toContain('data:image')
        ->and(substr_count($edited, '/images/'))->toBe(2);

    // Saved as it was opened
    $component->call('saveArticle');
    expect($this->article->fresh()->content)->toBe($content);

    // Changed text, one image removed, and the absolute address a copy and paste leaves behind
    $component->call('editArticle')
        ->set('articleForm.content', '<p>New</p>'.str_replace('src="/', 'src="http://localhost/', strstr(strstr($edited, '<img'), '/><img', true)).'/>')
        ->call('saveArticle');
    expect($this->article->fresh()->content)->toBe('<p>New</p><img src="'.$large.'" />');

    $component->call('editArticle')
        ->set('articleForm.content', null)
        ->call('saveArticle');
    expect($this->article->fresh()->content)->toBeNull();
});

test('a save that fails keeps embedded images out of the editor', function (): void {
    $content = "<p>Text</p><img src='data:image/png;base64,".base64_encode(random_bytes(3000))."' />";
    ($this->setContent)($content);

    $component = Livewire::actingAs($this->user)
        ->test(Knowledge::class)
        ->call('editArticle', $this->article->getKey())
        ->set('articleForm.title', null)
        ->call('saveArticle')
        ->assertSet('editing', true);

    $edited = $component->get('articleForm.content');
    expect($edited)->toContain('/images/')
        ->and(json_encode($component->snapshot))->not->toContain('data:image');

    $component->set('articleForm.title', 'Title')
        ->set('articleForm.content', str_replace('Text', 'Changed', $edited))
        ->call('saveArticle');

    expect($this->article->fresh()->content)->toBe(str_replace(['Text', "'"], ['Changed', '"'], $content));
});

test('restoring a version brings back an image the article has lost', function (): void {
    $content = '<p>Old</p><img src="data:image/png;base64,'.base64_encode(random_bytes(3000)).'" />';
    $this->actingAs($this->user);
    $save = fn (string $text) => UpdateKnowledgeArticle::make(['id' => $this->article->getKey(), 'content' => $text])
        ->validate()
        ->execute();
    $save($content);
    $version = $this->article->versions()->first();
    $save('<p>Lost</p>');

    $component = Livewire::test(Knowledge::class)
        ->call('selectArticle', $this->article->getKey())
        ->call('restoreVersion', $version->getKey());

    expect($component->get('articleForm.content'))->toContain('/images/')->not->toContain('data:image');

    $component->call('saveArticle');
    expect($this->article->fresh()->content)->toBe($content);
});

test('a translation keeps its own images', function (): void {
    $other = Language::factory()->create(['is_default' => false]);
    $base = '<p>Base</p>';
    $translated = '<p>Translated</p><img src="data:image/png;base64,'.base64_encode(random_bytes(3000)).'" />';
    ($this->setContent)($base);

    Session::put('selectedLanguageId', $other->getKey());
    $this->actingAs($this->user);
    UpdateKnowledgeArticle::make(['id' => $this->article->getKey(), 'content' => $translated])->validate()->execute();

    $component = Livewire::test(Knowledge::class)
        ->set('languageId', $other->getKey())
        ->call('switchLanguage')
        ->call('editArticle', $this->article->getKey());

    $component->set('articleForm.content', str_replace('Translated', 'Changed', $component->get('articleForm.content')))
        ->call('saveArticle');

    expect($this->article->getAttributeTranslation('content', $other->getKey()))
        ->toBe(str_replace('Translated', 'Changed', $translated))
        ->and($this->article->fresh()->getRawOriginal('content'))->toBe($base);
});

test('the editor opens the text in the language shown, not in one chosen on another page', function (): void {
    $other = Language::factory()->create(['is_default' => false]);
    ($this->setContent)('<p>Base</p>');

    Session::put('selectedLanguageId', $other->getKey());
    $this->actingAs($this->user);
    UpdateKnowledgeArticle::make(['id' => $this->article->getKey(), 'content' => '<p>Translated</p>'])
        ->validate()
        ->execute();
    Session::put('selectedLanguageId', $this->language->getKey());

    $component = Livewire::actingAs($this->user)
        ->test(Knowledge::class)
        ->call('selectArticle', $this->article->getKey())
        ->assertSeeHtml('<p>Base</p>');

    Session::put('selectedLanguageId', $other->getKey());

    $component->call('editArticle')
        ->assertSet('articleForm.content', '<p>Base</p>');
});

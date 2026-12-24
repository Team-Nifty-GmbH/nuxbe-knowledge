<?php

use FluxErp\Models\Language;
use FluxErp\Models\Tenant;
use FluxErp\Models\User;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Session;
use TeamNiftyGmbH\NuxbeKnowledge\Actions\KnowledgeArticle\CreateKnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Actions\KnowledgeArticle\UpdateKnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Mcp\Concerns\ResolvesKnowledgeArticles;
use TeamNiftyGmbH\NuxbeKnowledge\Mcp\Servers\KnowledgeServer;
use TeamNiftyGmbH\NuxbeKnowledge\Mcp\Tools\CreateKnowledgeArticleTool;
use TeamNiftyGmbH\NuxbeKnowledge\Mcp\Tools\ShowKnowledgeDocTool;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticleVersion;
use TeamNiftyGmbH\NuxbeKnowledge\Support\KnowledgeManager;

beforeEach(function (): void {
    $this->language = Language::factory()->create(['is_default' => true]);
    $this->user = User::factory()->create(['language_id' => $this->language->getKey()]);
});

test('an update by a tenant bound user keeps the tenants that user cannot see', function (array $sent): void {
    $visible = Tenant::factory()->create();
    $hidden = Tenant::factory()->create();

    $article = KnowledgeArticle::factory()->create();
    $article->tenants()->sync([$visible->getKey(), $hidden->getKey()]);

    $this->user->tenants()->sync([$visible->getKey()]);
    Context::forget('user_tenant_ids');
    $this->actingAs($this->user);

    UpdateKnowledgeArticle::make([
        'id' => $article->getKey(),
        'tenants' => $sent ? [$visible->getKey()] : [],
    ])->validate()->execute();

    $kept = DB::table('knowledge_article_tenant')
        ->where('knowledge_article_id', $article->getKey())
        ->pluck('tenant_id')
        ->all();

    expect($kept)->toContain($hidden->getKey());
})->with([
    'own tenant kept' => [[true]],
    'selection cleared' => [[false]],
]);

test('the version of an edit in another language holds the text of that language', function (): void {
    $english = Language::factory()->create(['is_default' => false]);
    $article = KnowledgeArticle::factory()->create(['title' => 'Basis', 'content' => '<p>Basis</p>']);

    $this->actingAs($this->user);
    Session::put('selectedLanguageId', $english->getKey());

    UpdateKnowledgeArticle::make([
        'id' => $article->getKey(),
        'title' => 'Base',
        'content' => '<p>Second language</p>',
    ])->validate()->execute();

    $version = KnowledgeArticleVersion::query()
        ->where('knowledge_article_id', $article->getKey())
        ->orderByDesc('version_number')
        ->first();

    expect($version->content)->toBe('<p>Second language</p>')
        ->and($version->title)->toBe('Base');

    Session::forget('selectedLanguageId');

    expect($article->fresh()->content)->toBe('<p>Basis</p>')
        ->and($version->fresh()->content)->toBe('<p>Basis</p>')
        ->and($version->fresh()->title)->toBe('Basis');
});

test('a checklist and a table survive the way from markdown to html and back', function (): void {
    $this->actingAs($this->user);
    $tool = new class
    {
        use ResolvesKnowledgeArticles {
            markdownToHtml as public;
        }
    };

    $article = CreateKnowledgeArticle::make([
        'title' => 'List',
        'content' => $tool->markdownToHtml("- [x] done\n- [ ] open\n\n| Day | Open |\n|---|---|\n| Monday | 9 |"),
    ])->validate()->execute();

    expect($article->content)->toContain('[x] done')
        ->and($article->content_markdown)->toContain('| Monday | 9 |')->not->toContain('<table');
});

test('clearing the content also clears the markdown copy', function (): void {
    $article = KnowledgeArticle::factory()->create([
        'content' => '<p>Old text</p>',
        'content_markdown' => 'Old text',
    ]);

    $this->actingAs($this->user);

    UpdateKnowledgeArticle::make(['id' => $article->getKey(), 'content' => ''])
        ->validate()
        ->execute();

    expect($article->fresh()->content_markdown)->toBeNull();
});

test('markdown tables written through the tool become html tables', function (): void {
    KnowledgeServer::actingAs($this->user)
        ->tool(CreateKnowledgeArticleTool::class, [
            'title' => 'Opening hours',
            'content_markdown' => "| Day | Open |\n| --- | --- |\n| Monday | 9 |",
        ])
        ->assertOk();

    expect(KnowledgeArticle::query()->where('title', 'Opening hours')->value('content'))
        ->toContain('<table>');
});

test('a manual page read through the tool carries no heading anchor links', function (): void {
    KnowledgeServer::actingAs($this->user)
        ->tool(ShowKnowledgeDocTool::class, ['package' => 'nuxbe-knowledge', 'path' => '0-index.md'])
        ->assertOk()
        ->assertDontSee('[#](#');
});

test('a link to a section of another manual page names that page for the tool', function (): void {
    $directory = sys_get_temp_dir().'/knowledge-links-'.getmypid();
    @mkdir($directory);
    file_put_contents($directory.'/1-first.md', "# First\n\n[Limits](2-second.md#limits)");
    file_put_contents($directory.'/2-second.md', "# Second\n\n## Limits\n\nText");

    app(KnowledgeManager::class)
        ->registerDocs(package: 'links', path: $directory, label: 'Links');

    KnowledgeServer::actingAs($this->user)
        ->tool(ShowKnowledgeDocTool::class, ['package' => 'links', 'path' => '1-first.md'])
        ->assertOk()
        ->assertSee('2-second.md#limits');
});

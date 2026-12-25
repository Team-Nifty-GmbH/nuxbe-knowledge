<?php

use FluxErp\Models\Category;
use FluxErp\Models\Language;
use FluxErp\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use TeamNiftyGmbH\NuxbeKnowledge\Livewire\Knowledge;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Support\KnowledgeManager;

beforeEach(function (): void {
    $language = Language::factory()->create();
    $user = User::factory()->create(['language_id' => $language->getKey()]);
    $user->assignRole(Role::findOrCreate('Super Admin'));

    app(KnowledgeManager::class)->registerDocs(
        package: 'test-package',
        path: __DIR__.'/../fixtures/docs',
        label: 'Test Docs',
    );

    $category = Category::query()->create(['name' => 'Support', 'model_type' => 'knowledge_article']);
    $article = KnowledgeArticle::factory()->create(['title' => 'Dunning', 'is_published' => true]);
    $article->categories()->attach($category->getKey());
    KnowledgeArticle::factory()->create(['title' => 'Payment Runs', 'is_published' => false]);

    $this->component = Livewire::actingAs($user)->test(Knowledge::class)->set('showDrafts', true);

    $this->page = new DOMDocument;
    @$this->page->loadHTML('<?xml encoding="utf-8"?>'.$this->component->html());
    $this->xpath = new DOMXPath($this->page);
});

test('every row of the sidebar is a button', function (string $title, bool $expandable): void {
    $rows = $this->xpath->query('//button[@type="button"][contains(normalize-space(.), "'.$title.'")]');

    expect($rows)->toHaveCount(1)
        ->and($rows->item(0)->hasAttribute('x-bind:aria-expanded'))->toBe($expandable)
        // A button inside a button is taken apart by the browser.
        ->and($this->xpath->query('.//button', $rows->item(0)))->toHaveCount(0)
        ->and($this->xpath->query('ancestor::button', $rows->item(0)))->toHaveCount(0);
})->with([
    'category' => ['Support', true],
    'article in a category' => ['Dunning', false],
    'article without a category' => ['Payment Runs', false],
    'manual' => ['Test Docs', true],
    'folder of a manual' => ['Guides', true],
    'page of a manual' => ['Getting Started', false],
]);

test('every button that only shows a sign has a name', function (): void {
    foreach (['newArticle', 'addRole', 'addUser', 'addPackageRole', 'addPackageUser'] as $method) {
        $this->component->call($method);
    }
    @$this->page->loadHTML('<?xml encoding="utf-8"?>'.$this->component->html());

    $signs = collect((new DOMXPath($this->page))->query('//button[not(normalize-space(.))]'))
        ->filter(fn (DOMElement $button): bool => $button->hasAttribute('wire:click') || str_contains($button->getAttribute('x-on:click'), 'sidebarOpen'));

    expect($signs->count())->toBeGreaterThan(6)
        ->and($signs->reject(fn (DOMElement $button): bool => $button->hasAttribute('title'))->map(fn (DOMElement $button) => $this->page->saveHTML($button))->all())->toBe([]);
});

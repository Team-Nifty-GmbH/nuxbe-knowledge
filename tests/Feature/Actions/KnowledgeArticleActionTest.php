<?php

use FluxErp\Models\Language;
use FluxErp\Models\Ticket;
use FluxErp\Models\User;
use Illuminate\Validation\ValidationException;
use TeamNiftyGmbH\NuxbeKnowledge\Actions\KnowledgeArticle\CreateKnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Actions\KnowledgeArticle\DeleteKnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Actions\KnowledgeArticle\UpdateKnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticleVersion;

test('can create knowledge article', function (): void {
    $result = CreateKnowledgeArticle::make([
        'title' => 'Test Article',
        'content' => '<p>Test content</p>',
    ])->validate()->execute();

    expect($result)->toBeInstanceOf(KnowledgeArticle::class)
        ->and($result->title)->toBe('Test Article')
        ->and($result->slug)->toBe('test-article');
});

test('creating article creates initial version', function (): void {
    $article = CreateKnowledgeArticle::make([
        'title' => 'Test Article',
        'content' => '<p>Test content</p>',
    ])->validate()->execute();

    $versions = KnowledgeArticleVersion::where('knowledge_article_id', $article->getKey())->get();

    expect($versions)->toHaveCount(1)
        ->and($versions->first()->version_number)->toBe(1)
        ->and($versions->first()->title)->toBe('Test Article');
});

test('can update knowledge article', function (): void {
    $article = KnowledgeArticle::factory()->create();

    $result = UpdateKnowledgeArticle::make([
        'id' => $article->getKey(),
        'title' => 'Updated Title',
        'content' => '<p>Updated content</p>',
    ])->validate()->execute();

    expect($result->title)->toBe('Updated Title');
});

test('updating article creates new version', function (): void {
    $article = KnowledgeArticle::factory()->create();
    KnowledgeArticleVersion::factory()->create([
        'knowledge_article_id' => $article->getKey(),
        'version_number' => 1,
    ]);

    UpdateKnowledgeArticle::make([
        'id' => $article->getKey(),
        'title' => 'Updated Title',
        'content' => '<p>Updated</p>',
        'change_summary' => 'Updated title',
    ])->validate()->execute();

    $versions = KnowledgeArticleVersion::where('knowledge_article_id', $article->getKey())
        ->orderBy('version_number')
        ->get();

    expect($versions)->toHaveCount(2)
        ->and($versions->last()->version_number)->toBe(2)
        ->and($versions->last()->change_summary)->toBe('Updated title');
});

test('can delete knowledge article', function (): void {
    $article = KnowledgeArticle::factory()->create();

    $result = DeleteKnowledgeArticle::make([
        'id' => $article->getKey(),
    ])->validate()->execute();

    expect($result)->toBeTrue()
        ->and(KnowledgeArticle::query()->whereKey($article->getKey())->first())->toBeNull()
        ->and(KnowledgeArticle::withTrashed()->whereKey($article->getKey())->first())->not->toBeNull();
});

test('a locked article can not be updated', function (): void {
    $article = KnowledgeArticle::factory()->create(['title' => 'Gesperrt', 'is_locked' => true]);

    expect(fn () => UpdateKnowledgeArticle::make([
        'id' => $article->getKey(),
        'title' => 'Geändert',
    ])->validate()->execute())->toThrow(ValidationException::class, 'locked');

    expect($article->fresh()->title)->toBe('Gesperrt');
});

test('a locked article can not be deleted', function (): void {
    $article = KnowledgeArticle::factory()->create(['is_locked' => true]);

    expect(fn () => DeleteKnowledgeArticle::make(['id' => $article->getKey()])->validate()->execute())
        ->toThrow(ValidationException::class, 'locked');

    expect(KnowledgeArticle::query()->whereKey($article->getKey())->exists())->toBeTrue();
});

test('the source of an article has to exist', function (): void {
    expect(fn () => CreateKnowledgeArticle::make([
        'title' => 'Ohne Quelle',
        'source_type' => 'ticket',
        'source_id' => 999999,
    ])->validate()->execute())->toThrow(ValidationException::class);

    expect(fn () => CreateKnowledgeArticle::make([
        'title' => 'Ohne Quelle',
        'source_type' => 'kein_modell',
        'source_id' => 1,
    ])->validate()->execute())->toThrow(ValidationException::class);

    $author = User::factory()->create(['language_id' => Language::factory()->create()->getKey()]);
    $ticket = Ticket::factory()->create([
        'authenticatable_type' => morph_alias(User::class),
        'authenticatable_id' => $author->getKey(),
    ]);

    $article = CreateKnowledgeArticle::make([
        'title' => 'Mit Quelle',
        'source_type' => 'ticket',
        'source_id' => $ticket->getKey(),
    ])->validate()->execute();

    expect(KnowledgeArticle::query()->where('title', 'Ohne Quelle')->exists())->toBeFalse()
        ->and($article->source_id)->toBe($ticket->getKey());
});

test('the source set on update has to exist', function (): void {
    $article = KnowledgeArticle::factory()->create();

    expect(fn () => UpdateKnowledgeArticle::make([
        'id' => $article->getKey(),
        'source_type' => 'ticket',
        'source_id' => 999999,
    ])->validate()->execute())->toThrow(ValidationException::class);

    expect($article->fresh()->source_id)->toBeNull();
});

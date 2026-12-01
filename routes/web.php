<?php

use FluxErp\Http\Middleware\TrackVisits;
use FluxErp\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use TeamNiftyGmbH\NuxbeKnowledge\Actions\KnowledgeArticle\UpdateKnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Livewire\Knowledge;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Support\KnowledgeManager;
use TeamNiftyGmbH\NuxbeKnowledge\Support\KnowledgeSearch;

// Files of an article live on a private disk. Whoever may read the article may read its
// files, so this route checks the article and needs no route permission of its own.
Route::middleware(['web', 'auth:web'])->group(function (): void {
    Route::get('/knowledge/media/{media}/{filename}', function (Media $media): StreamedResponse {
        $user = Auth::user();

        abort_unless(
            $media->model_type === morph_alias(KnowledgeArticle::class)
            && resolve_static(KnowledgeArticle::class, 'query')
                ->visibleToUser($user)
                ->draftsOnlyForEditors($user, UpdateKnowledgeArticle::canPerformAction(false))
                ->whereKey($media->model_id)
                ->exists()
            && Storage::disk($media->disk)->exists($media->getPathRelativeToRoot()),
            404
        );

        return $media->toInlineResponse(request());
    })->name('knowledge.media');
});

Route::middleware(['web', 'auth:web', 'permission'])->group(function (): void {
    Route::middleware(TrackVisits::class)->group(function (): void {
        Route::get('/knowledge', Knowledge::class)
            ->name('knowledge');
    });

    Route::get('/knowledge/palette-search', function (Request $request): JsonResponse {
        $term = trim((string) $request->get('search'));

        if ($term === '') {
            return response()->json([]);
        }

        $options = array_map(function (array $result): array {
            $snippet = html_entity_decode(strip_tags($result['snippet']), ENT_QUOTES);
            $description = implode(' — ', array_filter([$result['breadcrumb'], $snippet]));

            return [
                'label' => $result['title'],
                'value' => $result['type'] === 'article'
                    ? 'article:'.$result['id']
                    : 'doc:'.$result['package'].':'.$result['path'],
                'description' => $description,
                'type' => $result['type'],
                'id' => $result['id'] ?? null,
                'package' => $result['package'] ?? null,
                'path' => $result['path'] ?? null,
            ];
        }, app(KnowledgeSearch::class)->search($term, Auth::user()));

        return response()->json($options);
    })->name('knowledge.palette-search');

    Route::get('/knowledge/docs/{package}/{path}', function (string $package, string $path): BinaryFileResponse {
        $manager = app(KnowledgeManager::class);
        $basePath = $manager->resolveLanguagePath($package);

        if (! $basePath) {
            abort(404);
        }

        $docsBaseDir = realpath($manager->resolveDocsBaseDir($package));
        $fullPath = realpath($docsBaseDir.'/'.$path);

        if (! $fullPath || ! str_starts_with($fullPath, $docsBaseDir)) {
            abort(404);
        }

        if (is_dir($fullPath)) {
            abort(404);
        }

        return response()->file($fullPath);
    })->where('path', '.*')->name('knowledge.docs.asset');
});

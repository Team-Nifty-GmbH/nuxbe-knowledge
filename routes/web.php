<?php

use FluxErp\Http\Middleware\TrackVisits;
use FluxErp\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use TeamNiftyGmbH\NuxbeKnowledge\Actions\KnowledgeArticle\UpdateKnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Livewire\Knowledge;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Support\KnowledgeHtml;
use TeamNiftyGmbH\NuxbeKnowledge\Support\KnowledgeManager;
use TeamNiftyGmbH\NuxbeKnowledge\Support\KnowledgeSearch;

// Files of an article live on a private disk. Whoever may read the article may read its
// files, so this route checks the article and needs no route permission of its own.
Route::middleware(['web', 'auth:web', '2fa.setup'])->group(function (): void {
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

        // Pictures, PDF, audio and video open in the page, everything else is downloaded
        $inline = in_array($media->mime_type, ['application/pdf', 'image/png', 'image/jpeg', 'image/gif', 'image/webp'], true)
            || str_starts_with((string) $media->mime_type, 'video/')
            || str_starts_with((string) $media->mime_type, 'audio/');

        $response = $inline ? $media->toInlineResponse(request()) : $media->toResponse(request());
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    })->name('knowledge.media');

    // An image that sits in the text itself instead of the media library
    Route::get('/knowledge/articles/{article}/images/{hash}', function (int $article, string $hash): Response {
        $user = Auth::user();

        $mayEdit = UpdateKnowledgeArticle::canPerformAction(false);
        $article = resolve_static(KnowledgeArticle::class, 'query')
            ->visibleToUser($user)
            ->draftsOnlyForEditors($user, $mayEdit)
            ->whereKey($article)
            ->first(['id', 'content']);

        // Restoring a version shows its images in the editor before they are part of the article again
        $image = $article ? KnowledgeHtml::embeddedImage($article->textsWithImages($mayEdit), $hash) : null;

        abort_unless((bool) $image, 404);

        return response($image['content'], 200, [
            'Content-Type' => $image['mime_type'],
            'Cache-Control' => 'private, max-age=86400',
            // An SVG opened on this address must not run scripts
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
            'X-Content-Type-Options' => 'nosniff',
        ]);
    })->whereNumber('article')->name('knowledge.embedded-image');
});

Route::middleware(['web', 'auth:web', '2fa.setup', 'permission'])->group(function (): void {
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

    // Serves the pictures of the manuals, nothing else in those folders
    Route::get('/knowledge/docs/{package}/{path}', function (string $package, string $path): BinaryFileResponse {
        $manager = app(KnowledgeManager::class);

        abort_unless($manager->isPackageVisibleToUser($package, Auth::user()), 404);

        $docsBaseDir = realpath((string) $manager->resolveDocsBaseDir($package));
        $fullPath = $docsBaseDir ? realpath($docsBaseDir.'/'.$path) : false;

        abort_unless(
            $fullPath
            && is_file($fullPath)
            && str_starts_with($fullPath, $docsBaseDir.DIRECTORY_SEPARATOR)
            && in_array(strtolower(pathinfo($fullPath, PATHINFO_EXTENSION)), ['png', 'jpg', 'jpeg', 'gif', 'webp'], true),
            404
        );

        return response()->file($fullPath, ['X-Content-Type-Options' => 'nosniff']);
    })->where('path', '.*')->name('knowledge.docs.asset');
});

<?php

use FluxErp\Models\Media;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticleVersion;

return new class extends Migration
{
    public function up(): void
    {
        resolve_static(Media::class, 'query')
            ->where('model_type', morph_alias(KnowledgeArticle::class))
            ->whereIn('collection_name', ['editor-images', 'attachments'])
            ->where('disk', 'public')
            ->eachById(function (Media $media): void {
                $directory = dirname($media->getPathRelativeToRoot());
                $files = Storage::disk('public')->allFiles($directory);

                foreach ($files as $file) {
                    Storage::disk('local')->writeStream($file, Storage::disk('public')->readStream($file));

                    // keep the public copy until the private one is really there
                    if (! Storage::disk('local')->exists($file)) {
                        return;
                    }
                }

                // links first: the wiki route serves the file from either disk, so a rerun picks up where this stopped
                $this->replaceLinks(
                    $media->getUrl(),
                    '/knowledge/media/'.$media->getKey().'/'.rawurlencode($media->file_name)
                );

                DB::table('media')
                    ->where('id', $media->getKey())
                    ->update([
                        'disk' => 'local',
                        'conversions_disk' => $media->conversions_disk === 'public' ? 'local' : $media->conversions_disk,
                    ]);

                if ($files && $directory !== '.') {
                    Storage::disk('public')->deleteDirectory($directory);
                }
            });
    }

    protected function replaceLinks(string $oldUrl, string $newPath): void
    {
        $oldPath = parse_url($oldUrl, PHP_URL_PATH);

        // ponytail: links on another host than APP_URL keep that host and only get the new path
        $search = array_unique([$oldUrl, $oldPath, rawurldecode($oldPath)]);

        foreach ($search as $old) {
            foreach (['knowledge_articles', 'knowledge_article_versions'] as $table) {
                foreach (['content', 'content_markdown'] as $column) {
                    DB::update(
                        "UPDATE {$table} SET {$column} = REPLACE({$column}, ?, ?) WHERE {$column} LIKE ?",
                        [$old, $newPath, '%'.$old.'%']
                    );
                }
            }

            DB::table('attribute_translations')
                ->whereIn('model_type', [
                    morph_alias(KnowledgeArticle::class),
                    morph_alias(KnowledgeArticleVersion::class),
                ])
                ->where('value', 'like', '%'.$old.'%')
                ->update(['value' => DB::raw('REPLACE(value, '.DB::getPdo()->quote($old).', '.DB::getPdo()->quote($newPath).')')]);
        }
    }
};

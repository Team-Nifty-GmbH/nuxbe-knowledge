<?php

namespace TeamNiftyGmbH\NuxbeKnowledge\Support;

use FluxErp\Support\Html\RichTextSanitizer;
use Generator;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticle;

class KnowledgeHtml
{
    protected const string IMAGE_DATA = 'data:(image/[a-z0-9.+-]++);base64,([a-z0-9+/=]++)';

    /**
     * Older articles carry pasted images as base64, up to many megabytes in one attribute.
     * The filter gives up on those and returns nothing, so it only sees a short stand-in.
     */
    public static function sanitize(?string $html): ?string
    {
        $images = [];

        $short = preg_replace_callback(
            '~data:(image/[a-z0-9.+-]++);base64,[a-z0-9+/=]{1000,}+~i',
            function (array $match) use (&$images): string {
                $placeholder = 'data:'.$match[1].';base64,nuxbeImage'.count($images).'End';
                // Only base64 characters come back in
                $images[$placeholder] = $match[0];

                return $placeholder;
            },
            $html ?? ''
        );

        $clean = RichTextSanitizer::sanitize($short);

        return is_null($clean) || ! $images ? $clean : strtr($clean, $images);
    }

    /**
     * The text for the page. The browser fetches embedded images one by one, inside the
     * page they would be held in memory several times over.
     */
    public static function forReading(KnowledgeArticle $article): string
    {
        return HeadingAnchors::apply(static::linkImages(static::sanitize($article->content), $article->getKey()) ?? '');
    }

    /**
     * The editor drops images that sit in the text, so it gets a link to each of them as well.
     * Saving puts the images back with embedLinkedImages().
     */
    public static function linkImages(?string $html, int $articleId): ?string
    {
        return is_null($html) ? null : preg_replace_callback(
            '~(?<=\ssrc=["\'])'.static::IMAGE_DATA.'(?=["\'])~i',
            fn (array $match): string => route(
                'knowledge.embedded-image',
                ['article' => $articleId, 'hash' => static::imageHash($match[0])],
                false
            ),
            $html
        );
    }

    /**
     * @param  iterable<?string>  $sources  Texts that may hold the images, read only as far as needed
     */
    public static function embedLinkedImages(string $html, int $articleId, iterable $sources): string
    {
        $link = '~(?<=\ssrc=["\'])(?:https?://[^/"\']+)?/knowledge/articles/'.$articleId.'/images/([a-f0-9]{32})(?=["\'])~';

        if (! preg_match_all($link, $html, $links)) {
            return $html;
        }

        $missing = array_flip($links[1]);
        $images = [];

        foreach ($sources as $source) {
            foreach (static::images($source) as $hash => $image) {
                if (isset($missing[$hash])) {
                    $images[$hash] = $image[0];
                    unset($missing[$hash]);
                }
            }

            if (! $missing) {
                break;
            }
        }

        return preg_replace_callback(
            $link,
            fn (array $match): string => $images[$match[1]] ?? $match[0],
            $html
        );
    }

    /**
     * @param  iterable<?string>  $sources
     * @return array{mime_type: string, content: string}|null
     */
    public static function embeddedImage(iterable $sources, string $hash): ?array
    {
        // ponytail: reads the whole text for every image, move the images to the media library if that gets slow
        foreach ($sources as $source) {
            foreach (static::images($source) as $imageHash => [, $mimeType, $data]) {
                if ($imageHash === $hash) {
                    return ['mime_type' => strtolower($mimeType), 'content' => (string) base64_decode($data)];
                }
            }
        }

        return null;
    }

    /**
     * @return Generator<string, array{string, string, string}> hash => [data uri, mime type, base64]
     */
    protected static function images(?string $html): Generator
    {
        $offset = 0;

        while (preg_match('~'.static::IMAGE_DATA.'~i', $html ?? '', $match, PREG_OFFSET_CAPTURE, $offset)) {
            yield static::imageHash($match[0][0]) => array_column($match, 0);

            $offset = $match[0][1] + strlen($match[0][0]);
        }
    }

    protected static function imageHash(string $image): string
    {
        return hash('xxh128', $image);
    }
}

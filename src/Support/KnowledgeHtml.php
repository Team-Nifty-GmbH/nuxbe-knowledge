<?php

namespace TeamNiftyGmbH\NuxbeKnowledge\Support;

use FluxErp\Support\Html\RichTextSanitizer;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticle;

class KnowledgeHtml
{
    protected const string EMBEDDED_IMAGE = '~data:(image/[a-z0-9.+-]++);base64,([a-z0-9+/=]{1000,}+)~i';

    /** Images a browser may open on their own. An SVG could run scripts there. */
    protected const array LINKABLE_TYPES = ['image/png', 'image/jpeg', 'image/jpg', 'image/gif', 'image/webp'];

    /**
     * Older articles carry pasted images as base64, up to many megabytes in one attribute.
     * The filter gives up on those and returns nothing, so it only sees a short stand-in.
     */
    public static function sanitize(?string $html): ?string
    {
        return static::sanitizeAndReplaceImages($html, fn (string $image): string => $image);
    }

    /**
     * The text for the page. The browser fetches embedded images one by one, inside the
     * page they would be held in memory several times over.
     */
    public static function forReading(KnowledgeArticle $article): string
    {
        $html = static::sanitizeAndReplaceImages(
            $article->content,
            fn (string $image, string $mimeType): string => in_array($mimeType, static::LINKABLE_TYPES, true)
                ? route(
                    'knowledge.embedded-image',
                    ['article' => $article->getKey(), 'hash' => static::imageHash($image)],
                    false
                )
                : $image
        );

        return HeadingAnchors::apply($html ?? '');
    }

    /**
     * @return array{mime_type: string, content: string}|null
     */
    public static function embeddedImage(?string $html, string $hash): ?array
    {
        // ponytail: reads the whole text for every image, move the images to the media library if that gets slow
        $offset = 0;

        while (preg_match(static::EMBEDDED_IMAGE, $html ?? '', $match, PREG_OFFSET_CAPTURE, $offset)) {
            [$image, $position] = $match[0];
            $mimeType = strtolower($match[1][0]);

            if (in_array($mimeType, static::LINKABLE_TYPES, true) && static::imageHash($image) === $hash) {
                return ['mime_type' => $mimeType, 'content' => (string) base64_decode($match[2][0])];
            }

            $offset = $position + strlen($image);
        }

        return null;
    }

    protected static function imageHash(string $image): string
    {
        return hash('xxh128', $image);
    }

    /**
     * @param  callable(string, string): string  $replace
     */
    protected static function sanitizeAndReplaceImages(?string $html, callable $replace): ?string
    {
        $images = [];

        $short = preg_replace_callback(
            static::EMBEDDED_IMAGE,
            function (array $match) use (&$images, $replace): string {
                $placeholder = 'data:'.$match[1].';base64,nuxbeImage'.count($images).'End';
                // Only base64 characters or our own link come back in
                $images[$placeholder] = $replace($match[0], strtolower($match[1]));

                return $placeholder;
            },
            $html ?? ''
        );

        $clean = RichTextSanitizer::sanitize($short);

        return is_null($clean) || ! $images ? $clean : strtr($clean, $images);
    }
}

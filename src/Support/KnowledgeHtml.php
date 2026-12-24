<?php

namespace TeamNiftyGmbH\NuxbeKnowledge\Support;

use FluxErp\Support\Html\RichTextSanitizer;

class KnowledgeHtml
{
    /**
     * Older articles carry pasted images as base64, up to many megabytes in one attribute.
     * The filter gives up on those and returns nothing, so it only sees a short stand-in.
     */
    public static function sanitize(?string $html): ?string
    {
        $images = [];

        $short = preg_replace_callback(
            '~(data:image/[a-z0-9.+-]++;base64,)([a-z0-9+/=]{1000,}+)~i',
            function (array $match) use (&$images): string {
                $placeholder = $match[1].'nuxbeImage'.count($images).'End';
                // Only base64 characters come back in
                $images[$placeholder] = $match[0];

                return $placeholder;
            },
            $html ?? ''
        );

        $clean = RichTextSanitizer::sanitize($short);

        return is_null($clean) || ! $images ? $clean : strtr($clean, $images);
    }
}

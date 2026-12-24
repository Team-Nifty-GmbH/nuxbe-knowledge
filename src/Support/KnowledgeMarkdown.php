<?php

namespace TeamNiftyGmbH\NuxbeKnowledge\Support;

use League\HTMLToMarkdown\Converter\TableConverter;
use League\HTMLToMarkdown\HtmlConverter;

class KnowledgeMarkdown
{
    /**
     * The markdown copy agents read and write back. Tables have to be markdown too,
     * raw html comes back escaped when an agent saves the article.
     */
    public static function fromHtml(string $html): string
    {
        $converter = new HtmlConverter;
        $converter->getEnvironment()->addConverter(new TableConverter);

        return $converter->convert($html);
    }
}

<?php

namespace TeamNiftyGmbH\NuxbeKnowledge\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use League\HTMLToMarkdown\HtmlConverter;
use TeamNiftyGmbH\NuxbeKnowledge\Support\KnowledgeManager;

#[IsReadOnly]
class ShowKnowledgeDocTool extends Tool
{
    protected string $name = 'show-knowledge-doc';

    protected string $description = <<<'MARKDOWN'
        Read the full text of a manual page shipped with an installed module (point of
        sale, hotel, appointments, ...). search-knowledge returns these as hits of type
        "doc" with package and path; pass both here. The manuals explain how to use
        the software, so prefer them for "how do I" questions.
    MARKDOWN;

    public function handle(Request $request): Response
    {
        $user = $request->user();

        if (! $user) {
            return Response::error(__('Authentication required.'));
        }

        $validated = $request->validate([
            'package' => 'required|string|max:255',
            'path' => 'required|string|max:500',
        ]);

        $manager = app(KnowledgeManager::class);

        $html = $manager->isPackageVisibleToUser($validated['package'], $user)
            ? $manager->renderDoc($validated['package'], $validated['path'])
            : null;

        if (is_null($html)) {
            return Response::error(__('Manual page not found or not accessible.'));
        }

        return Response::json([
            'package' => $validated['package'],
            'path' => $validated['path'],
            'content_markdown' => trim((new HtmlConverter(['strip_tags' => true]))->convert(
                // the anchor links behind headings are for readers in the browser
                // and a link to another page keeps that page only in an attribute the browser reads
                preg_replace(
                    ['/<a\b[^>]*data-heading-anchor[^>]*>.*?<\/a>/s', '/href="(#[^"]*)?" data-doc-link="([^"]+)"/'],
                    ['', 'href="$2$1"'],
                    $html
                )
            )),
        ]);
    }

    /**
     * @return array<string, JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'package' => $schema->string()
                ->description(__('The package of the manual, from a search-knowledge hit of type doc.'))
                ->required(),
            'path' => $schema->string()
                ->description(__('The path of the page, from the same hit.'))
                ->required(),
        ];
    }
}

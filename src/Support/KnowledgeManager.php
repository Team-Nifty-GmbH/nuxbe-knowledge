<?php

namespace TeamNiftyGmbH\NuxbeKnowledge\Support;

use FluxErp\Models\Language;
use FluxErp\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use League\CommonMark\GithubFlavoredMarkdownConverter;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgePackageSetting;

class KnowledgeManager
{
    protected array $packages = [];

    public function registerDocs(
        string $package,
        string|array $path,
        string $label,
        string $icon = 'book-open',
        ?array $roles = null,
    ): void {
        if (is_string($path)) {
            $paths = ['_default' => rtrim($path, '/')];
        } else {
            $paths = array_map(fn (string $p) => rtrim($p, '/'), $path);
        }

        $this->packages[$package] = [
            'paths' => $paths,
            'label' => $label,
            'icon' => $icon,
            'roles' => $roles,
        ];
    }

    public function getRegisteredPackages(): array
    {
        return $this->packages;
    }

    public function getDocsTree(string $package): array
    {
        if (! isset($this->packages[$package])) {
            return [];
        }

        $path = $this->resolveLanguagePath($package);

        if (! $path || ! is_dir($path)) {
            return [];
        }

        // Not cached: reading a few folders is cheaper than the cache round trip, and a
        // cached tree kept pointing at renamed or missing pages after an update
        return $this->scanDirectory($path, $path);
    }

    public function renderDoc(string $package, string $relativePath): ?string
    {
        if (! isset($this->packages[$package])) {
            return null;
        }

        $path = $this->resolveLanguagePath($package);

        if (! $path) {
            return null;
        }

        $fullPath = $this->docFullPath($path, $relativePath);

        if (! $fullPath) {
            return null;
        }

        $languageCode = $this->resolveLanguageCode();
        $cacheKey = "knowledge.docs.rendered.{$package}.{$languageCode}.".md5($relativePath).'.'.filemtime($fullPath);

        return Cache::remember($cacheKey, 3600, function () use ($fullPath, $package): string {
            $markdown = $this->renderBlade(file_get_contents($fullPath));
            $converter = new GithubFlavoredMarkdownConverter([
                'html_input' => 'strip',
                'allow_unsafe_links' => false,
            ]);

            $html = $converter->convert($markdown)->getContent();

            $languagePath = realpath($this->resolveLanguagePath($package));
            $docsBaseDir = realpath($this->resolveDocsBaseDir($package));

            // Rewrite relative image src to asset route
            $html = preg_replace_callback(
                '/(<img[^>]+src=["\'])([^"\']+)(["\'])/',
                function (array $matches) use ($package, $fullPath, $languagePath, $docsBaseDir): string {
                    $src = $matches[2];

                    if (str_starts_with($src, 'http://') || str_starts_with($src, 'https://')) {
                        return $matches[0];
                    }

                    $absoluteImgPath = realpath(dirname($fullPath).'/'.$src)
                        ?: realpath($languagePath.'/'.$src);

                    if (! $absoluteImgPath) {
                        return $matches[0];
                    }

                    $resolvedSrc = ltrim(str_replace($docsBaseDir, '', $absoluteImgPath), '/');

                    return $matches[1].route('knowledge.docs.asset', ['package' => $package, 'path' => $resolvedSrc]).$matches[3];
                },
                $html
            );

            // Rewrite relative .md links to data attributes for Alpine handling
            $html = preg_replace_callback(
                '/<a\s([^>]*)href=["\']([^"\']+\.md)(#[^"\']*)?["\']([^>]*)>/',
                function (array $matches) use ($fullPath, $languagePath): string {
                    $href = $matches[2];
                    $fragment = $matches[3] ?? '';

                    if (str_starts_with($href, 'http://') || str_starts_with($href, 'https://')) {
                        return $matches[0];
                    }

                    $absoluteLinkPath = realpath(dirname($fullPath).'/'.$href)
                        ?: realpath($languagePath.'/'.$href);

                    if (! $absoluteLinkPath || ! str_starts_with($absoluteLinkPath, $languagePath)) {
                        return $matches[0];
                    }

                    $resolvedPath = ltrim(str_replace($languagePath, '', $absoluteLinkPath), '/');

                    return '<a '.$matches[1].'href="'.$fragment.'" data-doc-link="'.e($resolvedPath).'"'.$matches[4].'>';
                },
                $html
            );

            return HeadingAnchors::apply($html);
        });
    }

    public function searchDocs(string $term, ?Authenticatable $user): array
    {
        $results = [];
        $words = $this->searchWords($term);

        foreach ($this->getAllVisibleDocsTrees($user) as $package => $config) {
            $this->searchDocsTree($package, $config['label'], $config['tree'], $term, $words, [], $results);
        }

        usort($results, fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        return array_map(function (array $result): array {
            unset($result['score']);

            return $result;
        }, $results);
    }

    /**
     * The words of a question worth looking for. Short words and German filler are
     * dropped, long words lose their ending so "sortiere" still finds "Sortierung".
     *
     * ponytail: crude stemming by cutting two letters, a real stemmer if ranking needs it.
     */
    protected function searchWords(string $term): array
    {
        $stopWords = [
            'aber', 'alle', 'auch', 'beim', 'bitte', 'dass', 'dein', 'deine', 'diese', 'dieser',
            'eine', 'einem', 'einen', 'einer', 'eines', 'geht', 'gibt', 'habe', 'haben', 'kann',
            'machen', 'meine', 'meinen', 'muss', 'nach', 'nicht', 'oder', 'sich', 'sind', 'soll',
            'über', 'und', 'unter', 'warum', 'welche', 'welcher', 'werden', 'wieso', 'wird', 'with',
            'what', 'when', 'where', 'which', 'does', 'from', 'have', 'that', 'this', 'your',
        ];

        return collect(preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($term), -1, PREG_SPLIT_NO_EMPTY))
            ->filter(fn (string $word): bool => mb_strlen($word) >= 4 && ! in_array($word, $stopWords, true))
            ->map(fn (string $word): string => mb_strlen($word) > 6 ? mb_substr($word, 0, -2) : $word)
            ->unique()
            ->values()
            ->all();
    }

    public function getDocPlainText(string $package, string $relativePath): ?string
    {
        $path = $this->resolveLanguagePath($package);

        if (! $path) {
            return null;
        }

        $fullPath = $this->docFullPath($path, $relativePath);

        if (! $fullPath) {
            return null;
        }

        $languageCode = $this->resolveLanguageCode();
        $cacheKey = "knowledge.docs.plain.{$package}.{$languageCode}.".md5($relativePath).'.'.filemtime($fullPath);

        return Cache::remember($cacheKey, 3600, function () use ($fullPath): string {
            $markdown = $this->renderBlade(file_get_contents($fullPath));
            $converter = new GithubFlavoredMarkdownConverter([
                'html_input' => 'strip',
                'allow_unsafe_links' => false,
            ]);

            return strip_tags($converter->convert($markdown)->getContent());
        });
    }

    /**
     * The markdown file behind a relative path, or null when it does not exist or
     * lies outside the docs folder. The file goes through Blade, so a path that
     * climbs out of the folder must never resolve.
     */
    protected function docFullPath(string $basePath, string $relativePath): ?string
    {
        $base = realpath($basePath);
        $fullPath = realpath($basePath.'/'.ltrim($relativePath, '/'));

        if (! $base || ! $fullPath || ! str_starts_with($fullPath, $base.DIRECTORY_SEPARATOR) || ! str_ends_with($fullPath, '.md')) {
            return null;
        }

        return $fullPath;
    }

    /**
     * Code blocks and inline code hold Blade examples meant to be shown, not run,
     * so they are masked while the rest of the document goes through Blade.
     */
    protected function renderBlade(string $markdown): string
    {
        $code = [];

        $masked = preg_replace_callback(
            '/^(`{3,}|~{3,}).*?^\1[ \t]*$|`[^`\n]+`/ms',
            function (array $matches) use (&$code): string {
                $code['KNOWLEDGECODEBLOCK'.count($code).'END'] = $matches[0];

                return array_key_last($code);
            },
            $markdown
        );

        return strtr(Blade::render($masked), $code);
    }

    protected function searchDocsTree(
        string $package,
        string $label,
        array $items,
        string $term,
        array $words,
        array $breadcrumb,
        array &$results,
    ): void {
        foreach ($items as $item) {
            if (($item['type'] ?? '') === 'directory') {
                $this->searchDocsTree(
                    $package,
                    $label,
                    $item['children'] ?? [],
                    $term,
                    $words,
                    array_merge($breadcrumb, [$item['name']]),
                    $results,
                );

                continue;
            }

            $plainText = $this->getDocPlainText($package, $item['relative_path']) ?? '';
            $snippet = SearchSnippet::make($plainText, $term);
            // A page needs the exact phrase or at least half of the question's words. It ranks
            // by the words it holds, the words in its heading counting once more, a bonus for the
            // exact phrase, and how often the words occur (capped, so one common word cannot win).
            // the heading is shown, the words of the file name still find the page
            $names = $item['name'].' '.($item['file_name'] ?? '');
            $phrase = ! is_null($snippet) || mb_stripos($names, $term) !== false;
            $lowerText = mb_strtolower($plainText);
            $heading = $names.' '.strtok($plainText, "\n");
            $found = array_values(array_filter($words, fn (string $word): bool => mb_stripos($names.' '.$plainText, $word) !== false));
            $score = 0;

            if ($phrase || ($found && count($found) >= (int) ceil(count($words) / 2))) {
                $headingHits = count(array_filter($found, fn (string $word): bool => mb_stripos($heading, $word) !== false));
                $occurrences = array_sum(array_map(fn (string $word): int => min(mb_substr_count($lowerText, $word), 10), $found));
                $score = 1000 * (count($found) + $headingHits + ($phrase ? 1 : 0)) + min($occurrences, 999) + 1;
                $snippet ??= $found ? SearchSnippet::make($plainText, $found[0]) : null;
            }

            if ($score === 0) {
                continue;
            }

            $results[] = [
                'type' => 'doc',
                'package' => $package,
                'path' => $item['relative_path'],
                'title' => $item['name'],
                'breadcrumb' => implode(' › ', array_merge([$label], $breadcrumb)),
                'snippet' => $snippet ?? SearchSnippet::fallback($plainText),
                'score' => $score,
            ];
        }
    }

    public function getAllDocsTrees(): array
    {
        $trees = [];

        foreach ($this->packages as $package => $config) {
            $trees[$package] = [
                'label' => $config['label'],
                'icon' => $config['icon'],
                'tree' => $this->getDocsTree($package),
            ];
        }

        return $trees;
    }

    public function getAllVisibleDocsTrees(?Authenticatable $user): array
    {
        $trees = [];

        foreach ($this->packages as $package => $config) {
            if (! $this->isPackageVisibleToUser($package, $user)) {
                continue;
            }

            $trees[$package] = [
                'label' => $config['label'],
                'icon' => $config['icon'],
                'tree' => $this->getDocsTree($package),
            ];
        }

        return $trees;
    }

    public function isPackageVisibleToUser(string $package, ?Authenticatable $user): bool
    {
        if (! isset($this->packages[$package])) {
            return false;
        }

        if (! $user) {
            // Check DB settings first
            $dbSetting = $this->getPackageSetting($package);

            if ($dbSetting) {
                return $dbSetting->visibility_mode === 'public';
            }

            // Fallback to code-level roles
            $roles = $this->packages[$package]['roles'] ?? null;

            return $roles === null;
        }

        if (method_exists($user, 'hasRole') && $user->hasRole('Super Admin')) {
            return true;
        }

        // Check DB settings first
        $dbSetting = $this->getPackageSetting($package);

        if ($dbSetting) {
            if ($dbSetting->visibility_mode === 'public') {
                return true;
            }

            // Direct assignments point at users; any other authenticatable (an API token) with the same key matches none
            $userId = $user instanceof User ? $user->getKey() : null;
            $userRoleIds = [];
            if (method_exists($user, 'roles')) {
                $userRoleIds = $user->roles->pluck('id')->toArray();
            }

            $hasUserAccess = $dbSetting->users()->where('users.id', $userId)->exists();
            $hasRoleAccess = ! empty($userRoleIds) && $dbSetting->roles()->whereIn('roles.id', $userRoleIds)->exists();

            if ($dbSetting->visibility_mode === 'whitelist') {
                return $hasUserAccess || $hasRoleAccess;
            }

            // blacklist
            return ! $hasUserAccess && ! $hasRoleAccess;
        }

        // Fallback to code-level roles
        $roles = $this->packages[$package]['roles'] ?? null;

        if ($roles === null) {
            return true;
        }

        if (method_exists($user, 'hasAnyRole')) {
            return $user->hasAnyRole($roles);
        }

        return false;
    }

    public function getPackageSetting(string $package): ?KnowledgePackageSetting
    {
        return resolve_static(KnowledgePackageSetting::class, 'query')
            ->where('package', $package)
            ->first();
    }

    public function savePackageSetting(string $package, string $visibilityMode, array $roles = [], array $users = []): KnowledgePackageSetting
    {
        $setting = resolve_static(KnowledgePackageSetting::class, 'query')
            ->firstOrNew(['package' => $package]);

        $setting->visibility_mode = $visibilityMode;
        $setting->save();

        $setting->roles()->sync($roles);
        $setting->users()->sync($users);

        return $setting;
    }

    public function resolveDocsBaseDir(string $package): ?string
    {
        if (! isset($this->packages[$package])) {
            return null;
        }

        $paths = $this->packages[$package]['paths'];

        if (isset($paths['_default'])) {
            return $paths['_default'];
        }

        $firstPath = reset($paths);

        return $firstPath ? dirname($firstPath) : null;
    }

    public function resolveLanguagePath(string $package): ?string
    {
        if (! isset($this->packages[$package])) {
            return null;
        }

        $paths = $this->packages[$package]['paths'];

        if (isset($paths['_default'])) {
            return $paths['_default'];
        }

        $languageCode = $this->resolveLanguageCode();

        if (isset($paths[$languageCode])) {
            return $paths[$languageCode];
        }

        $defaultLanguageCode = resolve_static(Language::class, 'default')?->language_code;

        if ($defaultLanguageCode && isset($paths[$defaultLanguageCode])) {
            return $paths[$defaultLanguageCode];
        }

        return reset($paths) ?: null;
    }

    protected function resolveLanguageCode(): string
    {
        $languageId = Session::get('selectedLanguageId');

        if ($languageId) {
            // asked once per manual page while searching, so remember it for the request
            $languageCode = Cache::memo()->remember(
                'knowledge_language_code_'.$languageId,
                600,
                fn () => Language::query()->whereKey($languageId)->value('language_code') ?? ''
            );

            if ($languageCode) {
                return $languageCode;
            }
        }

        return resolve_static(Language::class, 'default')?->language_code ?? 'default';
    }

    protected function scanDirectory(string $basePath, string $currentPath): array
    {
        $items = [];
        $entries = scandir($currentPath);

        $entries = array_filter($entries, fn ($entry) => ! str_starts_with($entry, '.')); // ignores current folder and all parent folders

        natcasesort($entries);

        foreach ($entries as $entry) {
            $fullPath = $currentPath.'/'.$entry;
            $relativePath = ltrim(str_replace($basePath, '', $fullPath), '/');

            if (is_dir($fullPath)) {
                $children = $this->scanDirectory($basePath, $fullPath);

                if (empty($children)) {
                    continue;
                }

                $items[] = [
                    'type' => 'directory',
                    'name' => $this->formatName($entry),
                    'relative_path' => $relativePath,
                    'children' => $children,
                ];
            } elseif (str_ends_with($entry, '.md')) {
                $items[] = [
                    'type' => 'file',
                    'name' => $this->headingOf($currentPath.'/'.$entry)
                        ?? $this->formatName(pathinfo($entry, PATHINFO_FILENAME)),
                    'file_name' => $this->formatName(pathinfo($entry, PATHINFO_FILENAME)),
                    'relative_path' => $relativePath,
                ];
            }
        }

        return $items;
    }

    /**
     * The first heading of a page. File names carry no umlauts and are often shorter
     * than the title the page gives itself.
     */
    protected function headingOf(string $file): ?string
    {
        // ponytail: only the first lines are read, a page that opens with a long preamble falls back to its file name
        $head = (string) @file_get_contents($file, false, null, 0, 1024);

        return preg_match('/^#\s+(.+)$/m', $head, $matches) ? trim($matches[1]) : null;
    }

    protected function formatName(string $name): string
    {
        $name = preg_replace('/^\d+-/', '', $name);

        return Str::headline(str_replace(['-', '_'], ' ', $name));
    }
}

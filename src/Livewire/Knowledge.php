<?php

namespace TeamNiftyGmbH\NuxbeKnowledge\Livewire;

use FluxErp\Actions\Media\UploadMedia;
use FluxErp\Livewire\Forms\MediaUploadForm;
use FluxErp\Models\Category;
use FluxErp\Models\Language;
use FluxErp\Traits\Livewire\Actions;
use FluxErp\Traits\Livewire\WithFileUploads;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Spatie\Permission\Exceptions\UnauthorizedException;
use TeamNiftyGmbH\NuxbeKnowledge\Actions\KnowledgeArticle\DeleteKnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Actions\KnowledgeArticle\UpdateKnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Livewire\Forms\KnowledgeArticleForm;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticleVersion;
use TeamNiftyGmbH\NuxbeKnowledge\Support\KnowledgeManager;

class Knowledge extends Component
{
    use Actions, WithFileUploads;

    public KnowledgeArticleForm $articleForm;

    public MediaUploadForm $attachments;

    #[Locked]
    public bool $canEdit = false;

    /** Lets an editor reveal unpublished drafts in the tree for review. */
    public bool $showDrafts = false;

    #[Locked]
    public bool $canManageDrafts = false;

    public array $categories = [];

    public array $comparisonVersions = [];

    public ?string $diffHtml = null;

    public ?TemporaryUploadedFile $editorImage = null;

    public bool $editing = false;

    public ?int $languageId = null;

    public array $packageDocs = [];

    public ?TemporaryUploadedFile $scanUpload = null;

    public string $search = '';

    public array $uncategorizedArticles = [];

    #[Url]
    public ?int $selectedArticleId = null;

    #[Url]
    public ?string $selectedDocPackage = null;

    #[Url]
    public ?string $selectedDocPath = null;

    public ?array $selectedPackageDoc = null;

    public array $versions = [];

    #[Locked]
    public ?string $packageSettingsPackage = null;

    public array $packageRoles = [];

    public array $packageUsers = [];

    public string $packageVisibilityMode = 'public';

    public function mount(): void
    {
        $this->languageId = Session::get('selectedLanguageId')
            ?? resolve_static(Language::class, 'default')?->getKey();

        $this->canManageDrafts = UpdateKnowledgeArticle::canPerformAction(false);

        $this->loadCategories();
        $this->loadPackageDocs();

        if ($this->selectedArticleId) {
            $this->selectArticle($this->selectedArticleId);
        } elseif ($this->selectedDocPackage && $this->selectedDocPath) {
            $this->selectPackageDoc($this->selectedDocPackage, $this->selectedDocPath);
        }
    }

    public function render(): View
    {
        return view('nuxbe-knowledge::livewire.knowledge', [
            'languages' => resolve_static(Language::class, 'query')
                ->orderBy('name')
                ->get(['id', 'name'])
                ->toArray(),
        ]);
    }

    public function compareVersions(int $versionA, int $versionB): void
    {
        $a = $this->versionOfSelectedArticle($versionA);
        $b = $this->versionOfSelectedArticle($versionB);

        if ($a && $b) {
            $this->comparisonVersions = [
                'a' => $a->toArray(),
                'b' => $b->toArray(),
            ];
        }
    }

    public function restoreVersion(int $versionId): void
    {
        $version = $this->versionOfSelectedArticle($versionId);

        if (! $version) {
            return;
        }

        $this->articleForm->title = $version->title;
        $this->articleForm->content = $version->content;
        $this->articleForm->change_summary = __('Restored from version :version', ['version' => $version->version_number]);
        $this->editing = true;
    }

    public function switchLanguage(): void
    {
        Session::put('selectedLanguageId', $this->languageId);

        if ($this->selectedArticleId) {
            $this->selectArticle($this->selectedArticleId);
        }

        $this->loadPackageDocs();

        if ($this->selectedPackageDoc) {
            $package = $this->selectedPackageDoc['package'];
            $oldPath = $this->selectedPackageDoc['path'];
            $prefix = explode('-', pathinfo($oldPath, PATHINFO_FILENAME))[0];

            $newPath = $this->findFileInTree($this->packageDocs[$package]['tree'] ?? [], $prefix);

            if ($newPath) {
                $this->selectPackageDoc($package, $newPath['relative_path']);
            } else {
                $this->selectedPackageDoc = null;
            }
        }
    }

    public function deleteArticle(): void
    {
        if (! $this->articleForm->id) {
            return;
        }

        try {
            DeleteKnowledgeArticle::make(['id' => $this->articleForm->id])
                ->checkPermission()
                ->validate()
                ->execute();
        } catch (ValidationException|UnauthorizedException $e) {
            exception_to_notifications($e, $this);

            return;
        }

        $this->articleForm->reset();
        $this->attachments->reset();
        $this->selectedArticleId = null;
        $this->editing = false;
        $this->canEdit = false;
        $this->loadCategories();
    }

    public function editArticle(?int $articleId = null): void
    {
        $this->editing = true;

        if ($articleId) {
            $this->selectArticle($articleId);
        }
    }

    public function addRole(): void
    {
        $this->articleForm->roles[] = ['role_id' => null, 'permission_level' => 'read'];
    }

    public function removeRole(int $index): void
    {
        unset($this->articleForm->roles[$index]);
        $this->articleForm->roles = array_values($this->articleForm->roles);
    }

    public function addUser(): void
    {
        $this->articleForm->users[] = ['user_id' => null, 'permission_level' => 'read'];
    }

    public function removeUser(int $index): void
    {
        unset($this->articleForm->users[$index]);
        $this->articleForm->users = array_values($this->articleForm->users);
    }

    public function openPackageSettings(string $package): void
    {
        $this->ensureSuperAdmin();

        $this->packageSettingsPackage = $package;

        $manager = app(KnowledgeManager::class);
        $setting = $manager->getPackageSetting($package);

        if ($setting) {
            $this->packageVisibilityMode = $setting->visibility_mode;
            $this->packageRoles = $setting->roles->map(fn ($role) => ['role_id' => $role->getKey()])->toArray();
            $this->packageUsers = $setting->users->map(fn ($user) => ['user_id' => $user->getKey()])->toArray();
        } else {
            $this->packageVisibilityMode = 'public';
            $this->packageRoles = [];
            $this->packageUsers = [];
        }
    }

    public function savePackageSettings(): void
    {
        $this->ensureSuperAdmin();

        if (! $this->packageSettingsPackage) {
            return;
        }

        $roleIds = collect($this->packageRoles)
            ->pluck('role_id')
            ->filter()
            ->toArray();

        $userIds = collect($this->packageUsers)
            ->pluck('user_id')
            ->filter()
            ->toArray();

        app(KnowledgeManager::class)->savePackageSetting(
            $this->packageSettingsPackage,
            $this->packageVisibilityMode,
            $roleIds,
            $userIds,
        );

        $this->packageSettingsPackage = null;
        $this->loadPackageDocs();
    }

    public function addPackageRole(): void
    {
        $this->packageRoles[] = ['role_id' => null];
    }

    public function removePackageRole(int $index): void
    {
        unset($this->packageRoles[$index]);
        $this->packageRoles = array_values($this->packageRoles);
    }

    public function addPackageUser(): void
    {
        $this->packageUsers[] = ['user_id' => null];
    }

    public function removePackageUser(int $index): void
    {
        unset($this->packageUsers[$index]);
        $this->packageUsers = array_values($this->packageUsers);
    }

    public function loadCategories(): void
    {
        $user = Auth::user();
        $morphAlias = morph_alias(KnowledgeArticle::class);

        $categories = resolve_static(Category::class, 'query')
            ->where('model_type', $morphAlias)
            ->where('is_active', true)
            ->orderBy('sort_number')
            ->get();

        $articles = resolve_static(KnowledgeArticle::class, 'query')
            ->when(! ($this->showDrafts && $this->canManageDrafts), fn ($q) => $q->where('is_published', true))
            ->visibleToUser($user)
            ->whereHas('categories')
            ->when($this->search, fn ($q) => $q->where('title', 'like', '%'.$this->search.'%'))
            ->with('categories:id')
            ->select(['id', 'title', 'is_published', 'sort_order'])
            ->orderBy('sort_order')
            ->get();

        $articlesByCategory = [];
        foreach ($articles as $article) {
            foreach ($article->categories as $category) {
                $articlesByCategory[$category->getKey()][] = Arr::except($article->toArray(), 'categories');
            }
        }

        $this->categories = $this->buildCategoryTree($categories, null, $articlesByCategory);

        $this->uncategorizedArticles = resolve_static(KnowledgeArticle::class, 'query')
            ->when(! ($this->showDrafts && $this->canManageDrafts), fn ($q) => $q->where('is_published', true))
            ->visibleToUser($user)
            ->whereDoesntHave('categories')
            ->when($this->search, fn ($q) => $q->where('title', 'like', '%'.$this->search.'%'))
            ->select(['id', 'title', 'is_published', 'sort_order'])
            ->orderBy('sort_order')
            ->get()
            ->toArray();
    }

    /**
     * @param  Collection<int, Category>  $categories
     * @param  array<int, array<int, array<string, mixed>>>  $articlesByCategory
     * @return array<int, array<string, mixed>>
     */
    protected function buildCategoryTree(
        Collection $categories,
        ?int $parentId,
        array $articlesByCategory
    ): array {
        return $categories
            ->where('parent_id', $parentId)
            ->map(fn (Category $category): array => array_merge($category->toArray(), [
                'articles' => $articlesByCategory[$category->getKey()] ?? [],
                'children' => $this->buildCategoryTree($categories, $category->getKey(), $articlesByCategory),
            ]))
            ->values()
            ->toArray();
    }

    public function loadPackageDocs(): void
    {
        $user = Auth::user();
        $trees = app(KnowledgeManager::class)->getAllVisibleDocsTrees($user);

        if ($this->search) {
            $trees = array_filter(array_map(function (array $config): array {
                $config['tree'] = $this->filterDocsTree($config['tree']);

                return $config;
            }, $trees), fn (array $config): bool => ! empty($config['tree']));
        }

        $this->packageDocs = $trees;
    }

    public function loadVersions(): void
    {
        if (! $this->articleForm->id) {
            $this->versions = [];

            return;
        }

        $this->versions = resolve_static(KnowledgeArticleVersion::class, 'query')
            ->where('knowledge_article_id', $this->articleForm->id)
            ->orderByDesc('version_number')
            ->get()
            ->toArray();
    }

    public function processEditorImage(): ?string
    {
        if (! $this->editorImage || ! $this->articleForm->id) {
            return null;
        }

        $article = resolve_static(KnowledgeArticle::class, 'query')
            ->whereKey($this->articleForm->id)->first();

        if (! $article) {
            return null;
        }

        try {
            if ($article->is_locked || ! $article->userCanEdit(Auth::user())) {
                throw new UnauthorizedException(403, __('You are not allowed to edit this article.'));
            }

            $media = UploadMedia::make([
                'model_type' => morph_alias(KnowledgeArticle::class),
                'model_id' => $article->getKey(),
                'collection_name' => 'editor-images',
                'name' => pathinfo($this->editorImage->getClientOriginalName(), PATHINFO_FILENAME),
                'file_name' => $this->editorImage->getClientOriginalName(),
                'media' => $this->editorImage->getRealPath(),
            ])
                ->checkPermission()
                ->validate()
                ->execute();
        } catch (UnauthorizedException|ValidationException $e) {
            exception_to_notifications($e, $this);

            return null;
        } finally {
            $this->editorImage = null;
        }

        return route('knowledge.media', ['media' => $media->getKey(), 'filename' => $media->file_name], false);
    }

    public function uploadScan(): void
    {
        $this->validate(['scanUpload' => 'required|file|mimetypes:application/pdf,image/*|max:51200']);

        if (! $this->articleForm->id) {
            $this->reset('scanUpload');

            return;
        }

        $article = resolve_static(KnowledgeArticle::class, 'query')
            ->whereKey($this->articleForm->id)->first();

        if (! $article) {
            $this->reset('scanUpload');

            return;
        }

        try {
            if ($article->is_locked || ! $article->userCanEdit(Auth::user())) {
                throw new UnauthorizedException(403, __('You are not allowed to edit this article.'));
            }

            UploadMedia::make([
                'model_type' => morph_alias(KnowledgeArticle::class),
                'model_id' => $article->getKey(),
                'collection_name' => 'scans',
                'name' => pathinfo($this->scanUpload->getClientOriginalName(), PATHINFO_FILENAME),
                'file_name' => $this->scanUpload->getClientOriginalName(),
                'media' => $this->scanUpload->getRealPath(),
            ])
                ->checkPermission()
                ->validate()
                ->execute();
        } catch (UnauthorizedException|ValidationException $e) {
            exception_to_notifications($e, $this);
        } finally {
            $this->reset('scanUpload');
        }
    }

    public function newArticle(?int $categoryId = null): void
    {
        $this->articleForm->reset();
        $this->attachments->reset();
        $this->articleForm->categories = $categoryId ? [$categoryId] : [];
        $this->editing = true;
        $this->canEdit = true;
        $this->selectedArticleId = null;
        $this->selectedPackageDoc = null;
    }

    public function saveArticle(): void
    {
        Session::put('selectedLanguageId', $this->languageId);

        try {
            $this->articleForm->save();
        } catch (ValidationException|UnauthorizedException $e) {
            exception_to_notifications($e, $this);

            return;
        }

        $this->attachments->stagedFiles = $this->trustedStagedAttachments();
        // The form keeps these between files and takes them from the client as well
        $this->attachments->media_type = null;
        $this->attachments->disk = 'local';
        $this->attachments->custom_properties = [];
        $this->attachments->parent_id = null;
        $this->attachments->model_id = $this->articleForm->id;
        $this->attachments->model_type = morph_alias(KnowledgeArticle::class);
        $this->attachments->collection_name = 'attachments';

        try {
            $this->attachments->save();
        } catch (ValidationException|UnauthorizedException $e) {
            exception_to_notifications($e, $this);
        }

        $this->editing = false;
        $this->loadCategories();

        if ($this->articleForm->id) {
            $this->selectArticle($this->articleForm->id);
        }
    }

    public function selectArticle(int $articleId): void
    {
        $user = Auth::user();
        $article = resolve_static(KnowledgeArticle::class, 'query')
            ->visibleToUser($user)
            ->draftsOnlyForEditors($user, $this->canManageDrafts)
            ->with(['categories', 'roles', 'tenants:id', 'users'])
            ->whereKey($articleId)->first();

        if (! $article) {
            return;
        }

        $this->selectedArticleId = $article->getKey();
        $this->articleForm->fill($article);
        $this->articleForm->categories = $article->categories->pluck('id')->toArray();
        $this->articleForm->tenants = $article->tenants->pluck('id')->toArray();
        $this->articleForm->visibility_mode = $article->visibility_mode ?? 'public';
        $this->articleForm->roles = $article->roles->map(fn ($role) => [
            'role_id' => $role->getKey(),
            'permission_level' => $role->pivot->permission_level,
        ])->toArray();
        $this->articleForm->users = $article->users->map(fn ($user) => [
            'user_id' => $user->getKey(),
            'permission_level' => $user->pivot->permission_level,
        ])->toArray();
        $this->attachments->reset();
        $this->attachments->fill($article->getMedia('attachments'));
        $this->editing = false;
        $this->canEdit = $this->canManageDrafts && ! $article->is_locked && $article->userCanEdit($user);
        $this->selectedPackageDoc = null;
        $this->dispatch('knowledge-content-loaded');
    }

    public function selectPackageDoc(string $package, string $relativePath): void
    {
        $manager = app(KnowledgeManager::class);
        $user = Auth::user();

        if (! $manager->isPackageVisibleToUser($package, $user)) {
            return;
        }

        $html = $manager->renderDoc($package, $relativePath);
        $packages = $manager->getRegisteredPackages();

        $this->selectedPackageDoc = [
            'package' => $package,
            'label' => $packages[$package]['label'] ?? $package,
            'path' => $relativePath,
            'html' => $html,
        ];

        $this->selectedArticleId = null;
        $this->selectedDocPackage = $package;
        $this->selectedDocPath = $relativePath;
        $this->articleForm->reset();
        $this->attachments->reset();
        $this->editing = false;
        $this->canEdit = false;
        $this->dispatch('knowledge-content-loaded');
    }

    public function updatedSearch(): void
    {
        $this->loadCategories();
        $this->loadPackageDocs();
    }

    public function updatedShowDrafts(): void
    {
        $this->loadCategories();
    }

    /**
     * stagedFiles comes back from the client in full, ids and file paths included.
     * Rebuild it from what the server can vouch for: existing entries may only be
     * attachments of this article marked for removal, new entries only files that
     * really sit in the Livewire upload folder.
     */
    protected function trustedStagedAttachments(): array
    {
        $ownIds = resolve_static(KnowledgeArticle::class, 'query')
            ->whereKey($this->articleForm->id)
            ->first()
            ?->getMedia('attachments')
            ->modelKeys() ?? [];

        return collect($this->attachments->stagedFiles)
            ->map(function (array $file) use ($ownIds): ?array {
                $shouldDelete = (bool) ($file['shouldDelete'] ?? false);

                if ($file['id'] ?? null) {
                    $id = filter_var($file['id'], FILTER_VALIDATE_INT);

                    return $shouldDelete && in_array($id, $ownIds, true)
                        ? ['id' => $id, 'shouldDelete' => true]
                        : null;
                }

                $temporaryName = (string) ($file['temporary_filename'] ?? '');

                if ($shouldDelete || $temporaryName === '' || basename($temporaryName) !== $temporaryName) {
                    return null;
                }

                $upload = TemporaryUploadedFile::createFromLivewire($temporaryName);

                if (! $upload->exists()) {
                    return null;
                }

                return [
                    'id' => null,
                    'name' => pathinfo($upload->getClientOriginalName(), PATHINFO_FILENAME),
                    'file_name' => $upload->getClientOriginalName(),
                    'media' => $upload->getRealPath(),
                    // newer flux-core versions take new files only from this signed name
                    'upload' => TemporaryUploadedFile::signPath($temporaryName),
                    'shouldDelete' => false,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    protected function ensureSuperAdmin(): void
    {
        abort_unless(Auth::user()?->hasRole('Super Admin'), 403);
    }

    /**
     * articleForm.id is locked and only set for an article the user may see, so
     * binding the version to it keeps versions of hidden articles out of reach.
     */
    protected function versionOfSelectedArticle(int $versionId): ?KnowledgeArticleVersion
    {
        if (! $this->articleForm->id) {
            return null;
        }

        return resolve_static(KnowledgeArticleVersion::class, 'query')
            ->where('knowledge_article_id', $this->articleForm->id)
            ->whereKey($versionId)
            ->first();
    }

    protected function findFileInTree(array $tree, string $prefix): ?array
    {
        foreach ($tree as $item) {
            if (($item['type'] ?? '') === 'file') {
                $currentPrefix = explode('-', pathinfo($item['relative_path'], PATHINFO_FILENAME))[0];
                if ($currentPrefix === $prefix) {
                    return $item;
                }
            }

            if (($item['type'] ?? '') === 'directory' && ! empty($item['children'])) {
                $found = $this->findFileInTree($item['children'], $prefix);
                if ($found) {
                    return $found;
                }
            }
        }

        return null;
    }

    protected function filterDocsTree(array $items): array
    {
        $search = mb_strtolower($this->search);

        return array_values(array_filter(array_map(function (array $item) use ($search): ?array {
            if (($item['type'] ?? '') === 'directory') {
                $item['children'] = $this->filterDocsTree($item['children'] ?? []);

                if (! empty($item['children']) || str_contains(mb_strtolower($item['name']), $search)) {
                    return $item;
                }

                return null;
            }

            if (str_contains(mb_strtolower($item['name']), $search)) {
                return $item;
            }

            return null;
        }, $items)));
    }
}

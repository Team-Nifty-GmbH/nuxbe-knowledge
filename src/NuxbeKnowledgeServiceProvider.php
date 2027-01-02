<?php

namespace TeamNiftyGmbH\NuxbeKnowledge;

use FluxErp\Facades\Action;
use FluxErp\Facades\Editor;
use FluxErp\Facades\Menu;
use FluxErp\Models\Category;
use FluxErp\Models\Role;
use FluxErp\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Laravel\Mcp\Facades\Mcp;
use Livewire\Livewire;
use TeamNiftyGmbH\NuxbeKnowledge\Actions\KnowledgeCategoryVisibility\UpdateKnowledgeCategoryVisibility;
use TeamNiftyGmbH\NuxbeKnowledge\Console\Commands\BackfillKnowledgeArticleSources;
use TeamNiftyGmbH\NuxbeKnowledge\Livewire\CategoryVisibility;
use TeamNiftyGmbH\NuxbeKnowledge\Livewire\Knowledge;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticleVersion;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeCategoryRole;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeCategoryUser;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgePackageAccess;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgePackageSetting;
use TeamNiftyGmbH\NuxbeKnowledge\Support\KnowledgeManager;
use TeamNiftyGmbH\NuxbeKnowledge\View\Components\EditorButtons\KnowledgeImageUpload;

class NuxbeKnowledgeServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->registerMorphMap();
        $this->registerActions();
        $this->registerRoutes();
        $this->registerMcp();
        $this->registerCommands();
        $this->registerMigrations();
        $this->registerMenu();
        $this->registerLivewireComponents();
        $this->registerDocs();
        $this->registerEditorButtons();
        $this->registerCategoryRelations();
        $this->registerCategoryForm();
    }

    public function register(): void
    {
        $this->app->singleton(KnowledgeManager::class);
        $this->registerTranslationsAndViews();
    }

    protected function registerActions(): void
    {
        Action::autoDiscover(__DIR__.'/Actions', __NAMESPACE__.'\\Actions');
    }

    protected function registerCommands(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([BackfillKnowledgeArticleSources::class]);
        }
    }

    /**
     * The MCP server needs laravel/mcp, which this package does not require: it comes
     * in with flux-ai wherever MCP is actually used. Without it there is simply no
     * endpoint. The server listing is flux-ai's, so it is filled in only where that
     * package is present.
     */
    protected function registerMcp(): void
    {
        if (! class_exists(Mcp::class)) {
            return;
        }

        $this->loadRoutesFrom(__DIR__.'/../routes/mcp.php');

        // laravel/mcp 1.2 refuses browser origins it does not know. The claude.ai
        // and claude.com connectors send theirs, so they have to stay accepted.
        config([
            'mcp.allowed_origins' => array_values(array_unique([
                ...(array) config('mcp.allowed_origins', []),
                'https://claude.ai',
                'https://claude.com',
            ])),
        ]);

        if (class_exists('NuxbeAi\\Mcp\\Servers\\FluxServer')) {
            config([
                'flux-ai.mcp.servers.tn_nuxbe_knowledge' => [
                    'name' => 'nuxbe-knowledge',
                    'path' => '/nuxbe-mcp/knowledge',
                    'description' => 'Knowledge base (wiki) search and capture',
                ],
            ]);
        }
    }

    protected function registerMenu(): void
    {
        Menu::register(
            route: 'knowledge',
            icon: 'book-open',
            label: 'Knowledge Base',
        );
    }

    protected function registerMigrations(): void
    {
        if ($this->app->runningInConsole()) {
            $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        }
    }

    protected function registerMorphMap(): void
    {
        Relation::morphMap([
            'knowledge_article' => KnowledgeArticle::class,
            'knowledge_article_version' => KnowledgeArticleVersion::class,
            'knowledge_category_role' => KnowledgeCategoryRole::class,
            'knowledge_category_user' => KnowledgeCategoryUser::class,
            'knowledge_package_setting' => KnowledgePackageSetting::class,
            'knowledge_package_access' => KnowledgePackageAccess::class,
        ]);
    }

    protected function registerRoutes(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
    }

    protected function registerLivewireComponents(): void
    {
        Livewire::component('nuxbe-knowledge.knowledge', Knowledge::class);
        Livewire::component('nuxbe-knowledge.category-visibility', CategoryVisibility::class);
    }

    protected function registerDocs(): void
    {
        if (! $this->app->bound(KnowledgeManager::class)) {
            return;
        }

        app(KnowledgeManager::class)->registerDocs(
            package: 'nuxbe-knowledge',
            path: [
                'de' => __DIR__.'/../docs/de',
                'en' => __DIR__.'/../docs/en',
            ],
            label: 'Nuxbe Knowledge',
            icon: 'book-open',
        );

        // The manual of the core features, which have no package of their own to register it.
        app(KnowledgeManager::class)->registerDocs(
            package: 'nuxbe',
            path: [
                'de' => __DIR__.'/../handbook/de',
                'en' => __DIR__.'/../handbook/en',
            ],
            label: 'nuxbe',
            icon: 'book-open',
        );
    }

    protected function registerEditorButtons(): void
    {
        Editor::registerButton(KnowledgeImageUpload::class);
    }

    protected function registerTranslationsAndViews(): void
    {
        $this->loadJsonTranslationsFrom(__DIR__.'/../lang');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'nuxbe-knowledge');
    }

    protected function registerCategoryRelations(): void
    {
        Category::resolveRelationUsing('knowledgeRoles', function (Category $category) {
            return $category->belongsToMany(Role::class, 'knowledge_category_role', 'category_id', 'role_id')
                ->withPivot('permission_level', 'visibility_mode')
                ->withTimestamps();
        });

        Category::resolveRelationUsing('knowledgeUsers', function (Category $category) {
            return $category->belongsToMany(User::class, 'knowledge_category_user', 'category_id', 'user_id')
                ->withPivot('permission_level', 'visibility_mode')
                ->withTimestamps();
        });
    }

    /**
     * The category form of the core has a stack for fields of packages.
     */
    protected function registerCategoryForm(): void
    {
        View::composer('flux::livewire.settings.categories', function (): void {
            if (resolve_static(UpdateKnowledgeCategoryVisibility::class, 'canPerformAction', [false])) {
                View::make('nuxbe-knowledge::partials.category-visibility')->render();
            }
        });
    }
}

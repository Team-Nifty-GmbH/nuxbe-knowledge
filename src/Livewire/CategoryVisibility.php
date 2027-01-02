<?php

namespace TeamNiftyGmbH\NuxbeKnowledge\Livewire;

use FluxErp\Models\Category;
use FluxErp\Traits\Livewire\Actions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Spatie\Permission\Exceptions\UnauthorizedException;
use TeamNiftyGmbH\NuxbeKnowledge\Actions\KnowledgeArticle\UpdateKnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Actions\KnowledgeCategoryVisibility\UpdateKnowledgeCategoryVisibility;
use TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticle;

/**
 * Sits in the category form of the core and is saved together with it. A component of
 * its own, because other packages already replace the form and the component of the core.
 */
class CategoryVisibility extends Component
{
    use Actions;

    #[Locked]
    public ?int $categoryId = null;

    #[Locked]
    public bool $hasOtherEntries = false;

    /** Counts up with every category loaded, so the selects start over with its entries. */
    #[Locked]
    public int $loads = 0;

    /** @var array<string, int> Articles of the category that ignore the setting, by mode */
    #[Locked]
    public array $notFollowing = [];

    /** @var array<string, mixed> */
    #[Locked]
    public array $stored = [];

    public array $roles = [];

    public array $users = [];

    public string $visibilityMode = 'public';

    public function mount(): void
    {
        $this->stored = $this->choice();
    }

    public function render(): View
    {
        return view('nuxbe-knowledge::livewire.category-visibility');
    }

    public function load(?int $categoryId): void
    {
        // The entries name roles and users
        resolve_static(UpdateKnowledgeCategoryVisibility::class, 'canPerformAction');

        $this->resetExcept('loads');
        $this->loads++;

        $category = resolve_static(Category::class, 'query')
            ->where('model_type', morph_alias(KnowledgeArticle::class))
            ->whereKey($categoryId)
            ->first();

        if ($category) {
            $roles = $category->knowledgeRoles()->get();
            $users = $category->knowledgeUsers()->get();
            $modes = $roles->concat($users)->pluck('pivot.visibility_mode')->unique();

            $this->categoryId = $category->getKey();
            $this->hasOtherEntries = $modes->count() > 1;
            // An agent adds itself as whitelist, so next to a blacklist the blacklist is what a person chose
            $this->visibilityMode = $modes->contains('blacklist') ? 'blacklist' : $modes->first() ?? 'public';
            $this->roles = $roles->where('pivot.visibility_mode', $this->visibilityMode)->modelKeys();
            $this->users = $users->where('pivot.visibility_mode', $this->visibilityMode)->modelKeys();
            $this->notFollowing = [
                'whitelist' => $this->countNotFollowing('whitelist'),
                'blacklist' => $this->countNotFollowing('blacklist'),
            ];
        }

        $this->stored = $this->choice();
    }

    /**
     * Called once the category itself is saved, with its id, which a new category only has by then.
     */
    public function save(int $categoryId): bool
    {
        if ($this->categoryId && $this->categoryId !== $categoryId) {
            return false;
        }

        if ($this->choice() === $this->stored) {
            return true;
        }

        try {
            UpdateKnowledgeCategoryVisibility::make([
                'category_id' => $categoryId,
                'visibility_mode' => $this->visibilityMode,
                'roles' => $this->roles,
                'users' => $this->users,
            ])
                ->checkPermission()
                ->validate()
                ->execute();
        } catch (ValidationException|UnauthorizedException $e) {
            // The form is closed by now, so the message has to say what is missing
            $this->toast()
                ->error(
                    __('The visibility of this category was not saved.'),
                    $this->roles || $this->users
                        ? $e->getMessage()
                        : __('Choose at least one role or user, otherwise the setting is not saved.')
                )
                ->send();

            return false;
        }

        $this->stored = $this->choice();

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    protected function choice(): array
    {
        return [$this->visibilityMode, $this->roles, $this->users];
    }

    /**
     * Only articles the user may see, so the number tells nothing about hidden ones.
     */
    protected function countNotFollowing(string $mode): int
    {
        $user = Auth::user();

        return resolve_static(KnowledgeArticle::class, 'query')
            ->visibleToUser($user)
            ->draftsOnlyForEditors($user, resolve_static(UpdateKnowledgeArticle::class, 'canPerformAction', [false]))
            ->whereHas('categories', fn (Builder $query) => $query->whereKey($this->categoryId))
            ->where(fn (Builder $query) => $query
                ->where('visibility_mode', '!=', $mode)
                ->orWhereHas('roles')
                ->orWhereHas('users'))
            ->count();
    }
}

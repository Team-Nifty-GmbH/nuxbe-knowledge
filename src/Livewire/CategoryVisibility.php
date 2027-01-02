<?php

namespace TeamNiftyGmbH\NuxbeKnowledge\Livewire;

use FluxErp\Models\Category;
use FluxErp\Traits\Livewire\Actions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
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

    /** @var array<int, array{type: string, id: int, mode: string, level: string}> What is stored for the category */
    #[Locked]
    public array $entries = [];

    /** @var array<string, int> Articles that become visible to everyone once their mode has no entries here */
    #[Locked]
    public array $following = [];

    /** Counts up with every category loaded, so the selects start over with its entries. */
    #[Locked]
    public int $loads = 0;

    /** @var array<string, int> Articles of the category that ignore the setting, by mode */
    #[Locked]
    public array $notFollowing = [];

    /** @var array<string, mixed> */
    #[Locked]
    public array $stored = [];

    /** Null when emptied with the clear button of the select, as is $users */
    public ?array $roles = [];

    public ?array $users = [];

    public string $visibilityMode = 'public';

    public function mount(): void
    {
        $this->stored = $this->choice();
    }

    public function render(): View
    {
        [, $roles, $users] = $this->choice();
        $entries = collect($this->entries);
        $hasChanged = $this->choice() !== $this->stored;
        $isChosen = fn (array $entry): bool => in_array($entry['id'], $entry['type'] === 'user' ? $users : $roles);
        $changing = $hasChanged ? $entries : collect();
        $opening = array_diff_key($this->following, [$this->visibilityMode => true]);

        return view('nuxbe-knowledge::livewire.category-visibility', [
            'hasOtherEntries' => $entries->pluck('mode')->unique()->count() > 1,
            'losesEdit' => $changing->reject($isChosen)->contains('level', 'edit'),
            'losesUsers' => $changing
                ->reject(fn (array $entry): bool => $entry['mode'] === $this->visibilityMode && $isChosen($entry))
                ->contains('type', 'user'),
            'opening' => $hasChanged && $opening ? array_sum($opening) : null,
        ]);
    }

    /**
     * A list for one mode means the opposite in the other, so it is never carried over.
     */
    public function updatedVisibilityMode(): void
    {
        [$mode, $roles, $users] = $this->stored;

        $this->roles = $this->visibilityMode === $mode ? $roles : [];
        $this->users = $this->visibilityMode === $mode ? $users : [];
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
            $this->entries = [...$this->entriesOf('role', $roles), ...$this->entriesOf('user', $users)];
            $modes = collect($this->entries)->pluck('mode')->unique();

            $this->categoryId = $category->getKey();
            // An agent adds itself as whitelist, so next to a blacklist the blacklist is what a person chose
            $this->visibilityMode = $modes->contains('blacklist') ? 'blacklist' : $modes->first() ?? 'public';
            $this->roles = $roles->where('pivot.visibility_mode', $this->visibilityMode)->modelKeys();
            $this->users = $users->where('pivot.visibility_mode', $this->visibilityMode)->modelKeys();
            $this->notFollowing = [
                'whitelist' => $this->countNotFollowing('whitelist'),
                'blacklist' => $this->countNotFollowing('blacklist'),
            ];
            $this->following = $modes
                ->mapWithKeys(fn (string $mode): array => [$mode => $this->countOpening($mode)])
                ->all();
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

        [$mode, $roles, $users] = $this->choice();

        try {
            UpdateKnowledgeCategoryVisibility::make([
                'category_id' => $categoryId,
                'visibility_mode' => $mode,
                'roles' => $roles,
                'users' => $users,
            ])
                ->checkPermission()
                ->validate()
                ->execute();
        } catch (ValidationException|UnauthorizedException $e) {
            // The form is closed by now, so the message has to say what is missing
            $this->toast()
                ->error(
                    __('The visibility of this category was not saved.'),
                    $e instanceof ValidationException && array_keys($e->errors()) === ['users']
                        ? __('Choose at least one role or user, otherwise the setting is not saved.')
                        : $e->getMessage()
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
        return [$this->visibilityMode, $this->roles ?? [], $this->users ?? []];
    }

    /**
     * Only articles the user may see, so the number tells nothing about hidden ones.
     */
    protected function articles(): Builder
    {
        $user = Auth::user();

        return resolve_static(KnowledgeArticle::class, 'query')
            ->visibleToUser($user)
            ->draftsOnlyForEditors($user, resolve_static(UpdateKnowledgeArticle::class, 'canPerformAction', [false]))
            ->whereHas('categories', fn (Builder $query) => $query->whereKey($this->categoryId));
    }

    protected function countNotFollowing(string $mode): int
    {
        return $this->articles()
            ->where(fn (Builder $query) => $query
                ->where('visibility_mode', '!=', $mode)
                ->orWhereHas('roles')
                ->orWhereHas('users'))
            ->count();
    }

    /**
     * Articles that follow this category and no other one with the same mode.
     */
    protected function countOpening(string $mode): int
    {
        return $this->articles()
            ->where('visibility_mode', $mode)
            ->whereDoesntHave('roles')
            ->whereDoesntHave('users')
            ->whereDoesntHave('categories', fn (Builder $query) => $query
                ->whereKeyNot($this->categoryId)
                ->where(fn (Builder $query) => $query
                    ->whereHas('knowledgeRoles', fn (Builder $query) => $query->where('visibility_mode', $mode))
                    ->orWhereHas('knowledgeUsers', fn (Builder $query) => $query->where('visibility_mode', $mode))))
            ->count();
    }

    /**
     * @return array<int, array{type: string, id: int, mode: string, level: string}>
     */
    protected function entriesOf(string $type, Collection $models): array
    {
        return $models
            ->map(fn (Model $model): array => [
                'type' => $type,
                'id' => $model->getKey(),
                'mode' => $model->pivot->visibility_mode,
                'level' => $model->pivot->permission_level,
            ])
            ->all();
    }
}

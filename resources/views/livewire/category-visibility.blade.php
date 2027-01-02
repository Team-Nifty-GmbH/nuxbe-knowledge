{{-- Lives in the edit-category-modal of the core and follows the category open there --}}
<div
    x-data="{
        ready: false,
        stop: null,
        get category() {
            return $wire.$parent?.category ?? {};
        },
        get applies() {
            return this.category.model_type === @js(morph_alias(\TeamNiftyGmbH\NuxbeKnowledge\Models\KnowledgeArticle::class));
        },
        init() {
            this.stop = $wire.$parent?.$intercept('save', ({ onSuccess }) => {
                onSuccess((saved) => {
                    if (saved && this.ready && this.applies) $wire.save(this.category.id);
                });
            });
        },
        destroy() {
            this.stop?.();
        },
        async load() {
            this.ready = false;
            if (this.applies || ! this.category.id) await $wire.load(this.category.id ?? null);
            this.ready = true;
        },
    }"
    x-on:modal:edit-category-modal-open.window="load()"
>
    <div
        x-cloak
        x-show="applies"
        x-bind:class="! ready && 'pointer-events-none opacity-50'"
        class="mt-2 space-y-3 rounded-lg border border-gray-200 p-4 dark:border-gray-700"
    >
        <h3 class="text-sm font-medium dark:text-gray-200">{{ __('Visibility of the articles') }}</h3>

        <div wire:key="category-visibility-mode-{{ $loads }}">
            <x-select.styled
                wire:model.live="visibilityMode"
                :label="__('Visibility Mode')"
                required
                :options="[
                    ['label' => __('Public: no restriction by this category'), 'value' => 'public'],
                    ['label' => __('Whitelist: only these roles and users'), 'value' => 'whitelist'],
                    ['label' => __('Blacklist: all except these roles and users'), 'value' => 'blacklist'],
                ]"
                select="label:label|value:value"
            />
        </div>

        @if (! is_null($opening))
            <p class="text-xs text-amber-700 dark:text-amber-400">
                {{ __('Articles that follow the current setting become visible to everyone. Of those you can see: :count.', ['count' => $opening]) }}
            </p>
        @endif

        @if ($losesUsers)
            <p class="text-xs text-amber-700 dark:text-amber-400">
                {{ __('Saving removes existing user entries. An agent whose entry is removed loses this category.') }}
            </p>
        @elseif ($hasOtherEntries)
            <p class="text-xs text-amber-700 dark:text-amber-400">
                {{ __('This category also has whitelist entries, for example from an agent. Changing the setting here removes them.') }}
            </p>
        @endif

        @if ($losesEdit)
            <p class="text-xs text-amber-700 dark:text-amber-400">
                {{ __('Saving also removes the permission to edit articles of this category from roles or users.') }}
            </p>
        @endif

        @if ($visibilityMode !== 'public')
            <div wire:key="category-visibility-roles-{{ $visibilityMode }}-{{ $loads }}">
                <x-select.styled
                    wire:model.live="roles"
                    :label="__('Roles')"
                    multiple
                    select="label:label|value:id"
                    unfiltered
                    :request="['url' => route('search', \FluxErp\Models\Role::class), 'method' => 'POST']"
                />
            </div>
            <div wire:key="category-visibility-users-{{ $visibilityMode }}-{{ $loads }}">
                <x-select.styled
                    wire:model.live="users"
                    :label="__('Users')"
                    multiple
                    select="label:label|value:id"
                    unfiltered
                    :request="['url' => route('search', \FluxErp\Models\User::class), 'method' => 'POST']"
                />
            </div>

            @if (! $roles && ! $users)
                <p class="text-xs text-amber-700 dark:text-amber-400">
                    {{ __('Choose at least one role or user, otherwise the setting is not saved.') }}
                </p>
            @endif

            <p class="text-xs text-gray-500 dark:text-gray-400">
                {{ $visibilityMode === 'whitelist'
                    ? __('Applies only to articles set to Whitelist that have no roles or users of their own. Subcategories are not included.')
                    : __('Applies only to articles set to Blacklist that have no roles or users of their own. Subcategories are not included.') }}
                {{ __('New articles start as Public.') }}
            </p>

            @if ($count = $notFollowing[$visibilityMode] ?? 0)
                <p class="text-xs text-amber-700 dark:text-amber-400">
                    {{ __('Articles in this category that do not follow this setting: :count.', ['count' => $count]) }}
                    {{ __('This category does not restrict them, public articles are visible to everyone.') }}
                </p>
            @endif
        @endif
    </div>
</div>

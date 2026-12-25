@props([
    'items',
    'package',
    'selectedPackageDoc' => null,
    'isSearching' => false,
])

@foreach ($items as $item)
    @if (($item['type'] ?? '') === 'file')
        <button
            type="button"
            class="{{ $selectedPackageDoc && $selectedPackageDoc['package'] === $package && $selectedPackageDoc['path'] === $item['relative_path'] ? 'bg-primary-50 text-primary-700 dark:bg-primary-900/20 dark:text-primary-400' : '' }} block w-full cursor-pointer rounded px-2 py-1 text-left text-sm hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700"
            wire:click="selectPackageDoc('{{ $package }}', '{{ $item['relative_path'] }}')"
            x-on:click="sidebarOpen = false"
        >
            {{ $item['name'] }}
        </button>
    @elseif (($item['type'] ?? '') === 'directory')
        <div
            x-data="{ subOpen: @js($isSearching) }"
            x-init="
                $watch('$wire.search', (value) => {
                    if (value.length > 0) subOpen = true
                })
            "
            class="w-full"
        >
            <div
                class="flex cursor-pointer items-center gap-1 rounded px-2 py-1 hover:bg-gray-100 dark:hover:bg-gray-700"
                x-on:click="subOpen = !subOpen"
            >
                <button
                    type="button"
                    class="flex flex-1 cursor-pointer items-center gap-1 text-left"
                    x-bind:aria-expanded="subOpen"
                >
                    <x-icon
                        name="chevron-right"
                        class="h-3 w-3 transition-transform"
                        x-bind:class="subOpen && 'rotate-90'"
                    />
                    <span class="text-sm dark:text-gray-300">
                        {{ $item['name'] }}
                    </span>
                </button>
            </div>

            <div
                x-show="subOpen"
                x-cloak
                class="ml-4 space-y-0.5 border-l border-gray-100 dark:border-gray-700"
            >
                <x-nuxbe-knowledge::knowledge-item
                    :items="$item['children']"
                    :package="$package"
                    :selectedPackageDoc="$selectedPackageDoc"
                    :is-searching="$isSearching"
                />
            </div>
        </div>
    @endif
@endforeach

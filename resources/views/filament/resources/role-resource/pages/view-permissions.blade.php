<x-filament::grid class="gap-4">
    @foreach($role->permissions->groupBy(function ($permission) {
        return explode('-', $permission->name)[0];
    }) as $group => $permissions)
        <x-filament::section>
            <x-slot name="heading">
                {{ Str::title($group) }}
            </x-slot>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($permissions as $permission)
                    <div class="p-4 bg-gray-50 dark:bg-gray-800 rounded-lg">
                        <div class="font-medium text-sm">
                            {{ Str::title(str_replace('-', ' ', $permission->name)) }}
                        </div>
                        @if($permission->description)
                            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                                {{ $permission->description }}
                            </p>
                        @endif
                    </div>
                @endforeach
            </div>
        </x-filament::section>
    @endforeach
</x-filament::grid>

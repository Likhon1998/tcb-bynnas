<x-layouts.app :title="__('Settings')" :subtitle="__('Company defaults and configurable role permissions')">
    <div class="space-y-6">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('System') }}</p>
            <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Settings') }}</h1>
            <p class="mt-1 text-sm font-medium text-ink-muted">{{ __('Owner-managed preferences and permission matrix. Super Admin rights stay locked.') }}</p>
        </div>

        <x-card>
            <x-slot:header><h2 class="text-base font-extrabold text-ink">{{ __('General') }}</h2></x-slot:header>
            <form method="POST" action="{{ route('settings.general') }}" class="grid gap-4 md:grid-cols-2">
                @csrf
                @method('PUT')
                <x-form.input name="company_name" :label="__('Company name')" :value="old('company_name', $settings['company_name'])" :required="true" />
                <x-form.input name="timezone" :label="__('Timezone')" :value="old('timezone', $settings['timezone'])" :required="true" />
                <label class="flex items-center gap-2 text-sm font-semibold text-ink md:col-span-2">
                    <input type="checkbox" name="allow_negative_stock" value="1" class="rounded border-sidebar-border" @checked(old('allow_negative_stock', $settings['allow_negative_stock']))>
                    {{ __('Allow negative stock (emergency override — keep off for normal operations)') }}
                </label>
                <label class="flex items-center gap-2 text-sm font-semibold text-ink md:col-span-2">
                    <input type="checkbox" name="sales_require_approval" value="1" class="rounded border-sidebar-border" @checked(old('sales_require_approval', $settings['sales_require_approval']))>
                    {{ __('Sales require admin approval (managers submit; admin approves before stock is reduced)') }}
                </label>
                <div class="md:col-span-2">
                    <x-button type="submit">{{ __('Save general settings') }}</x-button>
                </div>
            </form>
        </x-card>

        @foreach ($roles as $role)
            <x-card>
                <x-slot:header>
                    <div>
                        <h2 class="text-base font-extrabold text-ink">{{ $role->name }}</h2>
                        <p class="text-xs font-medium text-ink-muted">{{ $role->description }}</p>
                    </div>
                </x-slot:header>

                @if ($role->slug === 'super-admin')
                    <p class="text-sm font-medium text-ink-muted">{{ __('This role always has full access and cannot be restricted.') }}</p>
                @else
                    <form method="POST" action="{{ route('settings.role-permissions', $role) }}" class="space-y-4">
                        @csrf
                        @method('PUT')
                        @foreach ($permissionGroups as $group => $permissions)
                            <div>
                                <p class="mb-2 text-xs font-bold uppercase tracking-[0.12em] text-ink-soft">{{ __(ucfirst((string) $group)) }}</p>
                                <div class="grid gap-2 md:grid-cols-2 xl:grid-cols-3">
                                    @foreach ($permissions as $permission)
                                        <label class="flex items-center gap-2 rounded-2xl bg-surface px-3 py-2 text-sm font-semibold text-ink">
                                            <input
                                                type="checkbox"
                                                name="permissions[]"
                                                value="{{ $permission->slug }}"
                                                class="rounded border-sidebar-border"
                                                @checked($role->permissions->contains('slug', $permission->slug))
                                            >
                                            {{ $permission->name }}
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                        <x-button type="submit">{{ __('Save :name permissions', ['name' => $role->name]) }}</x-button>
                    </form>
                @endif
            </x-card>
        @endforeach
    </div>
</x-layouts.app>
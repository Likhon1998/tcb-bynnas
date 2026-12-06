<x-layouts.app :title="__('User Management')" :subtitle="__('Roles, location assignment and account access')">
    <div class="page-stack">
        <div class="page-toolbar">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Config') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Users') }}</h1>
                <p class="mt-1 text-sm font-medium text-ink-muted">{{ __('Assign roles and restrict operators to their locations.') }}</p>
            </div>
            <x-button href="{{ route('users.create') }}"><x-icon name="plus" :size="16" /> {{ __('Add user') }}</x-button>
        </div>

        <x-card>
            <form method="GET" class="grid gap-3 md:grid-cols-4">
                <input type="search" name="search" value="{{ $filters['search'] }}" class="ui-input md:col-span-2" placeholder="{{ __('Search name or email') }}">
                <x-form.select name="role_id">
                    <option value="">{{ __('All roles') }}</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->id }}" @selected($filters['role_id'] == $role->id)>{{ $role->name }}</option>
                    @endforeach
                </x-form.select>
                <div class="flex gap-2">
                    <x-button type="submit" variant="secondary">{{ __('Filter') }}</x-button>
                    <x-button href="{{ route('users.index') }}" variant="ghost">{{ __('Clear') }}</x-button>
                </div>
            </form>
        </x-card>

        <x-card :padding="false">
            <x-table.index class="rounded-none border-0 shadow-none">
                <x-slot:head>
                    <x-table.th>{{ __('Name') }}</x-table.th>
                    <x-table.th>{{ __('Role') }}</x-table.th>
                    <x-table.th>{{ __('Location') }}</x-table.th>
                    <x-table.th>{{ __('Status') }}</x-table.th>
                    <x-table.th></x-table.th>
                </x-slot:head>
                @foreach ($users as $user)
                    <tr>
                        <x-table.td>
                            <div class="font-bold text-ink">{{ $user->name }}</div>
                            <div class="text-xs text-ink-muted">{{ $user->email }}</div>
                        </x-table.td>
                        <x-table.td>{{ $user->role?->name ?: '—' }}</x-table.td>
                        <x-table.td>{{ $user->location?->name ?: __('All locations') }}</x-table.td>
                        <x-table.td>
                            <span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $user->is_active ? 'bg-accent-mint text-accent-mint-ink' : 'bg-accent-coral text-accent-coral-ink' }}">
                                {{ $user->is_active ? __('Active') : __('Inactive') }}
                            </span>
                        </x-table.td>
                        <x-table.td class="text-right">
                            <div class="inline-flex gap-1">
                                <a href="{{ route('users.edit', $user) }}" class="rounded-xl p-2 text-ink-muted hover:bg-surface"><x-icon name="pencil" :size="16" /></a>
                                <form method="POST" action="{{ route('users.toggle-status', $user) }}">@csrf @method('PATCH')
                                    <button type="submit" class="rounded-xl p-2 text-ink-muted hover:bg-surface"><x-icon name="power" :size="16" /></button>
                                </form>
                            </div>
                        </x-table.td>
                    </tr>
                @endforeach
            </x-table.index>
            <div class="px-3 py-2.5">{{ $users->links() }}</div>
        </x-card>
    </div>
</x-layouts.app>
<x-layouts.app :title="__('User Management')" :subtitle="__('Roles, location assignment and account access')">
    <div class="page-stack">
        <div class="page-toolbar">
            <div class="page-toolbar-copy min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-ink-soft">{{ __('Config') }}</p>
                <h1>{{ __('Users') }}</h1>
                <p>{{ __('Assign roles and restrict operators to their locations.') }}</p>
            </div>
            <div class="page-toolbar-actions">
                <x-button href="{{ route('users.create') }}" size="sm"><x-icon name="plus" :size="14" /> {{ __('Add user') }}</x-button>
            </div>
        </div>

        <x-card>
            <form method="GET" class="filter-bar filter-bar-dense">
                <input type="search" name="search" value="{{ $filters['search'] }}" class="ui-input !min-h-8" placeholder="{{ __('Search name or email') }}">
                <x-form.select name="role_id" class="!min-h-8">
                    <option value="">{{ __('All roles') }}</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->id }}" @selected($filters['role_id'] == $role->id)>{{ $role->name }}</option>
                    @endforeach
                </x-form.select>
                <div class="filter-actions flex flex-wrap gap-2">
                    <x-button type="submit" variant="secondary" size="sm">{{ __('Filter') }}</x-button>
                    <x-button href="{{ route('users.index') }}" variant="ghost" size="sm">{{ __('Clear') }}</x-button>
                </div>
            </form>
        </x-card>

        <x-card :padding="false">
            <div class="divide-y divide-[#e4ebe6] xl:hidden">
                @forelse ($users as $user)
                    <article class="space-y-2 px-3 py-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="truncate text-[13px] font-extrabold text-ink">{{ $user->name }}</p>
                                <p class="mt-0.5 truncate text-[11px] text-ink-muted">{{ $user->email }}</p>
                            </div>
                            <span class="status-pill shrink-0 {{ $user->is_active ? 'status-pill-active' : 'status-pill-inactive' }}">
                                {{ $user->is_active ? __('Active') : __('Inactive') }}
                            </span>
                        </div>
                        <div class="grid grid-cols-2 gap-1.5">
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase text-ink-soft">{{ __('Role') }}</p>
                                <p class="mt-0.5 truncate text-[12px] font-bold text-ink">{{ $user->role?->name ?: '—' }}</p>
                            </div>
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase text-ink-soft">{{ __('Location') }}</p>
                                <p class="mt-0.5 truncate text-[12px] font-bold text-ink">{{ $user->location?->name ?: __('All locations') }}</p>
                            </div>
                        </div>
                        <div class="card-row-actions" data-cols="2">
                            <a href="{{ route('users.edit', $user) }}" title="{{ __('Edit') }}"><x-icon name="pencil" :size="14" /></a>
                            <form method="POST" action="{{ route('users.toggle-status', $user) }}">@csrf @method('PATCH')
                                <button type="submit" title="{{ __('Toggle status') }}"><x-icon name="power" :size="14" /></button>
                            </form>
                        </div>
                    </article>
                @empty
                    <div class="px-4 py-8 text-center text-[13px] text-ink-muted">{{ __('No users found.') }}</div>
                @endforelse
            </div>

            <div class="hidden xl:block">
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
                                <div class="table-actions">
                                    <a href="{{ route('users.edit', $user) }}" class="table-action" title="{{ __('Edit') }}"><x-icon name="pencil" :size="14" /></a>
                                    <form method="POST" action="{{ route('users.toggle-status', $user) }}">@csrf @method('PATCH')
                                        <button type="submit" class="table-action" title="{{ __('Toggle status') }}"><x-icon name="power" :size="14" /></button>
                                    </form>
                                </div>
                            </x-table.td>
                        </tr>
                    @endforeach
                </x-table.index>
            </div>
            <div class="border-t border-sidebar-border px-3 py-2.5">{{ $users->links() }}</div>
        </x-card>
    </div>
</x-layouts.app>

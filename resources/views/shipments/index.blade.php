<x-layouts.app :title="__('Shipments')" :subtitle="__('Daily arrival recording and receiving workflow')">
    <div class="page-stack">
        <div class="page-toolbar">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Operations') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Daily Shipments') }}</h1>
                <p class="mt-1 text-sm font-medium text-ink-muted">{{ __('Create shipments without changing stock. Confirm receiving to post inventory once.') }}</p>
            </div>
            <x-button href="{{ route('shipments.create') }}">
                <x-icon name="plus" :size="16" />
                {{ __('New Shipment') }}
            </x-button>
        </div>

        <div class="grid gap-1.5 sm:grid-cols-2 xl:grid-cols-4">
            <div class="stat-card stat-card-mint"><p class="text-sm font-bold opacity-80">{{ __('Total') }}</p><p class="mt-2 text-xl font-bold">{{ number_format($summary['total']) }}</p></div>
            <div class="stat-card stat-card-lavender"><p class="text-sm font-bold opacity-80">{{ __('Pending') }}</p><p class="mt-2 text-xl font-bold">{{ number_format($summary['pending']) }}</p></div>
            <div class="stat-card stat-card-lime"><p class="text-sm font-bold opacity-80">{{ __('Received') }}</p><p class="mt-2 text-xl font-bold">{{ number_format($summary['received']) }}</p></div>
            <div class="stat-card stat-card-coral"><p class="text-sm font-bold opacity-80">{{ __('Partial') }}</p><p class="mt-2 text-xl font-bold">{{ number_format($summary['partial']) }}</p></div>
        </div>

        <x-card>
            <form method="GET" action="{{ route('shipments.index') }}" class="grid gap-3 lg:grid-cols-4">
                <div class="relative lg:col-span-2">
                    <x-icon name="search" :size="16" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-soft" />
                    <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="{{ __('Search reference, driver, vehicle, responsible person...') }}" class="ui-input pl-10">
                </div>
                <x-form.select name="status">
                    <option value="">{{ __('All statuses') }}</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </x-form.select>
                <x-form.select name="location_id">
                    <option value="">{{ __('All locations') }}</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected($filters['location_id'] == $location->id)>{{ $location->name }}</option>
                    @endforeach
                </x-form.select>
                <x-form.select name="driver_id">
                    <option value="">{{ __('All drivers') }}</option>
                    @foreach ($drivers as $driver)
                        <option value="{{ $driver->id }}" @selected($filters['driver_id'] == $driver->id)>{{ $driver->name }}</option>
                    @endforeach
                </x-form.select>
                <x-form.select name="vehicle_id">
                    <option value="">{{ __('All vehicles') }}</option>
                    @foreach ($vehicles as $vehicle)
                        <option value="{{ $vehicle->id }}" @selected($filters['vehicle_id'] == $vehicle->id)>{{ $vehicle->displayName() }}</option>
                    @endforeach
                </x-form.select>
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="ui-input" title="{{ __('From date') }}">
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="ui-input" title="{{ __('To date') }}">
                <div class="flex flex-wrap gap-2 lg:col-span-4">
                    <x-button type="submit" variant="secondary"><x-icon name="filter" :size="16" /> {{ __('Filter') }}</x-button>
                    @if (collect($filters)->filter()->isNotEmpty())
                        <x-button href="{{ route('shipments.index') }}" variant="ghost">{{ __('Clear') }}</x-button>
                    @endif
                </div>
            </form>
        </x-card>

        <x-card :padding="false">
            <div class="overflow-x-auto">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <x-table.th>{{ __('Reference') }}</x-table.th>
                            <x-table.th>{{ __('Date / Arrival') }}</x-table.th>
                            <x-table.th>{{ __('Location') }}</x-table.th>
                            <x-table.th>{{ __('Transport') }}</x-table.th>
                            <x-table.th>{{ __('Products') }}</x-table.th>
                            <x-table.th>{{ __('Status') }}</x-table.th>
                            <x-table.th class="text-right">{{ __('Actions') }}</x-table.th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($shipments as $shipment)
                            <tr>
                                <x-table.td>
                                    <a href="{{ route('shipments.show', $shipment) }}" class="font-bold hover:text-brand-700">{{ $shipment->reference_number }}</a>
                                    @if ($shipment->responsible_person)
                                        <p>{{ $shipment->responsible_person }}</p>
                                    @endif
                                </x-table.td>
                                <x-table.td>
                                    <span class="font-bold">{{ $shipment->shipment_date?->format('d M Y') }}</span>
                                    <p>{{ $shipment->arrival_time ? \Illuminate\Support\Str::of($shipment->arrival_time)->substr(0, 5) : '—' }}</p>
                                </x-table.td>
                                <x-table.td>{{ $shipment->location?->name ?: '—' }}</x-table.td>
                                <x-table.td>
                                    <span class="font-bold">{{ $shipment->driver_name ?: $shipment->driver?->name ?: '—' }}</span>
                                    <p>{{ $shipment->vehicle_registration ?: $shipment->vehicle?->plate_number ?: '—' }}</p>
                                </x-table.td>
                                <x-table.td><span class="rounded-lg bg-surface font-bold">{{ $shipment->items_count }}</span></x-table.td>
                                <x-table.td>
                                    <span class="rounded-full font-bold uppercase {{ $shipment->status->badgeClasses() }}">
                                        {{ $shipment->status->label() }}
                                    </span>
                                </x-table.td>
                                <x-table.td>
                                    <div class="flex items-center justify-end">
                                        <x-detail-preview-trigger
                                            :url="route('shipments.show', [$shipment, 'modal' => 1])"
                                            :title="$shipment->reference_number"
                                            :subtitle="trim(($shipment->location?->name ?: '').' · '.($shipment->shipment_date?->format('d M Y') ?: '').' · '.$shipment->status->label(), ' ·')"
                                        />
                                        @if ($shipment->status->isEditable())
                                            <a href="{{ route('shipments.edit', $shipment) }}" title="{{ __('Edit') }}"><x-icon name="pencil" :size="14" /></a>
                                        @endif
                                        <a href="{{ route('shipments.print', $shipment) }}" target="_blank" title="{{ __('Print') }}"><x-icon name="printer" :size="14" /></a>
                                    </div>
                                </x-table.td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-10 text-center text-sm text-ink-muted">{{ __('No shipments found for the selected filters.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($shipments->hasPages())
                <div class="border-t border-sidebar-border px-3 py-2.5">{{ $shipments->links() }}</div>
            @endif
        </x-card>
    </div>
</x-layouts.app>
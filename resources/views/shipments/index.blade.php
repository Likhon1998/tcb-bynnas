<x-layouts.app :title="__('Shipments')" :subtitle="__('Daily arrival recording and receiving workflow')">
    <div class="page-stack">
        <div class="page-toolbar">
            <div class="page-toolbar-copy min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-ink-soft">{{ __('Stock & Logistics') }}</p>
                <h1>{{ __('Shipments') }}</h1>
                <p>{{ __('Save a chalan here. Stock is added only after admin checks the chalan and live product.') }}</p>
            </div>
            <div class="page-toolbar-actions">
                <x-button href="{{ route('shipments.create') }}" size="sm">
                    <x-icon name="plus" :size="14" />
                    {{ __('New Shipment') }}
                </x-button>
            </div>
        </div>

        @if (auth()->user()?->canApproveChalan() && ($summary['pending'] ?? 0) > 0)
            <x-alert type="warning">
                {{ __(':count chalan(s) are waiting for admin approval. Check the chalan photo and live stock, then approve to add inventory.', ['count' => $summary['pending']]) }}
                <a href="{{ route('shipments.index', ['status' => 'pending']) }}" class="font-extrabold underline">{{ __('Review waiting chalans') }}</a>
            </x-alert>
        @endif

        <div class="stat-grid-4">
            <div class="stat-card stat-card-mint">
                <p>{{ __('Total') }}</p>
                <p>{{ number_format($summary['total']) }}</p>
            </div>
            <a href="{{ route('shipments.index', ['status' => 'pending']) }}" class="stat-card stat-card-lavender">
                <p>{{ __('Waiting for approval') }}</p>
                <p>{{ number_format($summary['pending']) }}</p>
                @if (($summary['rejected'] ?? 0) > 0)
                    <p class="mt-1 text-[11px] font-bold">{{ __('Sent back') }} · {{ number_format($summary['rejected']) }}</p>
                @endif
            </a>
            <div class="stat-card stat-card-lime">
                <p>{{ __('Received') }}</p>
                <p>{{ number_format($summary['received']) }}</p>
            </div>
            <div class="stat-card stat-card-coral">
                <p>{{ __('Partial') }}</p>
                <p>{{ number_format($summary['partial']) }}</p>
            </div>
        </div>

        <x-card>
            <form method="GET" action="{{ route('shipments.index') }}" class="filter-bar filter-bar-dense">
                <div class="relative">
                    <x-icon name="search" :size="14" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-ink-soft" />
                    <input
                        type="search"
                        name="search"
                        value="{{ $filters['search'] }}"
                        placeholder="{{ __('Search reference, driver, vehicle...') }}"
                        class="ui-input !min-h-8 pl-9"
                    >
                </div>
                <x-form.select name="status" class="!min-h-8">
                    <option value="">{{ __('All statuses') }}</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </x-form.select>
                <x-form.select name="location_id" class="!min-h-8">
                    <option value="">{{ __('All locations') }}</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected($filters['location_id'] == $location->id)>{{ $location->name }}</option>
                    @endforeach
                </x-form.select>
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="ui-input !min-h-8" title="{{ __('From date') }}">
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="ui-input !min-h-8" title="{{ __('To date') }}">
                <div class="filter-actions flex flex-wrap gap-2">
                    @if (collect($filters)->filter()->isNotEmpty())
                        <x-button href="{{ route('shipments.index') }}" variant="ghost" size="sm">{{ __('Clear') }}</x-button>
                    @endif
                </div>
            </form>
        </x-card>

        <x-card :padding="false">
            {{-- Mobile cards --}}
            <div class="divide-y divide-[#e4ebe6] lg:hidden">
                @forelse ($shipments as $shipment)
                    <article class="space-y-2 px-3 py-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <a href="{{ route('shipments.show', $shipment) }}" class="block truncate text-[13px] font-extrabold text-ink">
                                    {{ $shipment->reference_number }}
                                </a>
                                <p class="mt-0.5 truncate text-[11px] text-ink-muted">
                                    {{ $shipment->shipment_date?->translatedFormat('d M Y') }}
                                    <span class="px-1">·</span>
                                    {{ $shipment->arrival_time ? \Illuminate\Support\Str::of($shipment->arrival_time)->substr(0, 5) : '—' }}
                                </p>
                            </div>
                            <div class="flex shrink-0 flex-col items-end gap-1">
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $shipment->status->badgeClasses() }}">
                                    {{ $shipment->status->label() }}
                                </span>
                                @if (($shipment->photos_count ?? 0) > 0)
                                    <span class="shipment-photo-pill">{{ __('Photo') }} · {{ $shipment->photos_count }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-1.5">
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase text-ink-soft">{{ __('Location') }}</p>
                                <p class="mt-0.5 truncate text-[12px] font-bold text-ink">{{ $shipment->location?->name ?: '—' }}</p>
                            </div>
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase text-ink-soft">{{ __('Products') }}</p>
                                <p class="mt-0.5 text-[12px] font-extrabold text-ink">{{ $shipment->items_count }}</p>
                            </div>
                            <div class="col-span-2 rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase text-ink-soft">{{ __('Transport') }}</p>
                                <p class="mt-0.5 truncate text-[12px] font-bold text-ink">{{ $shipment->driver_name ?: $shipment->driver?->name ?: '—' }}</p>
                                <p class="truncate text-[11px] text-ink-muted">{{ $shipment->vehicle_registration ?: $shipment->vehicle?->plate_number ?: '—' }}</p>
                            </div>
                        </div>

                        @php
                            $canReview = auth()->user()?->canApproveChalan() && $shipment->awaitsApproval();
                            $actionCols = 2 + ($shipment->canBeCorrected() ? 1 : 0);
                        @endphp
                        @if ($canReview)
                            <a href="{{ route('shipments.confirm', $shipment) }}" class="chalan-review-cta">
                                <x-icon name="circle-check" :size="14" />
                                {{ __('Review') }}
                            </a>
                        @endif
                        <div class="card-row-actions" data-cols="{{ $actionCols }}">
                            <x-detail-preview-trigger
                                :url="route('shipments.show', [$shipment, 'modal' => 1])"
                                :title="$shipment->reference_number"
                                :subtitle="trim(($shipment->location?->name ?: '').' · '.($shipment->shipment_date?->translatedFormat('d M Y') ?: '').' · '.$shipment->status->label(), ' ·')"
                            />
                            @if ($shipment->canBeCorrected())
                                <a href="{{ route('shipments.edit', $shipment) }}" title="{{ __('Edit') }}">
                                    <x-icon name="pencil" :size="14" />
                                </a>
                            @endif
                            <a href="{{ route('shipments.print', $shipment) }}" target="_blank" title="{{ __('Print') }}">
                                <x-icon name="printer" :size="14" />
                            </a>
                        </div>
                    </article>
                @empty
                    <x-empty-state
                        icon="truck"
                        :title="__('No shipments yet')"
                        :copy="__('Create a chalan with photo. Admin approval adds stock to inventory.')"
                        :href="route('shipments.create')"
                        :action="__('New Shipment')"
                    />
                @endforelse
            </div>

            {{-- Desktop table --}}
            <div class="hidden overflow-x-auto lg:block">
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
                                    @if (($shipment->photos_count ?? 0) > 0)
                                        <span class="shipment-photo-pill">{{ __('Photo') }}</span>
                                    @endif
                                    @if ($shipment->responsible_person)
                                        <p>{{ $shipment->responsible_person }}</p>
                                    @endif
                                </x-table.td>
                                <x-table.td>
                                    <span class="font-bold">{{ $shipment->shipment_date?->translatedFormat('d M Y') }}</span>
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
                                    <div class="table-actions">
                                        <x-detail-preview-trigger
                                            :url="route('shipments.show', [$shipment, 'modal' => 1])"
                                            :title="$shipment->reference_number"
                                            :subtitle="trim(($shipment->location?->name ?: '').' · '.($shipment->shipment_date?->translatedFormat('d M Y') ?: '').' · '.$shipment->status->label(), ' ·')"
                                        />
                                        @if ($shipment->canBeCorrected())
                                            <a href="{{ route('shipments.edit', $shipment) }}" class="table-action" title="{{ __('Edit') }}"><x-icon name="pencil" :size="14" /></a>
                                        @endif
                                        @if (auth()->user()?->canApproveChalan() && $shipment->awaitsApproval())
                                            <a href="{{ route('shipments.confirm', $shipment) }}" class="chalan-review-cta is-compact">
                                                <x-icon name="circle-check" :size="14" />
                                                {{ __('Review') }}
                                            </a>
                                        @endif
                                        <a href="{{ route('shipments.print', $shipment) }}" class="table-action" target="_blank" title="{{ __('Print') }}"><x-icon name="printer" :size="14" /></a>
                                    </div>
                                </x-table.td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">
                                    <x-empty-state
                                        icon="truck"
                                        :title="__('No shipments yet')"
                                        :copy="__('Create a chalan with photo. Admin approval adds stock to inventory.')"
                                        :href="route('shipments.create')"
                                        :action="__('New Shipment')"
                                    />
                                </td>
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

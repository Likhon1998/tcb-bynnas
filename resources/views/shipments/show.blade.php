<x-layouts.app :title="$shipment->reference_number" :subtitle="__('Shipment details and receiving status')">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Shipment details') }}</p>
                <div class="mt-1 flex flex-wrap items-center gap-3">
                    <h1 class="text-lg font-bold tracking-tight text-ink sm:text-xl">{{ $shipment->reference_number }}</h1>
                    <span class="rounded-full px-2.5 py-1 text-xs font-bold uppercase {{ $shipment->status->badgeClasses() }}">
                        {{ $shipment->status->label() }}
                    </span>
                </div>
                <p class="mt-1 text-sm font-semibold text-ink-muted">
                    {{ $shipment->location?->name }} · {{ $shipment->shipment_date?->translatedFormat('d M Y') }}
                    @if ($shipment->arrival_time)
                        · {{ \Illuminate\Support\Str::of($shipment->arrival_time)->substr(0, 5) }}
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-button href="{{ route('shipments.index') }}" variant="secondary">{{ __('All shipments') }}</x-button>
                <x-button href="{{ route('shipments.print', $shipment) }}" variant="secondary" target="_blank">
                    <x-icon name="printer" :size="16" /> {{ __('Print') }}
                </x-button>
                @if ($shipment->canBeCorrected())
                    <x-button href="{{ route('shipments.edit', $shipment) }}" variant="secondary">
                        <x-icon name="pencil" :size="16" /> {{ __('Edit') }}
                    </x-button>
                    @if (auth()->user()?->canApproveChalan() && $shipment->awaitsApproval())
                        <x-button href="{{ route('shipments.confirm', $shipment) }}">
                            <x-icon name="circle-check" :size="16" /> {{ __('Review and approve') }}
                        </x-button>
                    @endif
                    <form method="POST" action="{{ route('shipments.cancel', $shipment) }}" onsubmit="return confirm('{{ __('Cancel this shipment? Stock will not be changed.') }}')">
                        @csrf
                        <x-button type="submit" variant="danger">{{ __('Cancel Shipment') }}</x-button>
                    </form>
                @endif
            </div>
        </div>

        @error('confirm')
            <x-alert type="danger">{{ $message }}</x-alert>
        @enderror
        @error('cancel')
            <x-alert type="danger">{{ $message }}</x-alert>
        @enderror
        @error('rejection_reason')
            <x-alert type="danger">{{ $message }}</x-alert>
        @enderror
        @error('chalan_photos')
            <x-alert type="danger">{{ $message }}</x-alert>
        @enderror

        @if ($shipment->awaitsApproval())
            <x-alert type="warning">
                @if (auth()->user()?->canApproveChalan())
                    {{ __('Check the chalan photo against the live product stock, then approve to add inventory.') }}
                @else
                    {{ __('This chalan is waiting for admin approval. Stock will be added after admin checks the chalan and live product.') }}
                @endif
            </x-alert>
        @elseif ($shipment->status === \App\Enums\ShipmentStatus::Rejected)
            <x-alert type="danger">
                {{ __('This chalan was sent back.') }}
                {{ $shipment->rejection_reason }}
                @if ($shipment->rejector)
                    · {{ $shipment->rejector->name }}
                    · {{ $shipment->rejected_at?->translatedFormat('d M Y H:i') }}
                @endif
            </x-alert>
        @endif

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="stat-card stat-card-mint">
                <p class="text-sm font-bold opacity-80">{{ __('Products') }}</p>
                <p class="mt-2 text-xl font-bold">{{ number_format($shipment->items->count()) }}</p>
            </div>
            <div class="stat-card stat-card-lime">
                <p class="text-sm font-bold opacity-80">{{ $shipment->inventoryHasBeenPosted() ? __('Received Qty') : __('Entered Qty') }}</p>
                <p class="mt-2 text-xl font-bold">{{ number_format((float) $shipment->total_quantity, 3) }}</p>
            </div>
            <div class="stat-card stat-card-lavender">
                <p class="text-sm font-bold opacity-80">{{ __('Delivery expenses') }}</p>
                <p class="mt-2 text-xl font-bold">{{ number_format((float) $shipment->expenses_total, 2) }}</p>
            </div>
            <div class="stat-card stat-card-coral">
                <p class="text-sm font-bold opacity-80">{{ __('Landed total') }}</p>
                <p class="mt-2 text-xl font-bold">{{ number_format((float) $shipment->landedTotal(), 2) }}</p>
            </div>
        </div>

        <x-card>
            <x-slot:header>
                <div>
                    <h2 class="text-base font-extrabold text-ink">{{ __('Chalan photo') }}</h2>
                    <p class="text-xs font-medium text-ink-muted">{{ __('Photo of the paper chalan kept with this record.') }}</p>
                </div>
            </x-slot:header>

            @include('shipments._photo-gallery')

            <form method="POST" action="{{ route('shipments.photos.store', $shipment) }}" enctype="multipart/form-data" class="shipment-photo-add">
                @csrf
                @include('shipments._photo-fields', [
                    'photoInputId' => 'chalan_photos_later',
                    'existingPhotos' => collect(),
                ])
                <div class="flex justify-end">
                    <x-button type="submit" size="sm">{{ __('Save chalan photo') }}</x-button>
                </div>
            </form>
        </x-card>

        <div class="grid gap-4 lg:grid-cols-3">
            <x-card class="lg:col-span-1">
                <x-slot:header>
                    <div>
                        <h2 class="text-base font-extrabold text-ink">{{ __('Transport details') }}</h2>
                        <p class="text-xs font-medium text-ink-muted">{{ __('Transport and responsibility') }}</p>
                    </div>
                </x-slot:header>
                <dl class="space-y-4 text-sm">
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wide text-ink-soft">{{ __('Responsible persons') }}</dt>
                        <dd class="mt-1 font-semibold text-ink">{{ $shipment->responsible_person ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wide text-ink-soft">{{ __('Driver') }}</dt>
                        <dd class="mt-1 font-semibold text-ink">{{ $shipment->driver_name ?: $shipment->driver?->name ?: '—' }}</dd>
                        <dd class="text-xs text-ink-muted">{{ $shipment->driver_phone ?: $shipment->driver?->phone ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wide text-ink-soft">{{ __('Vehicle') }}</dt>
                        <dd class="mt-1 font-semibold text-ink">{{ $shipment->vehicle_registration ?: $shipment->vehicle?->plate_number ?: '—' }}</dd>
                        <dd class="text-xs text-ink-muted">{{ $shipment->vehicle_type ?: $shipment->vehicle?->type ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wide text-ink-soft">{{ __('Supplier') }}</dt>
                        <dd class="mt-1 font-medium text-ink-muted">{{ $shipment->supplier_name ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wide text-ink-soft">{{ __('Notes') }}</dt>
                        <dd class="mt-1 font-medium text-ink-muted">{{ $shipment->notes ?: '—' }}</dd>
                    </div>
                </dl>
            </x-card>

            <x-card class="lg:col-span-2" :padding="false">
                <x-slot:header>
                    <div class="px-5 pt-1">
                        <h2 class="text-base font-extrabold text-ink">{{ __('Products') }}</h2>
                        <p class="text-xs font-medium text-ink-muted">{{ $shipment->inventoryHasBeenPosted() ? __('Expected vs received with shortage calculation') : __('Expected quantity, entered quantity, and live stock before approval') }}</p>
                    </div>
                </x-slot:header>
                <div class="overflow-x-auto table-stack">
                    <table class="ui-table">
                        <thead>
                            <tr>
                                <x-table.th>{{ __('Product') }}</x-table.th>
                                <x-table.th>{{ __('Expected') }}</x-table.th>
                                <x-table.th>{{ $shipment->inventoryHasBeenPosted() ? __('Received') : __('Entered Qty') }}</x-table.th>
                                @if (! $shipment->inventoryHasBeenPosted())
                                    <x-table.th>{{ __('Live stock') }}</x-table.th>
                                @endif
                                <x-table.th>{{ __('Unit') }}</x-table.th>
                                <x-table.th>{{ __('Shortage') }}</x-table.th>
                                <x-table.th>{{ __('Notes') }}</x-table.th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($shipment->items as $item)
                                @php $shortage = $item->shortage(); @endphp
                                <tr>
                                    <x-table.td>
                                        <p class="font-bold text-ink">{{ $item->product?->name }}</p>
                                        <p class="text-xs text-ink-muted">{{ $item->product?->sku }}</p>
                                    </x-table.td>
                                    <x-table.td>{{ $item->expected_quantity !== null ? number_format((float) $item->expected_quantity, 3) : '—' }}</x-table.td>
                                    <x-table.td class="font-bold">{{ number_format((float) $item->received_quantity, 3) }}</x-table.td>
                                    @if (! $shipment->inventoryHasBeenPosted())
                                        <x-table.td>
                                            <x-stock-qty :product="$item->product" :quantity="$liveStock[$item->product_id] ?? 0" />
                                        </x-table.td>
                                    @endif
                                    <x-table.td>{{ $item->unit_name ?: $item->product?->unit?->abbreviation ?: '—' }}</x-table.td>
                                    <x-table.td>
                                        @if ($shortage === null)
                                            —
                                        @elseif (bccomp($shortage, '0', 3) > 0)
                                            <span class="font-bold text-accent-coral-ink">{{ number_format((float) $shortage, 3) }}</span>
                                        @else
                                            <span class="font-semibold text-ink-muted">0.000</span>
                                        @endif
                                    </x-table.td>
                                    <x-table.td class="text-xs text-ink-muted">{{ $item->notes ?: '—' }}</x-table.td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>
        </div>

        <x-card :padding="false">
            <x-slot:header>
                <div class="px-5 pt-1">
                    <h2 class="text-base font-extrabold text-ink">{{ __('Delivery expenses') }}</h2>
                    <p class="text-xs font-medium text-ink-muted">{{ __('Delivery charge, labour and other costs for this chalan') }}</p>
                </div>
            </x-slot:header>
            <div class="overflow-x-auto table-stack">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <x-table.th>{{ __('Expense name') }}</x-table.th>
                            <x-table.th>{{ __('Notes') }}</x-table.th>
                            <x-table.th class="text-right">{{ __('Amount') }}</x-table.th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($shipment->expenses as $expense)
                            <tr>
                                <x-table.td class="font-semibold">{{ $expense->title }}</x-table.td>
                                <x-table.td class="text-ink-muted">{{ $expense->notes ?: '—' }}</x-table.td>
                                <x-table.td class="text-right font-bold">{{ number_format((float) $expense->amount, 2) }}</x-table.td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-4 py-8 text-center text-sm text-ink-muted">{{ __('No delivery expenses recorded.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($shipment->expenses->isNotEmpty())
                        <tfoot>
                            <tr>
                                <td colspan="2" class="px-4 py-3 text-right text-sm font-bold text-ink">{{ __('Expenses total') }}</td>
                                <td class="px-4 py-3 text-right text-sm font-extrabold text-ink">{{ number_format((float) $shipment->expenses_total, 2) }}</td>
                            </tr>
                            <tr>
                                <td colspan="2" class="px-4 py-3 text-right text-sm font-bold text-ink">{{ __('Product cost') }}</td>
                                <td class="px-4 py-3 text-right text-sm font-bold text-ink">{{ number_format((float) $shipment->total_cost, 2) }}</td>
                            </tr>
                            <tr>
                                <td colspan="2" class="px-4 py-3 text-right text-sm font-extrabold text-ink">{{ __('Landed total') }}</td>
                                <td class="px-4 py-3 text-right text-base font-extrabold text-ink">{{ number_format((float) $shipment->landedTotal(), 2) }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </x-card>

        <div class="grid gap-4 lg:grid-cols-2">
            <x-card :padding="false">
                <x-slot:header>
                    <div class="px-5 pt-1">
                        <h2 class="text-base font-extrabold text-ink">{{ __('Unloaders') }}</h2>
                        <p class="text-xs font-medium text-ink-muted">{{ __('Workforce present for this arrival') }}</p>
                    </div>
                </x-slot:header>
                <div class="overflow-x-auto table-stack">
                    <table class="ui-table">
                        <thead>
                            <tr>
                                <x-table.th>{{ __('Worker') }}</x-table.th>
                                <x-table.th>{{ __('Responsibility') }}</x-table.th>
                                <x-table.th>{{ __('Location') }}</x-table.th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($shipment->shipmentWorkers as $worker)
                                <tr>
                                    <x-table.td class="font-semibold">{{ $worker->worker_name ?: $worker->worker?->name }}</x-table.td>
                                    <x-table.td>{{ $worker->role ?: '—' }}</x-table.td>
                                    <x-table.td>{{ $worker->location_name ?: '—' }}</x-table.td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="px-4 py-8 text-center text-sm text-ink-muted">{{ __('No workers recorded.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>

            <x-card>
                <x-slot:header>
                    <div>
                        <h2 class="text-base font-extrabold text-ink">{{ __('Audit') }}</h2>
                        <p class="text-xs font-medium text-ink-muted">{{ __('History and inventory posting guard') }}</p>
                    </div>
                </x-slot:header>
                <dl class="space-y-4 text-sm">
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wide text-ink-soft">{{ __('Created by') }}</dt>
                        <dd class="mt-1 font-semibold text-ink">{{ $shipment->creator?->name ?: '—' }}</dd>
                        <dd class="text-xs text-ink-muted">{{ $shipment->created_at?->translatedFormat('d M Y H:i') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wide text-ink-soft">{{ __('Approved by') }}</dt>
                        <dd class="mt-1 font-semibold text-ink">{{ $shipment->confirmer?->name ?: '—' }}</dd>
                        <dd class="text-xs text-ink-muted">{{ $shipment->received_at?->translatedFormat('d M Y H:i') ?: __('Not approved yet') }}</dd>
                    </div>
                    @if ($shipment->rejection_reason || $shipment->status === \App\Enums\ShipmentStatus::Rejected)
                        <div>
                            <dt class="text-xs font-bold uppercase tracking-wide text-ink-soft">{{ __('Sent back by') }}</dt>
                            <dd class="mt-1 font-semibold text-ink">{{ $shipment->rejector?->name ?: '—' }}</dd>
                            <dd class="text-xs text-ink-muted">{{ $shipment->rejection_reason ?: '—' }}</dd>
                        </div>
                    @endif
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wide text-ink-soft">{{ __('Inventory posted at') }}</dt>
                        <dd class="mt-1 font-semibold text-ink">{{ $shipment->inventory_posted_at?->translatedFormat('d M Y H:i') ?: __('Not posted') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wide text-ink-soft">{{ __('Inventory transactions') }}</dt>
                        <dd class="mt-1 font-semibold text-ink">{{ $shipment->inventoryTransactions->count() }}</dd>
                    </div>
                </dl>
            </x-card>
        </div>
    </div>
</x-layouts.app>
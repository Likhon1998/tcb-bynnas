<x-layouts.app :title="__('Wastage')" :subtitle="__('Record waste and deduct stock from inventory')">
    <div class="page-stack wastage-page">
        <div class="page-toolbar">
            <div class="page-toolbar-copy min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-ink-soft">{{ __('Stock & Logistics') }}</p>
                <h1>{{ __('Wastage') }}</h1>
                <p class="wastage-toolbar-sub">{{ __('Deduct wasted stock from a location.') }}</p>
            </div>
            <div class="page-toolbar-actions wastage-toolbar-actions">
                <x-button href="{{ route('wastages.create') }}" size="sm" class="wastage-primary-cta">
                    <x-icon name="plus" :size="14" /> {{ __('Record wastage') }}
                </x-button>
            </div>
        </div>

        @if ($wastages->total() > 0 || request()->hasAny(['search', 'location_id', 'reason', 'date_from', 'date_to']))
            <x-card>
                <form method="GET" action="{{ route('wastages.index') }}" class="filter-bar filter-bar-wastage" data-live-filter>
                    <x-form.input name="search" :label="__('Search')" :value="$filters['search']" :placeholder="__('Reference or notes')" />
                    <x-form.select name="location_id" :label="__('Location')">
                        <option value="">{{ __('All locations') }}</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}" @selected((string) $filters['location_id'] === (string) $location->id)>{{ $location->name }}</option>
                        @endforeach
                    </x-form.select>
                    <x-form.select name="reason" :label="__('Reason')">
                        <option value="">{{ __('All reasons') }}</option>
                        @foreach ($reasons as $reason)
                            <option value="{{ $reason->value }}" @selected($filters['reason'] === $reason->value)>{{ $reason->label() }}</option>
                        @endforeach
                    </x-form.select>
                    <x-form.input name="date_from" :label="__('From')" type="date" :value="$filters['date_from']" />
                    <x-form.input name="date_to" :label="__('To')" type="date" :value="$filters['date_to']" />
                </form>
            </x-card>
        @endif

        <x-card :padding="false">
            <div class="divide-y divide-[#e4ebe6] xl:hidden">
                @forelse ($wastages as $wastage)
                    <article class="space-y-2 px-3 py-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="break-all text-[13px] font-extrabold text-ink">{{ $wastage->reference_number }}</p>
                                <p class="mt-0.5 text-[11px] text-ink-muted">{{ $wastage->wastage_date?->translatedFormat('d M Y') }} · {{ $wastage->location?->name }}</p>
                            </div>
                            <div class="flex shrink-0 flex-col items-end gap-1">
                                <span class="status-pill">{{ $wastage->reason->label() }}</span>
                                @if (filled($wastage->evidence_note) || $wastage->evidences->isNotEmpty())
                                    <span class="wastage-evidence-pill">{{ __('Evidence') }}{{ $wastage->evidences->isNotEmpty() ? ' · '.$wastage->evidences->count() : '' }}</span>
                                @endif
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-1.5">
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase text-ink-soft">{{ __('Lines') }}</p>
                                <p class="mt-0.5 text-[12px] font-bold text-ink">{{ $wastage->items->count() }}</p>
                            </div>
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase text-ink-soft">{{ __('Qty wasted') }}</p>
                                <p class="mt-0.5 text-[12px] font-bold text-ink">{{ number_format((float) $wastage->items->sum('quantity'), 3) }}</p>
                            </div>
                        </div>
                        <div class="card-row-actions" data-cols="1">
                            <x-detail-preview-trigger
                                :url="route('wastages.show', [$wastage, 'modal' => 1])"
                                :title="$wastage->reference_number"
                                :subtitle="($wastage->location?->name ?: '').' · '.$wastage->reason->label()"
                            />
                        </div>
                    </article>
                @empty
                    <div class="wastage-empty">
                        <div class="wastage-empty-icon" aria-hidden="true">
                            <x-icon name="trash-2" :size="28" />
                        </div>
                        <p class="wastage-empty-title">{{ __('No wastage records yet.') }}</p>
                        <p class="wastage-empty-copy">{{ __('Record spoilage, expiry, or process loss and stock will be deducted automatically.') }}</p>
                        <x-button href="{{ route('wastages.create') }}" class="wastage-empty-cta">
                            <x-icon name="plus" :size="14" /> {{ __('Record wastage') }}
                        </x-button>
                    </div>
                @endforelse
            </div>

            <div class="hidden xl:block">
                <x-table.index class="rounded-none border-0 shadow-none">
                    <x-slot:head>
                        <x-table.th>{{ __('Reference') }}</x-table.th>
                        <x-table.th>{{ __('Date') }}</x-table.th>
                        <x-table.th>{{ __('Location') }}</x-table.th>
                        <x-table.th>{{ __('Reason') }}</x-table.th>
                        <x-table.th>{{ __('Lines') }}</x-table.th>
                        <x-table.th>{{ __('Qty wasted') }}</x-table.th>
                        <x-table.th></x-table.th>
                    </x-slot:head>
                    @forelse ($wastages as $wastage)
                        <tr>
                            <x-table.td class="font-bold">
                                <button
                                    type="button"
                                    class="hover:text-brand-700 font-bold"
                                    data-detail-preview
                                    data-url="{{ route('wastages.show', [$wastage, 'modal' => 1]) }}"
                                    data-title="{{ $wastage->reference_number }}"
                                    data-subtitle="{{ $wastage->location?->name }} · {{ $wastage->reason->label() }}"
                                    data-loading="{{ __('Loading…') }}"
                                >{{ $wastage->reference_number }}</button>
                            </x-table.td>
                            <x-table.td>{{ $wastage->wastage_date?->translatedFormat('d M Y') }}</x-table.td>
                            <x-table.td>{{ $wastage->location?->name }}</x-table.td>
                            <x-table.td>
                                <span>{{ $wastage->reason->label() }}</span>
                                @if (filled($wastage->evidence_note) || $wastage->evidences->isNotEmpty())
                                    <span class="wastage-evidence-pill">{{ __('Evidence') }}</span>
                                @endif
                            </x-table.td>
                            <x-table.td>{{ $wastage->items->count() }}</x-table.td>
                            <x-table.td>{{ number_format((float) $wastage->items->sum('quantity'), 3) }}</x-table.td>
                            <x-table.td class="text-right">
                                <div class="table-actions">
                                    <x-detail-preview-trigger
                                        :url="route('wastages.show', [$wastage, 'modal' => 1])"
                                        :title="$wastage->reference_number"
                                        :subtitle="($wastage->location?->name ?: '').' · '.$wastage->reason->label()"
                                    />
                                    <x-button href="{{ route('wastages.show', $wastage) }}" variant="ghost" size="sm">{{ __('Open') }}</x-button>
                                </div>
                            </x-table.td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10">
                                <div class="wastage-empty">
                                    <p class="wastage-empty-title">{{ __('No wastage records yet.') }}</p>
                                    <p class="wastage-empty-copy">{{ __('Record spoilage, expiry, or process loss and stock will be deducted automatically.') }}</p>
                                    <x-button href="{{ route('wastages.create') }}" class="wastage-empty-cta">
                                        <x-icon name="plus" :size="14" /> {{ __('Record wastage') }}
                                    </x-button>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </x-table.index>
            </div>

            @if ($wastages->hasPages())
                <div class="border-t border-[#e4ebe6] px-3 py-3">{{ $wastages->links() }}</div>
            @endif
        </x-card>
    </div>
</x-layouts.app>

<x-layouts.app :title="__('Wastage detail')" :subtitle="$wastage->reference_number">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ $wastage->reason->label() }}</p>
                <h1 class="mt-1 text-lg font-bold text-ink">{{ $wastage->reference_number }}</h1>
                <p class="mt-1 text-sm text-ink-muted">
                    {{ $wastage->location?->name }} · {{ $wastage->wastage_date?->translatedFormat('d M Y') }}
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-button href="{{ route('wastages.index') }}" variant="secondary">{{ __('All wastage') }}</x-button>
                <x-button href="{{ route('inventory.ledger', ['location_id' => $wastage->location_id, 'type' => 'wastage_out']) }}" variant="ghost">{{ __('Ledger') }}</x-button>
            </div>
        </div>

        <x-card>
            <dl class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 text-sm">
                <div class="rounded-2xl bg-surface p-3">
                    <dt class="text-xs font-bold uppercase text-ink-soft">{{ __('Location') }}</dt>
                    <dd class="mt-1 font-semibold text-ink">{{ $wastage->location?->name }}</dd>
                </div>
                <div class="rounded-2xl bg-surface p-3">
                    <dt class="text-xs font-bold uppercase text-ink-soft">{{ __('Reason') }}</dt>
                    <dd class="mt-1 font-semibold text-ink">{{ $wastage->reason->label() }}</dd>
                </div>
                <div class="rounded-2xl bg-surface p-3">
                    <dt class="text-xs font-bold uppercase text-ink-soft">{{ __('Created by') }}</dt>
                    <dd class="mt-1 font-semibold text-ink">{{ $wastage->creator?->name }}</dd>
                </div>
                <div class="rounded-2xl bg-surface p-3">
                    <dt class="text-xs font-bold uppercase text-ink-soft">{{ __('Notes') }}</dt>
                    <dd class="mt-1 font-semibold text-ink">{{ $wastage->notes ?: '—' }}</dd>
                </div>
            </dl>
        </x-card>

        <x-card :padding="false">
            <x-table.index class="rounded-none border-0 shadow-none">
                <x-slot:head>
                    <x-table.th>{{ __('Product') }}</x-table.th>
                    <x-table.th>{{ __('Before') }}</x-table.th>
                    <x-table.th>{{ __('Wasted') }}</x-table.th>
                    <x-table.th>{{ __('After') }}</x-table.th>
                    <x-table.th>{{ __('Notes') }}</x-table.th>
                </x-slot:head>
                @foreach ($wastage->items as $item)
                    <tr>
                        <x-table.td class="font-semibold">{{ $item->product?->name }}</x-table.td>
                        <x-table.td><x-stock-qty :product="$item->product" :quantity="$item->quantity_before" /></x-table.td>
                        <x-table.td class="font-bold text-accent-coral-ink"><x-stock-qty :product="$item->product" :quantity="$item->quantity" /></x-table.td>
                        <x-table.td><x-stock-qty :product="$item->product" :quantity="$item->quantity_after" /></x-table.td>
                        <x-table.td>{{ $item->notes ?: '—' }}</x-table.td>
                    </tr>
                @endforeach
            </x-table.index>
        </x-card>

        <x-card>
            <div class="wastage-evidence-head">
                <span class="form-section-icon"><x-icon name="camera" :size="13" /></span>
                <div>
                    <h2 class="form-section-title">{{ __('Wastage evidence') }}</h2>
                    <p class="wastage-evidence-hint">{{ __('Photos and notes kept as proof of this wastage.') }}</p>
                </div>
            </div>

            @include('wastages._evidence-gallery')

            <form method="POST" action="{{ route('wastages.evidence.store', $wastage) }}" enctype="multipart/form-data" class="wastage-evidence-add">
                @csrf
                @include('wastages._evidence-fields', [
                    'photoInputId' => 'evidence_photos_later',
                    'noteValue' => old('evidence_note'),
                    'evidenceTitle' => __('Add evidence'),
                    'evidenceHint' => __('Add more photos, or write another evidence note.'),
                ])
                <div class="flex justify-end">
                    <x-button type="submit" size="sm">{{ __('Save evidence') }}</x-button>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.app>

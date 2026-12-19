<x-layouts.app :title="__('Daily expenses')" :subtitle="__('Daily costs deducted from today’s sales')">
    <div class="page-stack">
        <div class="page-toolbar">
            <div class="page-toolbar-copy min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-ink-soft">{{ __('Sales') }}</p>
                <h1>{{ __('Daily expenses') }}</h1>
                <p>{{ __('Record labour, tea, transport and other daily costs. Net sales = sales − expenses.') }}</p>
            </div>
            <div class="page-toolbar-actions">
                <x-button href="{{ route('expenses.create', ['date' => $filters['date']]) }}" size="sm">
                    <x-icon name="plus" :size="14" /> {{ __('Add expense') }}
                </x-button>
            </div>
        </div>

        <div class="stat-grid-4">
            <div class="stat-card stat-card-coral">
                <p>{{ __('Expenses total') }}</p>
                <p>৳ {{ number_format((float) $total, 2) }}</p>
            </div>
        </div>

        <x-card>
            <form method="GET" action="{{ route('expenses.index') }}" class="filter-bar filter-bar-dense">
                <input type="date" name="date" value="{{ $filters['date'] }}" class="ui-input !min-h-8" title="{{ __('Date') }}">
                <x-form.select name="location_id" class="!min-h-8">
                    <option value="">{{ __('All locations') }}</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected($filters['location_id'] == $location->id)>{{ $location->name }}</option>
                    @endforeach
                </x-form.select>
            </form>
        </x-card>

        <x-card :padding="false">
            <div class="divide-y divide-[#e4ebe6] lg:hidden">
                @forelse ($expenses as $expense)
                    <article class="space-y-2 px-3 py-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="truncate text-[13px] font-extrabold text-ink">{{ $expense->title }}</p>
                                <p class="mt-0.5 truncate text-[11px] text-ink-muted">
                                    {{ $expense->location?->name }} · {{ $expense->expense_date?->translatedFormat('d M Y') }}
                                </p>
                            </div>
                            <p class="shrink-0 text-[14px] font-extrabold text-accent-coral-ink">৳ {{ number_format((float) $expense->amount, 2) }}</p>
                        </div>
                        @if ($expense->notes)
                            <p class="text-[12px] text-ink-muted">{{ $expense->notes }}</p>
                        @endif
                        <form method="POST" action="{{ route('expenses.destroy', $expense) }}" onsubmit="return confirm(@js(__('Delete this expense?')))">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-[12px] font-bold text-rose-600">{{ __('Delete') }}</button>
                        </form>
                    </article>
                @empty
                    <div class="px-4 py-10 text-center text-sm text-ink-muted">{{ __('No expenses for this day.') }}</div>
                @endforelse
            </div>

            <div class="hidden overflow-x-auto lg:block">
                <x-table.index class="rounded-none border-0 shadow-none">
                    <x-slot:head>
                        <x-table.th>{{ __('Date') }}</x-table.th>
                        <x-table.th>{{ __('Location') }}</x-table.th>
                        <x-table.th>{{ __('Title') }}</x-table.th>
                        <x-table.th>{{ __('Amount') }}</x-table.th>
                        <x-table.th>{{ __('Notes') }}</x-table.th>
                        <x-table.th></x-table.th>
                    </x-slot:head>
                    @forelse ($expenses as $expense)
                        <tr>
                            <x-table.td>{{ $expense->expense_date?->translatedFormat('d M Y') }}</x-table.td>
                            <x-table.td>{{ $expense->location?->name }}</x-table.td>
                            <x-table.td class="font-bold">{{ $expense->title }}</x-table.td>
                            <x-table.td class="font-extrabold text-accent-coral-ink">৳ {{ number_format((float) $expense->amount, 2) }}</x-table.td>
                            <x-table.td class="text-ink-muted">{{ $expense->notes ?: '—' }}</x-table.td>
                            <x-table.td>
                                <form method="POST" action="{{ route('expenses.destroy', $expense) }}" onsubmit="return confirm(@js(__('Delete this expense?')))">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-bold text-rose-600">{{ __('Delete') }}</button>
                                </form>
                            </x-table.td>
                        </tr>
                    @empty
                        <tr>
                            <x-table.td colspan="6" class="text-ink-muted">{{ __('No expenses for this day.') }}</x-table.td>
                        </tr>
                    @endforelse
                </x-table.index>
            </div>

            @if ($expenses->hasPages())
                <div class="border-t border-[#e4ebe6] px-4 py-3">{{ $expenses->links() }}</div>
            @endif
        </x-card>
    </div>
</x-layouts.app>

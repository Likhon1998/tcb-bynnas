<?php

namespace App\Http\Requests\Sale;

use App\Enums\SaleTransactionType;
use App\Models\Product;
use App\Support\LocationAccess;
use App\Support\MobileNumber;
use App\Support\QuantityMeasure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPermission('sales.manage');
    }

    protected function prepareForValidation(): void
    {
        $items = collect($this->input('items', []))->map(function ($item) {
            $productId = (int) ($item['product_id'] ?? 0);
            $entryQty = $item['entry_qty'] ?? null;
            $entryUnit = $item['entry_unit'] ?? null;
            $portionQty = $item['entry_portion_qty'] ?? null;
            $product = $productId
                ? Product::query()->with('unit')->find($productId)
                : null;

            if ($product && filled($entryUnit) && (filled($entryQty) || filled($portionQty))) {
                $measure = (string) $entryUnit;

                if (QuantityMeasure::isWholeCountMeasure($measure) && filled($entryQty)) {
                    $entryQty = (int) round((float) $entryQty);
                    $item['entry_qty'] = $entryQty;
                }

                $item['quantity'] = QuantityMeasure::toBaseQuantityWithPortion(
                    $entryQty ?? 0,
                    $measure,
                    $portionQty,
                    $product,
                );

                // Form unit_price is for the selected sell unit (kg / bottle / bosta).
                // Portion (loose kg/L) is billed at the same rate per base unit.
                // Store sale lines as price per base stock unit.
                if (array_key_exists('unit_price', $item) && filled($item['unit_price'])) {
                    $factor = QuantityMeasure::factor(
                        $measure,
                        $product->unit?->abbreviation,
                        (float) $product->pieces_per_carton,
                        (float) $product->base_qty_per_piece,
                    );
                    $formPrice = number_format((float) $item['unit_price'], 4, '.', '');
                    $portion = number_format(max(0, (float) ($portionQty ?? 0)), 3, '.', '');
                    $hasPortion = QuantityMeasure::isWholeCountMeasure($measure)
                        && bccomp($portion, '0', 3) > 0;

                    if ($hasPortion && $factor > 0) {
                        $packQty = (string) max(0, (int) round((float) ($entryQty ?? 0)));
                        $packTotal = bcmul($packQty, $formPrice, 4);
                        $perBase = bcdiv($formPrice, number_format($factor, 6, '.', ''), 6);
                        $portionTotal = bcmul($portion, $perBase, 4);
                        $lineTotal = bcadd($packTotal, $portionTotal, 4);
                        $qty = $item['quantity'];

                        $item['unit_price'] = bccomp($qty, '0', 3) > 0
                            ? bcdiv($lineTotal, $qty, 4)
                            : $perBase;
                    } elseif ($factor > 0 && abs($factor - 1.0) > 0.0000001) {
                        $item['unit_price'] = bcdiv(
                            $formPrice,
                            number_format($factor, 6, '.', ''),
                            4,
                        );
                    }
                }
            }

            return $item;
        })->all();

        $this->merge(['items' => $items]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'location_id' => ['required', 'exists:locations,id'],
            'sale_date' => ['required', 'date'],
            'transaction_type' => ['required', Rule::enum(SaleTransactionType::class)],
            'responsible_employee' => ['nullable', 'string', 'max:255'],
            'worker_ids' => ['nullable', 'array'],
            'worker_ids.*' => ['integer', 'exists:workers,id'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:50'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'confirm' => ['sometimes', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'distinct', 'exists:products,id'],
            'items.*.entry_unit' => ['nullable', 'string', 'max:30'],
            'items.*.entry_qty' => ['nullable', 'numeric', 'min:0'],
            'items.*.entry_portion_qty' => ['nullable', 'numeric', 'min:0'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->filled('location_id') && ! LocationAccess::canAccess($this->user(), (int) $this->input('location_id'))) {
                $validator->errors()->add('location_id', 'You cannot use a location you are not assigned to.');
            }

            $locationId = (int) $this->input('location_id');
            $workerIds = collect($this->input('worker_ids', []))->filter()->map(fn ($id) => (int) $id)->unique();

            if ($locationId && $workerIds->isNotEmpty()) {
                $validCount = \App\Models\Worker::query()
                    ->where('location_id', $locationId)
                    ->where('is_active', true)
                    ->whereIn('id', $workerIds)
                    ->count();

                if ($validCount !== $workerIds->count()) {
                    $validator->errors()->add('worker_ids', 'Select workers from the chosen location only.');
                }
            }

            foreach ($this->input('items', []) as $index => $item) {
                $entryQty = (float) ($item['entry_qty'] ?? 0);
                $portionQty = (float) ($item['entry_portion_qty'] ?? 0);
                $measure = (string) ($item['entry_unit'] ?? '');

                if (QuantityMeasure::isWholeCountMeasure($measure)) {
                    if ($entryQty <= 0 && $portionQty <= 0) {
                        $validator->errors()->add("items.$index.entry_qty", __('Enter pack quantity and/or portion.'));
                    }
                } elseif ($entryQty <= 0) {
                    $validator->errors()->add("items.$index.entry_qty", __('Enter a quantity greater than 0.'));
                }
            }
        });
    }

    /**
     * @return array{header: array<string, mixed>, items: array<int, array<string, mixed>>, confirm: bool}
     */
    public function payload(): array
    {
        $data = $this->validated();

        return [
            'header' => collect($data)->except(['items', 'confirm'])->all(),
            'items' => array_values($data['items']),
            'confirm' => $this->boolean('confirm'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'customer_phone.regex' => MobileNumber::message(),
        ];
    }
}

<?php

namespace App\Http\Requests\Shipment;

use App\Models\Product;
use App\Support\LocationAccess;
use App\Support\QuantityMeasure;
use Illuminate\Foundation\Http\FormRequest;

class StoreShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPermission('shipments.manage');
    }

    protected function prepareForValidation(): void
    {
        if ($this->exists('driver_phone')) {
            $phone = trim((string) $this->input('driver_phone', ''));
            $this->merge([
                'driver_phone' => $phone === '' ? null : $phone,
            ]);
        }

        $items = collect($this->input('items', []))->map(function ($item) {
            $productId = (int) ($item['product_id'] ?? 0);
            $entryQty = $item['entry_qty'] ?? null;
            $portionQty = $item['entry_portion_qty'] ?? null;
            $hasPackEntry = filled($entryQty) || filled($portionQty);

            if ($productId && $hasPackEntry) {
                $product = Product::query()->with('unit')->find($productId);
                $measure = (string) ($item['entry_unit'] ?? QuantityMeasure::receiveMeasureKey());

                if (QuantityMeasure::isWholeCountMeasure($measure) && filled($entryQty)) {
                    $entryQty = (int) round((float) $entryQty);
                    $item['entry_qty'] = $entryQty;
                }

                $item['received_quantity'] = QuantityMeasure::toBaseQuantityWithPortion(
                    $entryQty ?? 0,
                    $measure,
                    $portionQty,
                    $product,
                );

                if (! filled($item['expected_quantity'] ?? null)) {
                    $item['expected_quantity'] = $item['received_quantity'];
                }
            }

            return $item;
        })->all();

        if ($items !== []) {
            $this->merge(['items' => $items]);
        }

        $files = $this->file('chalan_photos');

        if ($files !== null) {
            if (! is_array($files)) {
                $files = [$files];
            }

            $this->files->set('chalan_photos', array_values(array_filter(
                $files,
                fn ($file) => $file instanceof \Illuminate\Http\UploadedFile && $file->getError() !== UPLOAD_ERR_NO_FILE
            )));
        }
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->filled('location_id') && ! LocationAccess::canAccess($this->user(), (int) $this->input('location_id'))) {
                $validator->errors()->add('location_id', 'You cannot use a location you are not assigned to.');
            }

            $items = collect($this->input('items', []));
            $productIds = $items->pluck('product_id')->filter()->map(fn ($id) => (int) $id)->unique()->values();
            $tracking = Product::query()
                ->whereIn('id', $productIds)
                ->pluck('tracks_expiry', 'id');

            foreach ($items as $index => $item) {
                $productId = (int) ($item['product_id'] ?? 0);
                if (! $productId || ! ($tracking[$productId] ?? false)) {
                    continue;
                }

                if (! filled($item['expires_on'] ?? null)) {
                    $validator->errors()->add(
                        "items.$index.expires_on",
                        __('Expiry date is required for products that track expiry.')
                    );
                }
            }

            $incomingPhotos = collect($this->file('chalan_photos', []))->filter()->count();
            $existingPhotos = 0;
            $shipment = $this->route('shipment');

            if ($shipment instanceof \App\Models\Shipment) {
                $existingPhotos = $shipment->photos()->count();
            }

            if ($existingPhotos + $incomingPhotos > 6) {
                $validator->errors()->add('chalan_photos', __('A chalan can keep up to 6 photos.'));
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'location_id' => ['required', 'exists:locations,id'],
            'shipment_date' => ['required', 'date'],
            'arrival_time' => ['nullable', 'date_format:H:i'],
            'driver_name' => ['nullable', 'string', 'max:255'],
            'driver_phone' => ['nullable', 'string', 'max:50'],
            'vehicle_registration' => ['nullable', 'string', 'max:64'],
            'vehicle_type' => ['nullable', 'string', 'max:64'],
            'responsible_person' => ['nullable', 'string', 'max:1000'],
            'supplier_name' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'chalan_photos' => ['nullable', 'array', 'max:6'],
            'chalan_photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'distinct', 'exists:products,id'],
            'items.*.expected_quantity' => ['nullable', 'numeric', 'min:0'],
            'items.*.entry_qty' => ['nullable', 'numeric', 'min:0'],
            'items.*.entry_portion_qty' => ['nullable', 'numeric', 'min:0'],
            'items.*.entry_unit' => ['nullable', 'string', 'max:30'],
            'items.*.received_quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_cost' => ['nullable', 'numeric', 'min:0'],
            'items.*.notes' => ['nullable', 'string', 'max:1000'],
            'items.*.expires_on' => ['nullable', 'date'],

            'workers' => ['nullable', 'array'],
            'workers.*.worker_name' => ['nullable', 'string', 'max:255'],
            'workers.*.role' => ['nullable', 'string', 'max:100'],

            'expenses' => ['nullable', 'array'],
            'expenses.*.title' => ['nullable', 'string', 'max:255'],
            'expenses.*.amount' => ['nullable', 'numeric', 'min:0'],
            'expenses.*.notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => 'Add at least one product to the shipment.',
            'items.*.product_id.distinct' => 'Each product may only appear once on a shipment.',
        ];
    }

    /**
     * @return array{header: array<string, mixed>, items: array<int, array<string, mixed>>, workers: array<int, array<string, mixed>>, expenses: array<int, array<string, mixed>>}
     */
    public function payload(): array
    {
        $validated = $this->validated();

        return [
            'header' => collect($validated)->except(['items', 'workers', 'expenses', 'chalan_photos'])->all(),
            'items' => array_values($validated['items'] ?? []),
            'workers' => array_values(array_filter(
                $validated['workers'] ?? [],
                fn (array $row) => filled($row['worker_name'] ?? null)
            )),
            'expenses' => array_values(array_filter(
                $validated['expenses'] ?? [],
                fn (array $row) => filled($row['title'] ?? null) && filled($row['amount'] ?? null)
            )),
        ];
    }
}

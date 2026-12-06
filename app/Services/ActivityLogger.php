<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ActivityLogger
{
    public function log(
        string $action,
        ?string $description = null,
        ?Model $subject = null,
        ?User $user = null,
        ?int $locationId = null,
        ?array $properties = null,
        ?Request $request = null,
        ?string $module = null,
        ?string $reference = null,
        ?array $old = null,
        ?array $new = null,
    ): ActivityLog {
        $payload = $properties ?? [];

        if ($old !== null) {
            $payload['old'] = $old;
        }

        if ($new !== null) {
            $payload['new'] = $new;
        }

        $resolvedModule = $module ?? $this->moduleFromAction($action);
        $resolvedReference = $reference
            ?? (is_object($subject) && isset($subject->reference_number) ? (string) $subject->reference_number : null);

        $request ??= request();

        return ActivityLog::query()->create([
            'user_id' => $user?->id ?? auth()->id(),
            'location_id' => $locationId,
            'action' => $action,
            'module' => $resolvedModule,
            'reference' => $resolvedReference,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'description' => $description,
            'properties' => $payload === [] ? null : $payload,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ]);
    }

    private function moduleFromAction(string $action): string
    {
        return match (true) {
            str_starts_with($action, 'auth.') => 'Auth',
            str_starts_with($action, 'shipment.') => 'Shipments',
            str_starts_with($action, 'sale.') => 'Sales',
            str_starts_with($action, 'inventory.'), str_starts_with($action, 'stock.') => 'Inventory',
            str_starts_with($action, 'product.') => 'Products',
            str_starts_with($action, 'pricing.') => 'Pricing',
            str_starts_with($action, 'attendance.'), str_starts_with($action, 'worker.') => 'Workers',
            str_starts_with($action, 'transfer.') => 'Stock Transfers',
            str_starts_with($action, 'user.') => 'Users',
            str_starts_with($action, 'settings.') => 'Settings',
            str_starts_with($action, 'location.') => 'Locations',
            default => 'System',
        };
    }
}
